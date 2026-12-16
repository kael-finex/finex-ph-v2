<?php

namespace App\Http\Controllers\Governance;

use App\Domain\Accounting\AccountingGovernanceService;
use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\CommunicationLog;
use App\Models\Department;
use App\Models\HrEmployeeRecord;
use App\Models\ItTicket;
use App\Models\JournalEntry;
use App\Models\LegalCase;
use App\Models\MarketingCampaign;
use App\Models\Position;
use App\Models\PrivacyRequest;
use App\Models\RegulatoryReport;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class OperationsController extends Controller
{
    public function __construct(
        private readonly AccountingGovernanceService $accountingService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function accountingIndex(Request $request): Response
    {
        abort_unless($request->user()->can('accounting.view'), 403);

        return Inertia::render('accounting/index', [
            'accounts' => ChartOfAccount::query()->orderBy('account_code')->get(),
            'entries' => JournalEntry::query()->with(['lines.account', 'creator:id,name', 'poster:id,name'])->latest()->limit(50)->get(),
            'canPost' => $request->user()->can('accounting.post'),
        ]);
    }

    public function storeAccount(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.post'), 403);

        $validated = $request->validate([
            'account_code' => ['required', 'string', 'max:32', 'unique:chart_of_accounts,account_code'],
            'account_name' => ['required', 'string', 'max:255'],
            'account_type' => ['required', 'in:asset,liability,equity,revenue,expense,income'],
            'account_classification' => ['nullable', 'string', 'max:64'],
            'parent_id' => ['nullable', 'exists:chart_of_accounts,id'],
        ]);

        $this->accountingService->createAccount($validated, $request->user());

        return back()->with('success', 'Chart of Account record created (pending accounting policy approval).');
    }

    public function updateAccount(Request $request, ChartOfAccount $account): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.post'), 403);
        $validated = $request->validate([
            'account_name' => ['required', 'string', 'max:255'],
            'account_type' => ['required', 'in:asset,liability,equity,revenue,expense,income'],
            'account_classification' => ['nullable', 'string', 'max:64'],
            'parent_id' => ['nullable', 'exists:chart_of_accounts,id', 'not_in:'.$account->id],
        ]);
        try {
            $this->accountingService->updateAccount($account, $validated, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['account' => $e->getMessage()]);
        }

        return back()->with('success', 'Chart of Account updated.');
    }

    public function archiveAccount(Request $request, ChartOfAccount $account): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.post'), 403);
        try {
            $this->accountingService->archiveAccount($account, $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['account' => $e->getMessage()]);
        }

        return back()->with('success', 'Chart of Account archived.');
    }

    public function storeJournalEntry(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.post'), 403);

        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:128'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.chart_of_account_id' => ['required', 'exists:chart_of_accounts,id'],
            'lines.*.debit_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.credit_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ]);

        $this->accountingService->createJournalEntry($validated, $validated['lines'], $request->user());

        return back()->with('success', 'Balanced journal entry recorded as draft.');
    }

    public function postJournalEntry(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.post'), 403);

        $this->accountingService->postJournalEntry($journalEntry, $request->user());

        return back()->with('success', 'Journal entry posted.');
    }

    public function updateJournalEntry(Request $request, JournalEntry $journalEntry): RedirectResponse
    {
        abort_unless($request->user()->can('accounting.post'), 403);
        $validated = $request->validate([
            'entry_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:2'],
            'lines.*.chart_of_account_id' => ['required', 'exists:chart_of_accounts,id'],
            'lines.*.debit_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.credit_amount' => ['required', 'numeric', 'min:0'],
            'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ]);
        try {
            $this->accountingService->updateDraftJournalEntry($journalEntry, $validated, $validated['lines'], $request->user());
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['journal' => $e->getMessage()]);
        }

        return back()->with('success', 'Draft journal entry updated.');
    }

    public function legalIndex(Request $request): Response
    {
        abort_unless($request->user()->can('legal.view'), 403);

        return Inertia::render('legal/index', [
            'cases' => LegalCase::query()->with(['client:id,client_code,display_name', 'loanAccount:id,account_number,outstanding_balance', 'counsel:id,name'])->latest()->get(),
            'clients' => Client::query()->select('id', 'client_code', 'display_name')->limit(100)->get(),
            'canManage' => $request->user()->can('legal.manage'),
        ]);
    }

    public function storeLegalCase(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('legal.manage'), 403);

        $validated = $request->validate([
            'client_id' => ['required', 'exists:clients,id'],
            'loan_account_id' => ['nullable', 'exists:loan_accounts,id'],
            'case_type' => ['required', 'string', 'max:64'],
            'demand_deadline_date' => ['nullable', 'date'],
            'legal_notes' => ['nullable', 'string'],
        ]);

        $case = DB::transaction(function () use ($validated, $request) {
            $record = LegalCase::query()->create([
                'case_number' => 'LEG-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'client_id' => $validated['client_id'],
                'loan_account_id' => $validated['loan_account_id'] ?? null,
                'case_type' => $validated['case_type'],
                'status' => 'endorsed',
                'demand_deadline_date' => $validated['demand_deadline_date'] ?? null,
                'endorsed_by' => $request->user()->id,
                'legal_notes' => $validated['legal_notes'] ?? null,
                'is_legal_hold' => true,
            ]);

            $this->auditLogger->log('legal.case.created', 'legal_case', $record->id, null, [
                'case_number' => $record->case_number,
                'case_type' => $record->case_type,
            ], $request->user());

            return $record;
        });

        return back()->with('success', "Legal case {$case->case_number} endorsed with legal hold.");
    }

    public function updateLegalCase(Request $request, LegalCase $legalCase): RedirectResponse
    {
        abort_unless($request->user()->can('legal.manage'), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:endorsed,demand_sent,for_filing,litigation,settled,closed'],
            'legal_notes' => ['nullable', 'string'],
            'is_legal_hold' => ['boolean'],
        ]);

        $prev = ['status' => $legalCase->status, 'is_legal_hold' => $legalCase->is_legal_hold];
        $legalCase->update([
            'status' => $validated['status'],
            'legal_notes' => $validated['legal_notes'] ?? $legalCase->legal_notes,
            'is_legal_hold' => $validated['is_legal_hold'] ?? $legalCase->is_legal_hold,
            'demand_letter_sent_at' => $validated['status'] === 'demand_sent' && ! $legalCase->demand_letter_sent_at ? now() : $legalCase->demand_letter_sent_at,
        ]);

        $this->auditLogger->log('legal.case.updated', 'legal_case', $legalCase->id, $prev, [
            'status' => $legalCase->status,
            'is_legal_hold' => $legalCase->is_legal_hold,
        ], $request->user());

        return back()->with('success', 'Legal case updated.');
    }

    public function complianceIndex(Request $request): Response
    {
        abort_unless($request->user()->can('compliance-screenings.view'), 403);

        return Inertia::render('compliance/index', [
            'reports' => RegulatoryReport::query()->with(['preparer:id,name', 'reviewer:id,name'])->latest()->get(),
            'privacyRequests' => PrivacyRequest::query()->with(['client:id,client_code,display_name', 'handler:id,name'])->latest()->get(),
            'clients' => Client::query()->select('id', 'client_code', 'display_name')->limit(100)->get(),
            'canManage' => $request->user()->can('compliance-screenings.manage'),
        ]);
    }

    public function storeRegulatoryReport(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('compliance-screenings.manage'), 403);

        $validated = $request->validate([
            'report_type' => ['required', 'in:AMLA_CTR,AMLA_STR,CIC_SUBMISSION,BIR_DST'],
            'period_label' => ['required', 'string', 'max:64'],
            'record_count' => ['required', 'integer', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $report = RegulatoryReport::query()->create([
            'report_code' => $validated['report_type'].'-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'report_type' => $validated['report_type'],
            'period_label' => $validated['period_label'],
            'status' => 'draft',
            'config_status' => 'pending_compliance_policy',
            'record_count' => $validated['record_count'],
            'total_amount' => $validated['total_amount'],
            'prepared_by' => $request->user()->id,
            'notes' => $validated['notes'] ?? null,
        ]);

        $this->auditLogger->log('compliance.report.created', 'regulatory_report', $report->id, null, [
            'report_code' => $report->report_code,
            'report_type' => $report->report_type,
        ], $request->user());

        return back()->with('success', "Regulatory report {$report->report_code} drafted.");
    }

    public function storePrivacyRequest(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('compliance-screenings.manage'), 403);

        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'request_type' => ['required', 'in:access,rectification,erasure,retention_review'],
            'due_date' => ['nullable', 'date'],
            'resolution_notes' => ['nullable', 'string'],
        ]);

        $hasLegalHold = ! empty($validated['client_id'])
            && LegalCase::query()->where('client_id', $validated['client_id'])->where('is_legal_hold', true)->exists();

        $privacyRequest = PrivacyRequest::query()->create([
            'request_number' => 'DPO-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            'client_id' => $validated['client_id'] ?? null,
            'request_type' => $validated['request_type'],
            'status' => $hasLegalHold && $validated['request_type'] === 'erasure' ? 'blocked_legal_hold' : 'open',
            'legal_hold_blocked' => $hasLegalHold && $validated['request_type'] === 'erasure',
            'due_date' => $validated['due_date'] ?? null,
            'handled_by' => $request->user()->id,
            'resolution_notes' => $validated['resolution_notes'] ?? null,
        ]);

        $this->auditLogger->log('privacy.request.created', 'privacy_request', $privacyRequest->id, null, [
            'request_number' => $privacyRequest->request_number,
            'legal_hold_blocked' => $privacyRequest->legal_hold_blocked,
        ], $request->user());

        return back()->with('success', "Data Privacy request {$privacyRequest->request_number} logged.");
    }

    public function operationsIndex(Request $request): Response
    {
        $user = $request->user();
        abort_unless(
            $user->can('hr.view') || $user->can('marketing.view') || $user->can('it.view') || $user->can('reports.view'),
            403
        );

        return Inertia::render('operations/index', [
            'hrRecords' => $user->can('hr.view')
                ? HrEmployeeRecord::query()->with(['user:id,name,email', 'department:id,name', 'position:id,title'])->latest()->get()
                : [],
            'campaigns' => $user->can('marketing.view')
                ? MarketingCampaign::query()->with('owner:id,name')->latest()->get()
                : [],
            'tickets' => $user->can('it.view')
                ? ItTicket::query()->with(['requester:id,name', 'assignee:id,name'])->latest()->get()
                : [],
            'communicationLogs' => CommunicationLog::query()->with(['client:id,client_code,display_name', 'logger:id,name'])->latest()->limit(50)->get(),
            'users' => User::query()->select('id', 'name', 'email')->orderBy('name')->get(),
            'departments' => Department::query()->select('id', 'name')->orderBy('name')->get(),
            'positions' => Position::query()->select('id', 'title', 'department_id')->orderBy('title')->get(),
            'capabilities' => [
                'hr' => $user->can('hr.manage'),
                'marketing' => $user->can('marketing.manage'),
                'it' => $user->can('it.manage'),
            ],
        ]);
    }

    public function storeHrRecord(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('hr.manage'), 403);

        $validated = $request->validate([
            'user_id' => ['required', 'exists:users,id', 'unique:hr_employee_records,user_id'],
            'employee_code' => ['required', 'string', 'max:32', 'unique:hr_employee_records,employee_code'],
            'employment_status' => ['required', 'in:active,probationary,on_leave,separated'],
            'hire_date' => ['nullable', 'date'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'position_id' => ['nullable', 'exists:positions,id'],
        ]);

        $record = HrEmployeeRecord::query()->create($validated);
        $this->auditLogger->log('hr.record.created', 'hr_employee_record', $record->id, null, ['employee_code' => $record->employee_code], $request->user());

        return back()->with('success', 'HR employee record created.');
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('marketing.manage'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'string', 'max:64'],
            'status' => ['required', 'in:planned,active,paused,completed'],
            'budget_amount' => ['required', 'numeric', 'min:0'],
        ]);

        $campaign = MarketingCampaign::query()->create([
            'campaign_code' => 'MKT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            ...$validated,
            'owner_id' => $request->user()->id,
        ]);

        $this->auditLogger->log('marketing.campaign.created', 'marketing_campaign', $campaign->id, null, ['campaign_code' => $campaign->campaign_code], $request->user());

        return back()->with('success', 'Marketing campaign created.');
    }

    public function storeItTicket(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('it.manage') || $request->user()->can('it.view'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:64'],
            'priority' => ['required', 'in:low,normal,high,critical'],
        ]);

        $ticket = ItTicket::query()->create([
            'ticket_number' => 'IT-'.now()->format('Ymd').'-'.strtoupper(Str::random(4)),
            ...$validated,
            'status' => 'open',
            'requester_id' => $request->user()->id,
        ]);

        $this->auditLogger->log('it.ticket.created', 'it_ticket', $ticket->id, null, ['ticket_number' => $ticket->ticket_number], $request->user());

        return back()->with('success', "IT ticket {$ticket->ticket_number} submitted.");
    }

    public function storeCommunicationLog(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'client_id' => ['nullable', 'exists:clients,id'],
            'loan_application_id' => ['nullable', 'exists:loan_applications,id'],
            'channel' => ['required', 'in:phone,sms,email,field_visit,letter'],
            'direction' => ['required', 'in:outbound,inbound'],
            'summary' => ['required', 'string', 'max:2000'],
        ]);

        $log = CommunicationLog::query()->create([
            ...$validated,
            'logged_by' => $request->user()->id,
            'logged_at' => now(),
        ]);

        $this->auditLogger->log('communication.logged', 'communication_log', $log->id, null, ['channel' => $log->channel], $request->user());

        return back()->with('success', 'Communication logged.');
    }
}
