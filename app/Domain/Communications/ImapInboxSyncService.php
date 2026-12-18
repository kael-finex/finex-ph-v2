<?php

namespace App\Domain\Communications;

use App\Domain\Audit\AuditLogger;
use App\Domain\Notifications\RoleNotificationFeedService;
use App\Events\WorkflowSynchronized;
use App\Models\Client;
use App\Models\CommunicationMessage;
use App\Models\Conversation;
use App\Models\IntegrationSetting;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;
use Throwable;

class ImapInboxSyncService
{
    public function __construct(
        private readonly EmailTransportFactory $transportFactory,
        private readonly AuditLogger $auditLogger,
        private readonly RoleNotificationFeedService $notificationFeedService,
    ) {}

    /**
     * Fetch recent inbound emails from the configured IMAP mailbox into matching Contact Inbox conversations.
     *
     * @return array{synced: int, skipped_duplicates: int, unmatched: int}
     */
    public function syncRecent(User $actor, int $maxMessages = 15): array
    {
        $setting = IntegrationSetting::query()->where('provider_key', 'email_smtp_imap')->first();
        if (! $setting || ! $setting->is_enabled) {
            throw new LogicException('Email integration is disabled or not configured.');
        }

        $meta = $setting->public_metadata ?? [];
        $host = trim((string) ($meta['imap_host'] ?? ''));
        if ($host === '') {
            throw new LogicException('IMAP host is not configured.');
        }

        $port = (int) ($meta['imap_port'] ?? 993);
        $encryption = (string) ($meta['imap_encryption'] ?? 'ssl');
        $folder = (string) ($meta['imap_folder'] ?? 'INBOX');
        $auth = $this->transportFactory->credentials($setting, 'imap');

        $rawMessages = $this->fetchRecentMessages(
            $host,
            $port,
            $encryption,
            $auth['username'],
            $auth['secret'],
            $folder,
            $auth['oauth'],
            $maxMessages,
        );

        return $this->ingestMessages($rawMessages, $actor);
    }

    /**
     * Ingest parsed email payloads into Contact Inbox conversations with duplicate prevention.
     *
     * @param  array<int, array{uid: string, message_id?: string|null, in_reply_to?: string|null, from_email: string, from_name?: string|null, subject?: string|null, body: string, occurred_at?: string|null}>  $messages
     * @return array{synced: int, skipped_duplicates: int, unmatched: int}
     */
    public function ingestMessages(array $messages, User $actor): array
    {
        $synced = 0;
        $skipped = 0;
        $unmatched = 0;

        foreach ($messages as $item) {
            $fromEmail = strtolower(trim((string) ($item['from_email'] ?? '')));
            if ($fromEmail === '' || ! filter_var($fromEmail, FILTER_VALIDATE_EMAIL)) {
                $unmatched++;

                continue;
            }

            $providerEventId = trim((string) ($item['message_id'] ?? ''));
            if ($providerEventId === '') {
                $providerEventId = 'imap-uid:'.($item['uid'] ?? sha1($fromEmail.'|'.($item['subject'] ?? '').'|'.$item['body']));
            }

            if (CommunicationMessage::query()->where('provider_event_id', $providerEventId)->exists()) {
                $skipped++;

                continue;
            }

            $conversation = $this->resolveConversationForEmail($fromEmail, $item['from_name'] ?? null, $actor);
            if (! $conversation) {
                $unmatched++;

                continue;
            }

            DB::transaction(function () use ($conversation, $item, $providerEventId, $fromEmail, $actor): void {
                CommunicationMessage::query()->create([
                    'conversation_id' => $conversation->id,
                    'sender_user_id' => null,
                    'channel' => 'email',
                    'direction' => 'inbound',
                    'subject' => $item['subject'] ?? '(No Subject)',
                    'body' => mb_substr(trim((string) $item['body']), 0, 5000),
                    'status' => 'received',
                    'provider_event_id' => $providerEventId,
                    'email_message_id' => $item['message_id'] ?? $providerEventId,
                    'metadata' => [
                        'from_email' => $fromEmail,
                        'in_reply_to' => $item['in_reply_to'] ?? null,
                    ],
                    'occurred_at' => ! empty($item['occurred_at']) ? $item['occurred_at'] : now(),
                ]);

                $conversation->increment('unread_count');
                $conversation->update([
                    'channel' => 'email',
                    'last_message_preview' => mb_substr(trim((string) ($item['subject'] ?: $item['body'])), 0, 140),
                    'last_message_at' => now(),
                ]);

                $this->auditLogger->log(
                    'communication.email_received',
                    Conversation::class,
                    $conversation->id,
                    null,
                    ['provider_event_id' => $providerEventId],
                    $actor,
                );
            });

            DB::afterCommit(function () use ($conversation): void {
                try {
                    event(new WorkflowSynchronized(
                        $conversation->uuid,
                        $conversation->assigned_department_id,
                        $conversation->assigned_user_id,
                        'conversation.email_received',
                        $conversation->status,
                        now()->toIso8601String(),
                    ));
                } catch (Throwable $e) {
                    report($e);
                }
            });

            if ($conversation->assigned_user_id) {
                $this->notificationFeedService->notifyUsers([$conversation->assigned_user_id], 'communication.email_received');
            }

            $synced++;
        }

        return ['synced' => $synced, 'skipped_duplicates' => $skipped, 'unmatched' => $unmatched];
    }

