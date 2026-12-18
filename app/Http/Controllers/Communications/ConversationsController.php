<?php

namespace App\Http\Controllers\Communications;

use App\Domain\Audit\AuditLogger;
use App\Domain\Communications\EmailTransportFactory;
use App\Domain\Communications\ImapInboxSyncService;
use App\Domain\Communications\MicrosoftMailException;
use App\Domain\Notifications\RoleNotificationFeedService;
use App\Events\WorkflowSynchronized;
use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\CommunicationTemplate;
use App\Models\Conversation;
use App\Models\IntegrationSetting;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\MobileDevice;
use App\Models\MobileDeviceCommand;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ConversationsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && ($user->can('crm.view') || $user->can('clients.view') || $user->can('loan-applications.view')), 403);

        $tab = (string) $request->query('tab', 'all');
        $channel = trim((string) $request->query('channel', ''));
        $search = trim((string) $request->query('search', ''));
        $selectedId = $request->integer('conversation_id') ?: null;

        $query = $this->scopedConversations($user);

        match ($tab) {
            'mine' => $query->where('assigned_user_id', $user->id),
            'unassigned' => $query->whereNull('assigned_user_id'),
            'unread' => $query->where('unread_count', '>', 0),
            'closed' => $query->where('status', 'closed'),
            'archived' => $query->where('status', 'archived'),
            'unmatched' => $query->where('status', 'unmatched'),
            default => $query->whereNotIn('status', ['archived']),
        };

        if ($channel !== '') {
            $query->where('channel', $channel);
        }

        if ($search !== '') {
            $query->where(fn ($q) => $q
                ->where('contact_label', 'like', "%{$search}%")
                ->orWhere('contact_phone', 'like', "%{$search}%")
                ->orWhere('contact_email', 'like', "%{$search}%")
                ->orWhere('last_message_preview', 'like', "%{$search}%"));
        }

        $conversations = $query
            ->with([
                'client:id,client_code,display_name',
                'lead:id,lead_code,company_or_name',
                'loanApplication:id,application_no',
                'assignee:id,name',
            ])
            ->latest('last_message_at')
            ->paginate(25)
            ->withQueryString();

        $activeConversation = null;
        if ($selectedId) {
            $activeConversation = $this->scopedConversations($user)
                ->with([
                    'client:id,client_code,display_name',
                    'lead:id,lead_code,company_or_name',
                    'loanApplication:id,application_no',
                    'assignee:id,name',
                    'messages.sender:id,name',
                ])
                ->find($selectedId);
        } elseif ($conversations->getCollection()->isNotEmpty()) {
            $firstId = $conversations->getCollection()->first()->id;
            $activeConversation = Conversation::query()
                ->with([
                    'client:id,client_code,display_name',
                    'lead:id,lead_code,company_or_name',
                    'loanApplication:id,application_no',
                    'assignee:id,name',
                    'messages.sender:id,name',
                ])
                ->find($firstId);
        }

        if ($activeConversation) {
            $activeConversation->recipient_email = $this->recipientEmail($activeConversation, $user);
        }
        $canCommunicate = $user->can('crm.update') || $user->can('chatter.comment');

        return Inertia::render('conversations/index', [
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'filters' => [
                'tab' => $tab,
                'channel' => $channel,
                'search' => $search,
                'conversation_id' => $activeConversation?->id,
            ],
            'templates' => $canCommunicate ? CommunicationTemplate::query()->orderBy('name')->get(['id', 'name', 'channel', 'subject', 'body', 'status']) : [],
            'agents' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
            'canCommunicate' => $canCommunicate,
        ]);
    }

    private function recipientEmail(Conversation $conversation, User $user): ?string
    {
        if (! $conversation->client_id) {
            return $conversation->contact_email;
        }

        // A loaded conversation may carry only a partial client projection.
        $client = $conversation->client()->first();
        if (! $client || ! $user->can('view', $client)) {
            return null;
        }

        return $client->email ?? $client->individualBorrower?->email ?? $client->corporateClient?->email;
    }

    public function send(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->can('crm.update') || $user->can('chatter.comment')), 403);

        $validated = $request->validate([
            'conversation_id' => ['nullable', 'integer', 'exists:conversations,id'],
            'client_id' => ['nullable', 'integer', 'exists:clients,id'],
            'lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'loan_application_id' => ['nullable', 'integer', 'exists:loan_applications,id'],
            'channel' => ['required', 'in:sms,email,note'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:5000'],
            'cc' => ['nullable', 'string', 'max:1000'],
            'bcc' => ['nullable', 'string', 'max:1000'],
            'reply_to_message_id' => ['nullable', 'integer', 'exists:communication_messages,id'],
            'action_mode' => ['nullable', 'in:compose,reply,reply_all,forward'],
            'expected_recipient' => ['nullable', 'email', 'max:254'],
            'confirm_recipient_change' => ['nullable', 'boolean'],
            'attachments' => ['nullable', 'array', 'max:5'],
            'attachments.*' => ['file', 'max:10240'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        if (! empty($validated['idempotency_key'])) {
            $existing = CommunicationMessage::query()->where('idempotency_key', $validated['idempotency_key'])->first();
            if ($existing) {
                return back()->with('status', 'Duplicate send prevented (idempotent).');
            }
        }

        $conversation = null;
        if (! empty($validated['conversation_id'])) {
            $conversation = $this->scopedConversations($user)->findOrFail((int) $validated['conversation_id']);
        } elseif (! empty($validated['client_id'])) {
            $client = Client::query()->with(['individualBorrower', 'corporateClient'])->findOrFail((int) $validated['client_id']);
            if ($validated['channel'] === 'email') {
                abort_unless($user->can('view', $client), 403);
            }
            $resolvedPhone = $client->phone ?? $client->individualBorrower?->phone ?? $client->corporateClient?->phone;
            $resolvedEmail = $client->email ?? $client->individualBorrower?->email ?? $client->corporateClient?->email;
            $conversation = Conversation::query()->firstOrCreate(
                ['client_id' => $client->id],
                [
                    'contact_label' => $client->display_name,
                    'contact_phone' => $resolvedPhone,
                    'contact_email' => $resolvedEmail,
                    'assigned_user_id' => $client->assigned_cro_id ?? $user->id,
                    'channel' => $validated['channel'],
                    'status' => 'open',
                ],
            );
            if ((! $conversation->contact_email && $resolvedEmail) || (! $conversation->contact_phone && $resolvedPhone)) {
                $conversation->update([
                    'contact_email' => $conversation->contact_email ?: $resolvedEmail,
                    'contact_phone' => $conversation->contact_phone ?: $resolvedPhone,
                ]);
            }
        } elseif (! empty($validated['lead_id'])) {
            $lead = Lead::query()->findOrFail((int) $validated['lead_id']);
            $conversation = Conversation::query()->firstOrCreate(
                ['lead_id' => $lead->id],
                [
                    'client_id' => $lead->converted_client_id,
                    'contact_label' => $lead->company_or_name,
                    'contact_phone' => $lead->phone,
                    'contact_email' => $lead->email,
                    'assigned_user_id' => $lead->assigned_cro_id ?? $user->id,
                    'channel' => $validated['channel'],
                    'status' => 'open',
                ],
            );
        } elseif (! empty($validated['loan_application_id'])) {
            $app = LoanApplication::query()->with('primaryClient')->findOrFail((int) $validated['loan_application_id']);
            $conversation = Conversation::query()->firstOrCreate(
                ['loan_application_id' => $app->id],
                [
                    'client_id' => $app->primary_client_id,
                    'contact_label' => $app->primaryClient?->display_name ?? $app->application_no,
                    'assigned_user_id' => $app->assigned_cro_id ?? $user->id,
                    'channel' => $validated['channel'],
                    'status' => 'open',
                ],
            );
        } else {
            abort(422, 'A conversation or linked record is required.');
        }

        $status = $validated['channel'] === 'sms' ? 'queued' : 'sent';
        $direction = $validated['channel'] === 'note' ? 'internal' : 'outbound';
        $failureReason = null;
        $emailMessageId = null;
        $ccList = $this->parseEmailList($validated['cc'] ?? '');
        $bccList = $this->parseEmailList($validated['bcc'] ?? '');
        $replyParent = ! empty($validated['reply_to_message_id'])
            ? CommunicationMessage::query()->where('conversation_id', $conversation->id)->find((int) $validated['reply_to_message_id'])
            : null;
        $recipient = null;
        if ($validated['channel'] === 'email') {
            $recipient = $this->recipientEmail($conversation, $user);
            if (array_key_exists('expected_recipient', $validated) && $validated['expected_recipient'] !== $recipient) {
                throw ValidationException::withMessages(['expected_recipient' => 'The contact email changed. Refresh and review the recipient before sending.']);
            }
            if ($recipient && ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['expected_recipient' => 'Correct the email address on this contact before sending.']);
            }
            if ($replyParent || ! empty($validated['reply_to_message_id']) || ($validated['action_mode'] ?? 'compose') !== 'compose') {
                if (! $replyParent || $replyParent->channel !== 'email') {
                    throw ValidationException::withMessages(['reply_to_message_id' => 'This email is outside the selected conversation.']);
                }
                $original = $replyParent->metadata['from_email'] ?? $replyParent->metadata['recipient_email'] ?? $conversation->contact_email;
                if ($recipient && strcasecmp((string) $original, $recipient) !== 0
                    && (! $request->boolean('confirm_recipient_change') || empty($validated['expected_recipient']))) {
                    throw ValidationException::withMessages(['expected_recipient' => 'Confirm the changed email recipient before sending this reply.']);
                }
            }
        }
        $storedAttachments = [];
        $attachmentPaths = [];

        if ($request->hasFile('attachments')) {
            foreach ($request->file('attachments') as $file) {
                $path = $file->store("communications/{$conversation->id}", 'local');
                $storedAttachments[] = [
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize(),
                    'mime' => $file->getClientMimeType(),
                    'path' => $path,
                ];
                $attachmentPaths[] = ['full_path' => storage_path('app/private/'.$path), 'name' => $file->getClientOriginalName()];
            }
        }

        if ($validated['channel'] === 'email') {
            $emailSetting = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
            $emailMessageId = '<finex-'.Str::uuid().'@finex.ph>';
            if ($emailSetting && $emailSetting->is_enabled && ! empty($recipient)) {
                try {
                    $meta = $emailSetting->public_metadata ?? [];
                    $transport = app(EmailTransportFactory::class)->smtp($emailSetting);
                    $mailer = Mail::build(['transport' => 'smtp', 'host' => $meta['smtp_host'], 'port' => (int) $meta['smtp_port']]);
                    $mailer->setSymfonyTransport($transport);
                    $mailer->raw($validated['body'], function ($m) use ($recipient, $validated, $meta, $ccList, $bccList, $replyParent, $emailMessageId, $attachmentPaths) {
                        $m->from($meta['from_address'] ?? config('mail.from.address'), $meta['account_name'] ?? 'FINEX.PH')
                            ->to($recipient)
                            ->subject(($validated['subject'] ?? null) ?: 'FINEX.PH Update');
                        if ($ccList !== []) {
                            $m->cc($ccList);
                        }
                        if ($bccList !== []) {
                            $m->bcc($bccList);
                        }
                        $headers = $m->getHeaders();
                        $headers->addIdHeader('Message-ID', trim($emailMessageId, '<>'));
                        if ($replyParent?->email_message_id) {
                            $headers->addTextHeader('In-Reply-To', $replyParent->email_message_id);
                            $headers->addTextHeader('References', $replyParent->email_message_id);
                        }
                        foreach ($attachmentPaths as $att) {
                            if (is_file($att['full_path'])) {
                                $m->attach($att['full_path'], ['as' => $att['name']]);
                            }
                        }
                    });
                    $status = 'sent';
                } catch (\Throwable $e) {
                    $status = 'failed';
                    $failureReason = $e instanceof MicrosoftMailException ? $e->getMessage() : 'Email delivery failed. Check the saved SMTP connection test in Integrations.';
                }
            } else {
                $status = 'failed';
                $failureReason = ! $emailSetting?->is_enabled
                    ? 'Email integration is disabled or not configured.'
                    : 'The contact has no email address.';
            }
        }

        $metadata = array_filter([
            'recipient_email' => $recipient,
            'action_mode' => $validated['action_mode'] ?? 'compose',
            'cc' => $ccList ?: null,
            'bcc' => $bccList ?: null,
            'reply_to_message_id' => $replyParent?->id,
            'thread_id' => $replyParent?->metadata['thread_id'] ?? $replyParent?->email_message_id ?? $emailMessageId,
            'attachments' => $storedAttachments ?: null,
            'delivery_note' => $validated['channel'] === 'email' && $status === 'sent'
                ? 'Accepted by SMTP server (recipient delivery not independently confirmed)'
                : null,
        ], fn ($v) => $v !== null);

        DB::transaction(function () use ($conversation, $user, $validated, $status, $direction, $failureReason, $emailMessageId, $metadata, $auditLogger) {
            $message = CommunicationMessage::query()->create([
                'conversation_id' => $conversation->id,
                'sender_user_id' => $user->id,
                'channel' => $validated['channel'],
                'direction' => $direction,
                'subject' => $validated['subject'] ?? null,
                'body' => $validated['body'],
                'status' => $status,
                'failure_reason' => $failureReason,
                'email_message_id' => $emailMessageId,
                'metadata' => $metadata ?: null,
                'idempotency_key' => $validated['idempotency_key'] ?? null,
                'occurred_at' => now(),
            ]);

            if ($validated['channel'] === 'sms' && ! empty($conversation->contact_phone)) {
                $device = MobileDevice::query()->where('is_active', true)->orderByDesc('last_heartbeat_at')->first();
                if ($device) {
                    MobileDeviceCommand::query()->create([
                        'mobile_device_id' => $device->id,
                        'conversation_id' => $conversation->id,
                        'communication_message_id' => $message->id,
                        'command_type' => 'sms',
                        'recipient_number' => $conversation->contact_phone,
                        'payload' => ['body' => $validated['body']],
                        'status' => 'queued',
                        'idempotency_key' => $validated['idempotency_key'] ?? null,
                        'expires_at' => now()->addHours(24),
                        'created_by' => $user->id,
                    ]);
                }
            }

            $conversation->update([
                'channel' => $validated['channel'] === 'note' ? $conversation->channel : $validated['channel'],
                'last_message_preview' => mb_substr($validated['body'], 0, 140),
                'last_message_at' => now(),
            ]);

            $auditLogger->log(
                'communication.message_created',
                Conversation::class,
                $conversation->id,
                null,
                ['message_id' => $message->id, 'channel' => $validated['channel'], 'status' => $status],
                $user,
            );
        });

        DB::afterCommit(function () use ($conversation): void {
            try {
                event(new WorkflowSynchronized($conversation->uuid, $conversation->assigned_department_id, $conversation->assigned_user_id, 'conversation.message_created', $conversation->status, now()->toIso8601String()));
            } catch (\Throwable $e) {
                report($e);
            }
        });

        if ($conversation->assigned_user_id) {
            app(RoleNotificationFeedService::class)->notifyUsers([$conversation->assigned_user_id], 'communication.message_created');
        }

        return back()->with('status', $validated['channel'] === 'sms' ? 'SMS queued for Mobile Gateway.' : 'Message recorded.');
    }

    public function syncEmail(Request $request, ImapInboxSyncService $syncService): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->can('crm.update') || $user->can('chatter.comment')), 403);

        try {
            $result = $syncService->syncRecent($user);

            return back()->with('status', "Email sync complete: {$result['synced']} new, {$result['skipped_duplicates']} duplicate(s) skipped.");
        } catch (\Throwable $e) {
            return back()->withErrors(['sync' => $e->getMessage()]);
        }
    }

    public function viewAttachment(Request $request, CommunicationMessage $message, int $index): StreamedResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->can('crm.view') || $user->can('clients.view') || $user->can('chatter.view')), 403);
        abort_unless(
            $this->scopedConversations($user)->whereKey($message->conversation_id)->exists(),
            403,
            'Unauthorized to access this conversation attachment.',
        );

        $attachments = $message->metadata['attachments'] ?? [];
        $att = is_array($attachments) ? ($attachments[$index] ?? null) : null;
        abort_unless(is_array($att) && ! empty($att['path']), 404);

        $path = str_replace('\\', '/', (string) $att['path']);
        abort_unless(str_starts_with($path, 'communication_attachments/') && ! str_contains($path, '..'), 404);
        abort_unless(Storage::disk('local')->exists($path), 404);

        $filename = basename((string) ($att['name'] ?? 'attachment'));
        $mime = (string) ($att['mime'] ?? 'application/octet-stream');
        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return Storage::disk('local')->response($path, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function parseEmailList(string $raw): array
    {
        if (trim($raw) === '') {
            return [];
        }

        return array_values(array_unique(array_filter(
            array_map(static fn (string $part): string => strtolower(trim($part)), preg_split('/[,;]+/', $raw) ?: []),
            static fn (string $addr): bool => (bool) filter_var($addr, FILTER_VALIDATE_EMAIL),
        )));
    }

    public function requestCall(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->can('crm.update') || $user->can('chatter.comment')), 403);

        $validated = $request->validate([
            'client_id' => ['required', 'integer', 'exists:clients,id'],
            'phone_number' => ['nullable', 'string', 'max:40'],
        ]);

        $client = Client::query()->with(['individualBorrower', 'corporateClient'])->findOrFail((int) $validated['client_id']);
        $phone = $validated['phone_number'] ?: ($client->individualBorrower?->phone ?? $client->corporateClient?->phone);
        abort_unless(! empty($phone), 422, 'No phone number available for this contact.');

        $conversation = Conversation::query()->firstOrCreate(
            ['client_id' => $client->id],
            [
                'contact_label' => $client->display_name,
                'contact_phone' => $phone,
                'assigned_user_id' => $client->assigned_cro_id ?? $user->id,
                'channel' => 'call',
                'status' => 'open',
            ],
        );

        DB::transaction(function () use ($conversation, $phone, $user, $auditLogger) {
            $message = CommunicationMessage::query()->create([
                'conversation_id' => $conversation->id,
                'sender_user_id' => $user->id,
                'channel' => 'call',
                'direction' => 'outbound',
                'body' => "Cellular call requested to {$phone}",
                'status' => 'queued',
                'occurred_at' => now(),
            ]);

            $device = MobileDevice::query()->where('is_active', true)->orderByDesc('last_heartbeat_at')->first();
            if ($device) {
                MobileDeviceCommand::query()->create([
                    'mobile_device_id' => $device->id,
                    'conversation_id' => $conversation->id,
                    'communication_message_id' => $message->id,
                    'command_type' => 'call',
                    'recipient_number' => $phone,
                    'payload' => ['dial_number' => $phone],
                    'status' => 'queued',
                    'expires_at' => now()->addMinutes(15),
                    'created_by' => $user->id,
                ]);
            }

            $conversation->update([
                'last_message_preview' => "Outbound call requested ({$phone})",
                'last_message_at' => now(),
            ]);

            $auditLogger->log('communication.call_requested', Conversation::class, $conversation->id, null, ['phone' => $phone], $user);
        });

        return back()->with('status', "Call request queued for {$phone}.");
    }

    public function updateStatus(Request $request, Conversation $conversation, AuditLogger $auditLogger): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user && ($user->can('crm.update') || $user->can('chatter.comment')), 403);
        $this->scopedConversations($user)->findOrFail($conversation->id);

        $validated = $request->validate([
            'status' => ['nullable', 'in:open,closed,archived'],
            'assigned_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $conversation->update(array_filter($validated, fn ($v) => $v !== null));
        $auditLogger->log('conversation.updated', Conversation::class, $conversation->id, null, $validated, $user);

        return back()->with('status', 'Conversation updated.');
    }

    private function scopedConversations(User $user): Builder
    {
        $query = Conversation::query();

        if ($user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Credit Assessment Department'])) {
            return $query;
        }

        if ($user->hasRole('Client Relations Officer')) {
            $leadIds = Lead::query()->where('assigned_cro_id', $user->id)->pluck('id');
            $appIds = LoanApplication::query()->where('assigned_cro_id', $user->id)->pluck('id');

            return $query->where(fn ($q) => $q
                ->where('assigned_user_id', $user->id)
                ->orWhereIn('lead_id', $leadIds)
                ->orWhereIn('loan_application_id', $appIds));
        }

        if ($user->hasRole('Credit Investigator')) {
            $appIds = LoanApplication::query()->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id))->pluck('id');

            return $query->whereIn('loan_application_id', $appIds);
        }

        if ($user->hasRole('Human Resources')) {
            $appIds = LoanApplication::query()->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance'])->pluck('id');

            return $query->whereIn('loan_application_id', $appIds);
        }

        if ($user->hasRole('User')) {
            $leadIds = Lead::query()->where('assigned_cro_id', $user->id)->pluck('id');

            return $query->whereIn('lead_id', $leadIds);
        }

        return $query->whereRaw('1 = 0');
    }
}
