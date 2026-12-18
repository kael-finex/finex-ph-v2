<?php

namespace App\Domain\Notifications;

use App\Events\NotificationFeedUpdated;
use App\Models\Accounting\CustomerInvoice;
use App\Models\Accounting\SupplierBill;
use App\Models\CommunicationMessage;
use App\Models\CreditInvestigation;
use App\Models\Document;
use App\Models\JournalEntry;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\NotificationItemRead;
use App\Models\NotificationReadState;
use App\Models\RecordActivity;
use App\Models\SecurityEvent;
use App\Models\User;
use App\Models\WorkflowApprovalRequest;
use App\Models\WorkflowTask;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleNotificationFeedService
{
    private const CACHE_FEED_PREFIX = 'notifications:feed:';

    private const CACHE_UNREAD_PREFIX = 'notifications:unread:';

    public function getFeed(User $user, int $limit = 35): array
    {
        if (! $user->isOperational()) {
            return ['items' => [], 'unread_count' => 0, 'seen_at' => null];
        }

        return Cache::remember(
            self::CACHE_FEED_PREFIX.$user->id.':'.$limit,
            now()->addSeconds(30),
            fn () => $this->buildFeed($user, $limit),
        );
    }

    public function getUnreadCount(User $user): int
    {
        if (! $user->isOperational()) {
            return 0;
        }

        return (int) $this->getFeed($user, 35)['unread_count'];
    }

    public function markItemRead(User $user, string $itemKey): void
    {
        $cleanKey = Str::limit(trim($itemKey), 120, '');
        if ($cleanKey === '') {
            return;
        }

        DB::transaction(function () use ($user, $cleanKey): void {
            NotificationItemRead::query()->updateOrCreate(
                ['user_id' => $user->id, 'item_key' => $cleanKey],
                ['read_at' => now()],
            );
        });

        $this->invalidateUserCache($user->id);
    }

    public function markAllSeen(User $user): void
    {
        DB::transaction(function () use ($user): void {
            $user->unreadNotifications()->update(['read_at' => now()]);
            NotificationReadState::query()->updateOrCreate(
                ['user_id' => $user->id],
                ['seen_at' => now()],
            );
        });

        $this->invalidateUserCache($user->id);
    }

    public function invalidateUserCache(int $userId): void
    {
        Cache::forget(self::CACHE_UNREAD_PREFIX.$userId);
        foreach ([20, 35, 50] as $lim) {
            Cache::forget(self::CACHE_FEED_PREFIX.$userId.':'.$lim);
        }
    }

    /**
     * Invalidate cache and broadcast a minimal non-confidential real-time update after DB commit.
     *
     * @param  iterable<int, int|User>  $recipients
     */
    public function notifyUsers(iterable $recipients, string $eventType): void
    {
        $ids = [];
        foreach ($recipients as $recipient) {
            $id = $recipient instanceof User ? $recipient->id : (int) $recipient;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        if ($ids === []) {
            return;
        }

        DB::afterCommit(function () use ($ids, $eventType): void {
            $now = now()->toIso8601String();
            foreach ($ids as $userId) {
                $this->invalidateUserCache($userId);
                try {
                    event(new NotificationFeedUpdated($userId, $eventType, $now));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        });
    }

    private function buildFeed(User $user, int $limit): array
    {
        $seenAt = $this->getDurableSeenAt($user);
        $readItems = NotificationItemRead::query()
            ->where('user_id', $user->id)
            ->pluck('read_at', 'item_key');

        $items = [];

        // 1. Personal Laravel database notifications (strictly owned by $user)
        foreach ($user->notifications()->latest()->limit(15)->get() as $notification) {
            $data = is_array($notification->data) ? $notification->data : [];
            $createdAt = $notification->created_at ?? now();
            $key = 'db-'.$notification->id;
            $items[$key] = [
                'id' => $key,
                'notification_id' => $notification->id,
                'category' => $data['category'] ?? 'system',
                'title' => (string) ($data['title'] ?? 'System Notification'),
                'body' => (string) ($data['message'] ?? $data['body'] ?? ''),
                'actor_name' => $data['actor_name'] ?? null,
                'href' => (string) ($data['href'] ?? $data['url'] ?? '/dashboard'),
                'is_unread' => $notification->read_at === null,
                'created_at' => $createdAt->toIso8601String(),
                'time_ago' => $createdAt->diffForHumans(),
                'badge' => $data['badge'] ?? 'Alert',
            ];
        }

        // Canonical executive / technical boundaries:
        // CEO & COO have organization-wide business visibility.
        // Developer does NOT automatically receive confidential business notifications.
        $isExecutive = $user->hasAnyRole(['Chief Executive Officer', 'Chief Operating Officer']);
        $isSalesManager = $user->hasRole('Sales Manager');
        $isCad = $user->hasRole('Credit Assessment Department');
        $isInvestigator = $user->hasRole('Credit Investigator');
        $isHr = $user->hasRole('Human Resources');

        // 2. Security / System Alerts (for Developer / authorized security viewers)
        if ($user->can('security-events.view')) {
            foreach (SecurityEvent::query()->latest('created_at')->limit(6)->get() as $sec) {
                $ts = $sec->created_at ?? now();
                $key = 'sec-'.$sec->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'system',
                    'title' => 'Security Alert: '.Str::headline((string) $sec->event_type),
                    'body' => Str::limit((string) ($sec->summary ?? 'Security event recorded'), 90),
                    'actor_name' => null,
                    'href' => '/admin/audit-logs',
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Security',
                ];
            }
        }

        // 3. Leads (CRM / Leads permission + canonical CRO record scoping)
        if ($user->can('leads.view') || $user->can('crm.view')) {
            $leadsQuery = Lead::query()
                ->with(['assignedCro:id,name'])
                ->latest('updated_at')
                ->limit(12);

            if (! $isExecutive && ! $isSalesManager) {
                $leadsQuery->where('assigned_cro_id', $user->id);
            }

            foreach ($leadsQuery->get() as $lead) {
                if (! $isExecutive && ! $isSalesManager && (int) $lead->assigned_cro_id !== (int) $user->id) {
                    continue;
                }
                $ts = $lead->updated_at ?? $lead->created_at ?? now();
                $stageLabel = Str::headline((string) ($lead->status ?: 'new'));
                $key = 'lead-'.$lead->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Lead: {$lead->company_or_name}",
                    'body' => "{$lead->lead_code} • Stage: {$stageLabel}",
                    'actor_name' => $lead->assignedCro?->name,
                    'href' => "/crm/leads/{$lead->id}",
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Lead',
                ];
            }
        }

        // 4. Loan Applications / Opportunities (policy-verified per record)
        if ($user->can('loan-applications.view') || $user->can('opportunities.view')) {
            $appsQuery = LoanApplication::query()
                ->with(['primaryClient:id,display_name', 'assignedCro:id,name', 'assignedCad:id,name'])
                ->latest('updated_at')
                ->limit(15);

            if (! $isExecutive && ! $isSalesManager && ! $isCad) {
                if ($isInvestigator) {
                    $appsQuery->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id));
                } elseif ($isHr) {
                    $appsQuery->where(fn ($q) => $q
                        ->whereIn('opportunity_stage', ['processing_insurance', 'awaiting_insurance'])
                        ->orWhereHas('insuranceRecords', fn ($iq) => $iq->where('assigned_to', $user->id)));
                } else {
                    $appsQuery->where('assigned_cro_id', $user->id);
                }
            }

            foreach ($appsQuery->get() as $app) {
                if (! $user->can('view', $app)) {
                    continue;
                }
                $ts = $app->updated_at ?? $app->created_at ?? now();
                $clientName = $app->primaryClient?->display_name ?? $app->application_no;
                $stageText = Str::of((string) ($app->opportunity_stage ?: $app->status))->replace('_', ' ')->title();
                $badge = match ($app->opportunity_stage) {
                    'processing_contract', 'contracted' => 'Contract',
                    'processing_insurance', 'awaiting_insurance' => 'Insurance',
                    'disbursement', 'for_disbursement' => 'Disbursement',
                    default => 'Opportunity',
                };
                $key = 'opp-'.$app->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Opportunity: {$clientName}",
                    'body' => "{$app->application_no} • {$stageText} ({$app->current_phase_code})",
                    'actor_name' => $app->assignedCad?->name ?? $app->assignedCro?->name,
                    'href' => "/opportunities/{$app->id}",
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => $badge,
                ];
            }
        }

        // 5. Documents (received / rejected / resubmission required)
        if ($user->can('documents.view')) {
            $docsQuery = Document::query()
                ->with(['documentType:id,name', 'uploader:id,name'])
                ->whereIn('status', ['uploaded', 'received', 'rejected', 'resubmission_required'])
                ->latest('updated_at')
                ->limit(8);

            if (! $isExecutive && ! $isCad && ! $isSalesManager) {
                $docsQuery->where('uploaded_by', $user->id);
            }

            foreach ($docsQuery->get() as $doc) {
                $ts = $doc->updated_at ?? $doc->created_at ?? now();
                $docName = $doc->documentType?->name ?? $doc->title;
                $href = $doc->subject_type === LoanApplication::class
                    ? "/opportunities/{$doc->subject_id}?tab=Documents"
                    : ($doc->subject_type === Lead::class ? "/crm/leads/{$doc->subject_id}?tab=Documents" : '/files');
                $key = 'doc-'.$doc->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => 'Document '.Str::headline((string) $doc->status).": {$docName}",
                    'body' => "{$doc->reference_no} • {$doc->title}",
                    'actor_name' => $doc->uploader?->name,
                    'href' => $href,
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Document',
                ];
            }
        }

        // 6. Credit Investigations (policy-verified via parent LoanApplication)
        if ($user->can('credit-investigations.view')) {
            $invQuery = CreditInvestigation::query()
                ->with(['loanApplication.primaryClient', 'investigator:id,name'])
                ->latest('updated_at')
                ->limit(8);

            if (! $isExecutive && ! $isCad) {
                $invQuery->where('assigned_investigator_id', $user->id);
            }

            foreach ($invQuery->get() as $inv) {
                if (! $inv->loanApplication || ! $user->can('view', $inv->loanApplication)) {
                    continue;
                }
                $ts = $inv->updated_at ?? $inv->created_at ?? now();
                $appNo = $inv->loanApplication->application_no;
                $appt = $inv->scheduled_date ? substr((string) $inv->scheduled_date, 0, 10).' '.($inv->start_time ?? '') : 'Unscheduled';
                $key = 'inv-'.$inv->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Investigation: {$appNo}",
                    'body' => trim('Status: '.Str::headline((string) ($inv->appointment_status ?? $inv->status))." • {$appt}"),
                    'actor_name' => $inv->investigator?->name,
                    'href' => "/opportunities/{$inv->loan_application_id}?tab=Credit+Investigation",
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Investigation',
                ];
            }
        }

        // 7. Pending Approvals (only authorized approvers)
        if ($user->can('approvals.view') || $user->can('credit-committee.decide')) {
            $approvals = WorkflowApprovalRequest::query()
                ->with(['requester:id,name'])
                ->whereIn('status', ['pending', 'approved', 'rejected'])
                ->latest('updated_at')
                ->limit(8)
                ->get();

            foreach ($approvals as $apr) {
                $ts = $apr->updated_at ?? $apr->created_at ?? now();
                $key = 'apr-'.$apr->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'approval',
                    'title' => "Approval ({$apr->status}): {$apr->reference_no}",
                    'body' => Str::headline((string) $apr->approval_type).' • '.Str::headline((string) $apr->status),
                    'actor_name' => $apr->requester?->name,
                    'href' => '/workflows/approvals',
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Approval',
                ];
            }
        }

        // 8. Assigned Tasks & Scheduled Activities
        if ($user->can('tasks.view')) {
            $tasksQuery = WorkflowTask::query()
                ->with('assignee:id,name')
                ->whereIn('status', ['pending', 'in_progress', 'open'])
                ->latest('updated_at')
                ->limit(8);

            if (! $isExecutive) {
                $tasksQuery->where('assigned_user_id', $user->id);
            }

            foreach ($tasksQuery->get() as $task) {
                $ts = $task->updated_at ?? $task->created_at ?? now();
                $key = 'task-'.$task->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'task',
                    'title' => "Task: {$task->title}",
                    'body' => "{$task->reference_no} • Priority: ".ucfirst((string) $task->priority),
                    'actor_name' => $task->assignee?->name,
                    'href' => '/workflows/tasks',
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Task',
                ];
            }
        }

        if ($user->can('activities.view')) {
            $activitiesQuery = RecordActivity::query()
                ->with('assignee:id,name')
                ->latest('updated_at')
                ->limit(6);

            if (! $isExecutive) {
                $activitiesQuery->where('assigned_to', $user->id);
            }

            foreach ($activitiesQuery->get() as $act) {
                $ts = $act->updated_at ?? $act->created_at ?? now();
                $key = 'act-'.$act->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => $act->summary ?: Str::headline((string) $act->activity_type),
                    'body' => Str::limit((string) ($act->description ?? 'Scheduled activity'), 90),
                    'actor_name' => $act->assignee?->name,
                    'href' => '/workflows/activities',
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Activity',
                ];
            }
        }

        // 9. Client Communications (SMS / Email / Missed Calls / Failed Outgoing — strictly Contact Inbox scoped)
        if ($user->can('clients.view')) {
            $msgQuery = CommunicationMessage::query()
                ->with(['conversation.client', 'sender:id,name'])
                ->latest('occurred_at')
                ->latest('id')
                ->limit(12);

            if (! $isExecutive && ! $isSalesManager) {
                $msgQuery->whereHas('conversation.client', fn ($q) => $q->where('assigned_cro_id', $user->id));
            }

            foreach ($msgQuery->get() as $msg) {
                $client = $msg->conversation?->client;
                if (! $client || ! $user->can('view', $client)) {
                    continue;
                }
                $ts = $msg->occurred_at ?? $msg->created_at ?? now();
                $channel = strtoupper((string) ($msg->channel ?? 'MSG'));
                $badge = $msg->status === 'failed'
                    ? 'Failed'
                    : ($msg->channel === 'call' && $msg->status === 'missed' ? 'Missed Call' : 'Message');
                $key = 'msg-'.$msg->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'message',
                    'title' => "{$client->display_name} ({$channel})",
                    'body' => Str::limit(strip_tags((string) ($msg->subject ?: $msg->body)), 90),
                    'actor_name' => $msg->sender?->name ?? ($msg->direction === 'inbound' ? $client->display_name : null),
                    'href' => "/lending/clients/{$client->id}",
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => $badge,
                ];
            }
        }

        // 10. Accounting updates (only business/accounting roles with accounting.view; never Developer)
        if (! $user->hasRole('Developer') && $user->can('accounting.view')) {
            foreach (JournalEntry::query()->latest('updated_at')->limit(4)->get() as $je) {
                $ts = $je->updated_at ?? $je->created_at ?? now();
                $key = 'je-'.$je->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Journal Entry: {$je->entry_number}",
                    'body' => Str::limit((string) ($je->description ?? 'Accounting entry'), 80).' • '.ucfirst((string) $je->status),
                    'actor_name' => null,
                    'href' => '/accounting',
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Accounting',
                ];
            }

            foreach (CustomerInvoice::query()->latest('updated_at')->limit(3)->get() as $inv) {
                $ts = $inv->updated_at ?? $inv->created_at ?? now();
                $key = 'cinv-'.$inv->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Invoice: {$inv->invoice_no}",
                    'body' => 'Status: '.Str::headline((string) $inv->status),
                    'actor_name' => null,
                    'href' => '/accounting/receivables',
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Receivable',
                ];
            }

            foreach (SupplierBill::query()->latest('updated_at')->limit(3)->get() as $bill) {
                $ts = $bill->updated_at ?? $bill->created_at ?? now();
                $key = 'sbill-'.$bill->id;
                $items[$key] = [
                    'id' => $key,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Bill: {$bill->bill_no}",
                    'body' => 'Status: '.Str::headline((string) $bill->status),
                    'actor_name' => null,
                    'href' => '/accounting/payables',
                    'is_unread' => $this->isItemUnread($key, $ts, $seenAt, $readItems),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $ts->diffForHumans(),
                    'badge' => 'Payable',
                ];
            }
        }

        $list = array_values($items);
        usort($list, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
        $list = array_slice($list, 0, $limit);

        $unreadCount = count(array_filter($list, static fn (array $i): bool => $i['is_unread']));

        return [
            'items' => $list,
            'unread_count' => $unreadCount,
            'seen_at' => $seenAt?->toIso8601String(),
        ];
    }

    private function getDurableSeenAt(User $user): ?CarbonInterface
    {
        $state = NotificationReadState::query()->where('user_id', $user->id)->first();

        return $state?->seen_at ? Carbon::parse($state->seen_at) : null;
    }

    private function isItemUnread(string $key, CarbonInterface $timestamp, ?CarbonInterface $seenAt, $readItems): bool
    {
        $itemReadAt = $readItems->get($key);
        if ($itemReadAt !== null) {
            $parsedReadAt = $itemReadAt instanceof CarbonInterface ? $itemReadAt : Carbon::parse((string) $itemReadAt);
            if ($parsedReadAt->greaterThanOrEqualTo($timestamp)) {
                return false;
            }
        }

        if ($seenAt === null) {
            return $timestamp->greaterThanOrEqualTo(now()->subDay());
        }

        return $timestamp->greaterThan($seenAt);
    }
}