    private function resolveConversationForEmail(string $email, ?string $fromName, User $actor): ?Conversation
    {
        $existingConv = Conversation::query()
            ->whereRaw('LOWER(contact_email) = ?', [$email])
            ->first();
        if ($existingConv) {
            return $existingConv;
        }

        $lead = Lead::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($lead) {
            if ($lead->converted_client_id) {
                return Conversation::query()->firstOrCreate(
                    ['client_id' => $lead->converted_client_id],
                    [
                        'lead_id' => $lead->id,
                        'contact_label' => $lead->company_or_name ?: ($fromName ?: $email),
                        'contact_email' => $email,
                        'contact_phone' => $lead->phone,
                        'assigned_user_id' => $lead->assigned_cro_id ?? $actor->id,
                        'channel' => 'email',
                        'status' => 'open',
                    ],
                );
            }

            return Conversation::query()->firstOrCreate(
                ['lead_id' => $lead->id],
                [
                    'contact_label' => $lead->company_or_name ?: ($fromName ?: $email),
                    'contact_email' => $email,
                    'contact_phone' => $lead->phone,
                    'assigned_user_id' => $lead->assigned_cro_id ?? $actor->id,
                    'channel' => 'email',
                    'status' => 'open',
                ],
            );
        }

        $client = Client::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($client) {
            return Conversation::query()->firstOrCreate(
                ['client_id' => $client->id],
                [
                    'contact_label' => $client->display_name ?: ($fromName ?: $email),
                    'contact_email' => $email,
                    'contact_phone' => $client->phone,
                    'assigned_user_id' => $client->assigned_cro_id ?? $actor->id,
                    'channel' => 'email',
                    'status' => 'open',
                ],
            );
        }

        return null;
    }

    /**
     * @return array<int, array{uid: string, message_id?: string|null, in_reply_to?: string|null, from_email: string, from_name?: string|null, subject?: string|null, body: string, occurred_at?: string|null}>
     */
    protected function fetchRecentMessages(
        string $host,
        int $port,
        string $encryption,
        string $username,
        string $secret,
        string $folder,
        bool $oauth,
        int $maxMessages,
    ): array {
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
        $socket = @stream_socket_client(($encryption === 'ssl' ? 'ssl' : 'tcp')."://{$host}:{$port}", $errno, $error, 5, STREAM_CLIENT_CONNECT, $context);
        if (! $socket) {
            throw new LogicException('IMAP connection failed.');
        }
        stream_set_timeout($socket, 8);
        $deadline = microtime(true) + 20;

        try {
            $greeting = fgets($socket, 2048);
            if (! str_starts_with((string) $greeting, '* OK')) {
                throw new LogicException('IMAP greeting rejected.');
            }
            if ($encryption === 'tls') {
                $this->imapCommand($socket, 'S01', 'STARTTLS', $deadline);
                if (! @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new LogicException('IMAP TLS negotiation failed.');
                }
            }
            if ($oauth) {
                $payload = base64_encode('user='.$username."\x01auth=Bearer ".$secret."\x01\x01");
                $this->imapCommand($socket, 'S02', 'AUTHENTICATE XOAUTH2 '.$payload, $deadline, true);
            } else {
                $this->imapCommand($socket, 'S02', 'LOGIN '.$this->quoted($username).' '.$this->quoted($secret), $deadline, true);
            }

            $selectLines = $this->imapCommand($socket, 'S03', 'EXAMINE '.$this->quoted($folder), $deadline);
            $exists = 0;
            foreach ($selectLines as $line) {
                if (preg_match('/^\*\s+(\d+)\s+EXISTS/i', $line, $m)) {
                    $exists = (int) $m[1];
                }
            }
            if ($exists === 0) {
                return [];
            }

            $start = max(1, $exists - $maxMessages + 1);
            $fetchLines = $this->imapCommand(
                $socket,
                'S04',
                "FETCH {$start}:{$exists} (UID BODY.PEEK[HEADER.FIELDS (FROM SUBJECT MESSAGE-ID IN-REPLY-TO DATE)] BODY.PEEK[TEXT]<0.2048>)",
                $deadline,
            );

            $rawBlob = implode("\n", $fetchLines);
            $parsed = [];
            $blocks = preg_split('/\*\s+\d+\s+FETCH\s+\(/i', $rawBlob) ?: [];
            foreach ($blocks as $block) {
                if (trim($block) === '') {
                    continue;
                }
                preg_match('/UID\s+(\d+)/i', $block, $uidM);
                preg_match('/^From:\s*(.+)$/mi', $block, $fromM);
                preg_match('/^Subject:\s*(.+)$/mi', $block, $subjM);
                preg_match('/^Message-ID:\s*(.+)$/mi', $block, $midM);
                preg_match('/^In-Reply-To:\s*(.+)$/mi', $block, $irtM);

                $fromRaw = trim((string) ($fromM[1] ?? ''));
                $fromEmail = '';
                $fromName = null;
                if (preg_match('/<([^>]+@[^>]+)>/', $fromRaw, $em)) {
                    $fromEmail = trim($em[1]);
                    $fromName = trim(str_replace($em[0], '', $fromRaw), " \"'\t");
                } elseif (filter_var($fromRaw, FILTER_VALIDATE_EMAIL)) {
                    $fromEmail = $fromRaw;
                }
                if ($fromEmail === '') {
                    continue;
                }

                $rawSubject = isset($subjM[1]) ? trim($subjM[1]) : '(No Subject)';
                $decodedSubject = function_exists('mb_decode_mimeheader') ? mb_decode_mimeheader($rawSubject) : $rawSubject;

                $parsed[] = [
                    'uid' => $uidM[1] ?? sha1($block),
                    'message_id' => isset($midM[1]) ? trim($midM[1]) : null,
                    'in_reply_to' => isset($irtM[1]) ? trim($irtM[1]) : null,
                    'from_email' => $fromEmail,
                    'from_name' => $fromName ?: null,
                    'subject' => $decodedSubject ?: '(No Subject)',
                    'body' => $this->extractReadableBody($block),
                    'occurred_at' => now()->toIso8601String(),
                ];
            }

            try {
                fwrite($socket, "S99 LOGOUT\r\n");
            } catch (Throwable) {
                // Ignore close failure
            }

            return $parsed;
        } finally {
            fclose($socket);
        }
    }

