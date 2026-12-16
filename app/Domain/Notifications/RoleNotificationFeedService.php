<?php

namespace App\Domain\Notifications;

use App\Models\Accounting\CustomerInvoice;
use App\Models\Accounting\SupplierBill;
use App\Models\CommunicationMessage;
use App\Models\CreditInvestigation;
use App\Models\JournalEntry;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\RecordActivity;
use App\Models\User;
use App\Models\WorkflowApprovalRequest;
use App\Models\WorkflowTask;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RoleNotificationFeedService
{
    private const SEEN_CACHE_PREFIX = 'notifications:seen_at:';

    public function getFeed(User $user, int $limit = 35): array
    {
        $seenAt = $this->getSeenAt($user);
        $items = [];

        // 1. Personal Laravel database notifications
        foreach ($user->notifications()->latest()->limit(15)->get() as $notification) {
            $data = is_array($notification->data) ? $notification->data : [];
            $createdAt = $notification->created_at ?? now();
            $items[] = [
                'id' => 'db-'.$notification->id,
                'notification_id' => $notification->id,
                'category' => $data['category'] ?? 'system',
                'title' => (string) ($data['title'] ?? 'System Notification'),
                'body' => (string) ($data['message'] ?? $data['body'] ?? ''),
                'actor_name' => $data['actor_name'] ?? null,
                'href' => (string) ($data['href'] ?? $data['url'] ?? '/dashboard'),
                'is_unread' => $notification->read_at === null,
                'created_at' => $createdAt->toIso8601String(),
                'time_ago' => $this->formatTimeAgo($createdAt),
                'badge' => $data['badge'] ?? 'Alert',
            ];
        }

        $isGlobalExec = $user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer']);
        $isSalesManager = $user->hasRole('Sales Manager');
        $isCad = $user->hasRole('Credit Assessment Department');
        $isCro = $user->hasRole('Client Relations Officer') || $user->hasRole('User');
        $isInvestigator = $user->hasRole('Credit Investigator');
        $isHr = $user->hasRole('Human Resources');

        // 2. Leads (new / updated leads visible to role)
        if ($user->can('leads.view')) {
            $leadsQuery = Lead::query()
                ->with(['assignedCro:id,name', 'stage:id,name'])
                ->latest('updated_at')
                ->limit(10);

            if (! $isGlobalExec && ! $isSalesManager) {
                $leadsQuery->where('assigned_cro_id', $user->id);
            }

            foreach ($leadsQuery->get() as $lead) {
                $ts = $lead->updated_at ?? $lead->created_at ?? now();
                $stageLabel = $lead->stage?->name ?? ucfirst((string) $lead->status);
                $items[] = [
                    'id' => 'lead-'.$lead->id,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Lead: {$lead->company_or_name}",
                    'body' => "{$lead->lead_code} • Stage: {$stageLabel}",
                    'actor_name' => $lead->assignedCro?->name,
                    'href' => "/crm/leads/{$lead->id}",
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Lead',
                ];
            }
        }

        // 3. Loan Applications / Opportunities
        if ($user->can('loan-applications.view') || $user->can('opportunities.view')) {
            $appsQuery = LoanApplication::query()
                ->with(['primaryClient:id,display_name', 'assignedCro:id,name', 'assignedCad:id,name'])
                ->latest('updated_at')
                ->limit(12);

            if (! $isGlobalExec && ! $isSalesManager && ! $isCad) {
                if ($isInvestigator) {
                    $appsQuery->whereHas('investigations', fn ($q) => $q->where('assigned_investigator_id', $user->id));
                } elseif ($isHr) {
                    $appsQuery->where(fn ($q) => $q
                        ->where('opportunity_stage', 'awaiting_insurance')
                        ->orWhereHas('insuranceRecords', fn ($iq) => $iq->where('assigned_to', $user->id)));
                } elseif ($isCro) {
                    $appsQuery->where('assigned_cro_id', $user->id);
                } else {
                    $appsQuery->whereRaw('1 = 0');
                }
            }

            foreach ($appsQuery->get() as $app) {
                $ts = $app->updated_at ?? $app->created_at ?? now();
                $clientName = $app->primaryClient?->display_name ?? $app->application_no;
                $stageText = Str::of((string) ($app->opportunity_stage ?: $app->status))->replace('_', ' ')->title();
                $items[] = [
                    'id' => 'opp-'.$app->id,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Opportunity: {$clientName}",
                    'body' => "{$app->application_no} • {$stageText} ({$app->current_phase_code})",
                    'actor_name' => $app->assignedCad?->name ?? $app->assignedCro?->name,
                    'href' => "/opportunities/{$app->id}",
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Opportunity',
                ];
            }
        }

        // 4. Credit Investigations
        if ($user->can('credit-investigations.view')) {
            $invQuery = CreditInvestigation::query()
                ->with(['application:id,application_no', 'investigator:id,name'])
                ->latest('updated_at')
                ->limit(8);

            if (! $isGlobalExec && ! $isCad) {
                $invQuery->where('assigned_investigator_id', $user->id);
            }

            foreach ($invQuery->get() as $inv) {
                $ts = $inv->updated_at ?? $inv->created_at ?? now();
                $appNo = $inv->application?->application_no ?? "App #{$inv->loan_application_id}";
                $appt = $inv->scheduled_date ? substr((string) $inv->scheduled_date, 0, 10).' '.($inv->start_time ?? '') : 'Unscheduled';
                $items[] = [
                    'id' => 'inv-'.$inv->id,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Investigation: {$appNo}",
                    'body' => trim("Status: ".Str::headline((string) ($inv->appointment_status ?? $inv->status))." • {$appt}"),
                    'actor_name' => $inv->investigator?->name,
                    'href' => "/opportunities/{$inv->loan_application_id}?tab=Credit+Investigation",
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Investigation',
                ];
            }
        }

        // 5. Pending Approvals (CEO / COO / authorized approvers)
        if ($user->can('approvals.view') || $user->can('credit-committee.decide')) {
            $approvals = WorkflowApprovalRequest::query()
                ->with(['requester:id,name', 'instance'])
                ->where('status', 'pending')
                ->latest('updated_at')
                ->limit(8)
                ->get();

            foreach ($approvals as $apr) {
                $ts = $apr->updated_at ?? $apr->created_at ?? now();
                $items[] = [
                    'id' => 'apr-'.$apr->id,
                    'notification_id' => null,
                    'category' => 'approval',
                    'title' => "Approval Needed: {$apr->reference_no}",
                    'body' => Str::headline((string) $apr->approval_type).' • Pending decision',
                    'actor_name' => $apr->requester?->name,
                    'href' => '/workflows/approvals',
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Approval',
                ];
            }
        }

        // 6. Tasks & Scheduled Activities assigned to user (or all for execs)
        $tasksQuery = WorkflowTask::query()
            ->with('assignee:id,name')
            ->whereIn('status', ['pending', 'in_progress', 'open'])
            ->latest('updated_at')
            ->limit(8);

        if (! $isGlobalExec) {
            $tasksQuery->where('assigned_user_id', $user->id);
        }

        foreach ($tasksQuery->get() as $task) {
            $ts = $task->updated_at ?? $task->created_at ?? now();
            $items[] = [
                'id' => 'task-'.$task->id,
                'notification_id' => null,
                'category' => 'task',
                'title' => "Task: {$task->title}",
                'body' => "{$task->reference_no} • Priority: ".ucfirst((string) $task->priority),
                'actor_name' => $task->assignee?->name,
                'href' => '/workflows/tasks',
                'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                'created_at' => $ts->toIso8601String(),
                'time_ago' => $this->formatTimeAgo($ts),
                'badge' => 'Task',
            ];
        }

        $activitiesQuery = RecordActivity::query()
            ->with('assignee:id,name')
            ->latest('updated_at')
            ->limit(6);
        if (! $isGlobalExec) {
            $activitiesQuery->where('assigned_to', $user->id);
        }
        foreach ($activitiesQuery->get() as $act) {
            $ts = $act->updated_at ?? $act->created_at ?? now();
            $items[] = [
                'id' => 'act-'.$act->id,
                'notification_id' => null,
                'category' => 'activity',
                'title' => $act->summary ?: Str::headline((string) $act->activity_type),
                'body' => Str::limit((string) ($act->description ?? 'Scheduled activity'), 90),
                'actor_name' => $act->assignee?->name,
                'href' => '/workflows/activities',
                'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                'created_at' => $ts->toIso8601String(),
                'time_ago' => $this->formatTimeAgo($ts),
                'badge' => 'Activity',
            ];
        }

        // 7. Messages (Contact / Client Communications)
        if ($user->can('clients.view') || $user->can('leads.view') || $isGlobalExec) {
            $msgQuery = CommunicationMessage::query()
                ->with(['conversation.client:id,display_name,assigned_cro_id', 'sender:id,name'])
                ->latest('occurred_at')
                ->latest('id')
                ->limit(10);

            if (! $isGlobalExec && ! $isSalesManager) {
                $msgQuery->whereHas('conversation.client', fn ($q) => $q->where('assigned_cro_id', $user->id));
            }

            foreach ($msgQuery->get() as $msg) {
                $ts = $msg->occurred_at ?? $msg->created_at ?? now();
                $client = $msg->conversation?->client;
                $clientName = $client?->display_name ?? 'Contact Message';
                $channel = strtoupper((string) ($msg->channel ?? 'MSG'));
                $items[] = [
                    'id' => 'msg-'.$msg->id,
                    'notification_id' => null,
                    'category' => 'message',
                    'title' => "{$clientName} ({$channel})",
                    'body' => Str::limit(strip_tags((string) ($msg->subject ?: $msg->body)), 90),
                    'actor_name' => $msg->sender?->name ?? ($msg->direction === 'inbound' ? $clientName : null),
                    'href' => $client ? "/lending/clients/{$client->id}" : '/lending/clients',
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Message',
                ];
            }
        }

        // 8. Accounting updates (for roles with accounting.view)
        if ($user->can('accounting.view')) {
            foreach (JournalEntry::query()->latest('updated_at')->limit(4)->get() as $je) {
                $ts = $je->updated_at ?? $je->created_at ?? now();
                $items[] = [
                    'id' => 'je-'.$je->id,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Journal Entry: {$je->entry_number}",
                    'body' => Str::limit((string) ($je->description ?? 'Accounting entry'), 80).' • '.ucfirst((string) $je->status),
                    'actor_name' => null,
                    'href' => '/accounting',
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Accounting',
                ];
            }

            foreach (CustomerInvoice::query()->latest('updated_at')->limit(3)->get() as $inv) {
                $ts = $inv->updated_at ?? $inv->created_at ?? now();
                $items[] = [
                    'id' => 'cinv-'.$inv->id,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Invoice: {$inv->invoice_no}",
                    'body' => 'Status: '.Str::headline((string) $inv->status),
                    'actor_name' => null,
                    'href' => '/accounting/receivables',
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Receivable',
                ];
            }

            foreach (SupplierBill::query()->latest('updated_at')->limit(3)->get() as $bill) {
                $ts = $bill->updated_at ?? $bill->created_at ?? now();
                $items[] = [
                    'id' => 'sbill-'.$bill->id,
                    'notification_id' => null,
                    'category' => 'activity',
                    'title' => "Bill: {$bill->bill_no}",
                    'body' => 'Status: '.Str::headline((string) $bill->status),
                    'actor_name' => null,
                    'href' => '/accounting/payables',
                    'is_unread' => $this->isNewerThanSeen($ts, $seenAt),
                    'created_at' => $ts->toIso8601String(),
                    'time_ago' => $this->formatTimeAgo($ts),
                    'badge' => 'Payable',
                ];
            }
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['created_at'], $a['created_at']));
        $items = array_slice($items, 0, $limit);

        $unreadCount = count(array_filter($items, static fn (array $i): bool => $i['is_unread']));

        return [
            'items' => $items,
            'unread_count' => $unreadCount,
            'seen_at' => $seenAt?->toIso8601String(),
        ];
    }

    public function getUnreadCount(User $user): int
    {
        $dbUnread = $user->unreadNotifications()->count();
        $seenAt = $this->getSeenAt($user);

        if ($seenAt === null) {
            return $this->getFeed($user, 20)['unread_count'];
        }

        $feed = $this->getFeed($user, 20);

        return max($dbUnread, $feed['unread_count']);
    }

    public function markAllSeen(User $user): void
    {
        $user->unreadNotifications->markAsRead();
        Cache::put(self::SEEN_CACHE_PREFIX.$user->id, now()->toIso8601String(), now()->addDays(30));
    }

    private function getSeenAt(User $user): ?CarbonInterface
    {
        $raw = Cache::get(self::SEEN_CACHE_PREFIX.$user->id);

        return is_string($raw) && $raw !== '' ? Carbon::parse($raw) : null;
    }

    private function isNewerThanSeen(CarbonInterface $timestamp, ?CarbonInterface $seenAt): bool
    {
        if ($seenAt === null) {
            return $timestamp->greaterThanOrEqualTo(now()->subDay());
        }

        return $timestamp->greaterThan($seenAt);
    }

    private function formatTimeAgo(CarbonInterface $timestamp): string
    {
        return $timestamp->diffForHumans();
    }
}
