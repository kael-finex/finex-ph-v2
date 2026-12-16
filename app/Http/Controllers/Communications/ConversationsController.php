<?php

namespace App\Http\Controllers\Communications;

use App\Domain\Audit\AuditLogger;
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
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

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
            $conversation = Conversation::query()->firstOrCreate(
                ['client_id' => $client->id],
                [
                    'contact_label' => $client->display_name,
                    'contact_phone' => $client->individualBorrower?->phone ?? $client->corporateClient?->phone,
                    'contact_email' => $client->individualBorrower?->email ?? $client->corporateClient?->email,
                    'assigned_user_id' => $client->assigned_cro_id ?? $user->id,
                    'channel' => $validated['channel'],
                    'status' => 'open',
                ],
            );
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

        if ($validated['channel'] === 'email') {
            $emailSetting = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
            if ($emailSetting && $emailSetting->is_enabled && ! empty($conversation->contact_email)) {
                try {
                    $meta = $emailSetting->public_metadata ?? [];
                    $enc = $emailSetting->encrypted_config ?? [];
                    Config::set('mail.mailers.finex_smtp', [
                        'transport' => 'smtp',
                        'host' => $meta['smtp_host'] ?? '',
                        'port' => (int) ($meta['smtp_port'] ?? 587),
                        'scheme' => ($meta['smtp_encryption'] ?? 'tls') === 'ssl' ? 'smtps' : 'smtp',
                        'require_tls' => true,
                        'timeout' => 5,
                        'username' => $enc['smtp_username'] ?? '',
                        'password' => $enc['smtp_password'] ?? '',
                    ]);
                    Mail::mailer('finex_smtp')->raw($validated['body'], function ($m) use ($conversation, $validated, $meta) {
                        $m->from($meta['from_address'] ?? config('mail.from.address'), $meta['account_name'] ?? 'FINEX.PH')
                            ->to($conversation->contact_email)
                            ->subject($validated['subject'] ?: 'FINEX.PH Update');
                    });
                    $status = 'sent';
                } catch (\Throwable $e) {
                    $status = 'failed';
                    $failureReason = mb_substr($e->getMessage(), 0, 450);
                }
            } else {
                $status = 'failed';
                $failureReason = ! $emailSetting?->is_enabled
                    ? 'Email integration is disabled or not configured.'
                    : 'The contact has no email address.';
            }
        }

        DB::transaction(function () use ($conversation, $user, $validated, $status, $direction, $failureReason, $auditLogger) {
            $message = CommunicationMessage::query()->create([
                'conversation_id' => $conversation->id,
                'sender_user_id' => $user->id,
                'channel' => $validated['channel'],
                'direction' => $direction,
                'subject' => $validated['subject'] ?? null,
                'body' => $validated['body'],
                'status' => $status,
                'failure_reason' => $failureReason,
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

        DB::afterCommit(fn () => event(new WorkflowSynchronized($conversation->uuid, $conversation->assigned_department_id, $conversation->assigned_user_id, 'conversation.message_created', $conversation->status, now()->toIso8601String())));

        return back()->with('status', $validated['channel'] === 'sms' ? 'SMS queued for Mobile Gateway.' : 'Message recorded.');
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
            $appIds = LoanApplication::query()->where('opportunity_stage', 'awaiting_insurance')->pluck('id');

            return $query->whereIn('loan_application_id', $appIds);
        }

        if ($user->hasRole('User')) {
            $leadIds = Lead::query()->where('assigned_cro_id', $user->id)->pluck('id');

            return $query->whereIn('lead_id', $leadIds);
        }

        return $query->whereRaw('1 = 0');
    }
}