    /**
     * @return array<int, string>
     */
    private function imapCommand($socket, string $tag, string $command, float $deadline, bool $rejectContinuation = false): array
    {
        $request = $tag.' '.$command."\r\n";
        if (fwrite($socket, $request) !== strlen($request)) {
            throw new LogicException('IMAP command write failed.');
        }

        $lines = [];
        $bytes = 0;
        while (microtime(true) < $deadline && ($line = fgets($socket, 4096)) !== false) {
            $bytes += strlen($line);
            if ($rejectContinuation && str_starts_with($line, '+')) {
                fwrite($socket, "*\r\n");
                throw new LogicException('IMAP authentication rejected.');
            }
            $lines[] = rtrim($line, "\r\n");
            if (str_starts_with($line, $tag.' OK')) {
                return $lines;
            }
            if (str_starts_with($line, $tag.' NO') || str_starts_with($line, $tag.' BAD') || $bytes > 524288) {
                throw new LogicException('IMAP server rejected command.');
            }
        }

        throw new LogicException('IMAP command timed out.');
    }

    private function extractReadableBody(string $block): string
    {
        if (preg_match('/BODY\[TEXT\](?:<\d+>)?\s*\{\d+\}\s*(.*)$/s', $block, $m)) {
            $body = $m[1];
        } else {
            $body = substr($block, -1500);
        }

        // Strip trailing IMAP fetch closing paren/tag
        $body = preg_replace('/\)\s*(?:S\d+\s+OK.*)?$/s', '', $body) ?? $body;

        // If multipart MIME, prefer text/plain section
        if (preg_match('/Content-Type:\s*text\/plain[^\r\n]*\r?\n(?:Content-Transfer-Encoding:\s*([^\r\n]+)\r?\n)?\r?\n(.*?)(?:\r?\n--[A-Za-z0-9_=-]+|\z)/is', $body, $part)) {
            $encoding = strtolower(trim($part[1] ?? ''));
            $content = $part[2];
            if ($encoding === 'quoted-printable') {
                $content = quoted_printable_decode($content);
            } elseif ($encoding === 'base64') {
                $decoded = base64_decode(trim($content), true);
                if ($decoded !== false) {
                    $content = $decoded;
                }
            }
            $body = $content;
        }

        $clean = trim(strip_tags($body));

        return $clean !== '' ? mb_substr($clean, 0, 5000) : '(Empty message body)';
    }

    private function quoted(string $value): string
    {
        return '"'.str_replace(['\\', '"'], ['\\\\', '\\"'], $value).'"';
    }
}
