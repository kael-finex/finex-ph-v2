<?php

namespace Database\Seeders;

use App\Domain\Lending\IndustryChecklistService;
use App\Models\AccountingJournal;
use App\Models\AccountingPeriod;
use App\Models\ChartOfAccount;
use App\Models\Client;
use App\Models\CollectionCase;
use App\Models\CommunicationMessage;
use App\Models\CommunicationTemplate;
use App\Models\Conversation;
use App\Models\CorporateClient;
use App\Models\CreditApprovalMemo;
use App\Models\CreditInvestigation;
use App\Models\Department;
use App\Models\DisbursementRequest;
use App\Models\Document;
use App\Models\DocumentFolder;
use App\Models\DocumentType;
use App\Models\DocumentVersion;
use App\Models\IndividualBorrower;
use App\Models\Industry;
use App\Models\InsuranceRecord;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Lead;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use App\Models\LoanDocumentation;
use App\Models\MobileDevice;
use App\Models\User;
use App\Models\WorkflowInstance;
use App\Models\WorkflowTask;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SyntheticDemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $dev = User::query()->where('email', 'dev.developer@finex.local')->first() ?? User::query()->first();
        $cro = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Client Relations Officer'))->first() ?? $dev;
        $cad = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Credit Assessment Department'))->first() ?? $dev;
        $ci = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Credit Investigator'))->first() ?? $dev;
        $hr = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Human Resources'))->first() ?? $dev;
        $ceo = User::query()->whereHas('roles', fn ($q) => $q->where('name', 'Chief Executive Officer'))->first() ?? $dev;

        $salesDept = Department::query()->where('code', 'DEPT-SALES')->first();
        $cadDept = Department::query()->where('code', 'DEPT-CAD')->first();
        $industries = Industry::query()->where('is_active', true)->take(6)->get();
        $docType = DocumentType::query()->first() ?? DocumentType::query()->create([
            'code' => 'GEN-DOC',
            'name' => 'General Business Document',
            'category' => 'General Documents',
            'is_active' => true,
        ]);

        // Backfill contact phone/email on existing clients if empty
        Client::query()->whereNull('phone')->update([
            'phone' => '+639175550100',
            'email' => 'contact@synthetic-demo.finex.local',
        ]);

        // 1. Synthetic Corporate & Individual Contacts
        $corpContacts = [
            ['code' => 'CL-DEMO-001', 'name' => 'Metro Luzon Logistics Inc.', 'phone' => '+639175550101', 'email' => 'finance@metroluzon.demo.local', 'addr' => 'Makati City, Metro Manila'],
            ['code' => 'CL-DEMO-002', 'name' => 'Visayas Agri-Trading Corp.', 'phone' => '+639175550102', 'email' => 'treasury@visayasagri.demo.local', 'addr' => 'Cebu City, Cebu'],
            ['code' => 'CL-DEMO-003', 'name' => 'Pacific Cold Chain Solutions', 'phone' => '+639175550103', 'email' => 'ops@pacificcold.demo.local', 'addr' => 'Davao City, Davao del Sur'],
        ];

        $createdClients = [];
        foreach ($corpContacts as $idx => $c) {
            $client = Client::query()->firstOrCreate(
                ['client_code' => $c['code']],
                [
                    'client_type' => 'corporate',
                    'display_name' => $c['name'],
                    'email' => $c['email'],
                    'phone' => $c['phone'],
                    'status' => 'active',
                    'assigned_cro_id' => $cro?->id,
                    'assigned_department_id' => $salesDept?->id,
                    'duplicate_review_status' => 'confirmed_unique',
                    'created_by' => $cro?->id ?? 1,
                ],
            );

            CorporateClient::query()->firstOrCreate(
                ['client_id' => $client->id],
                [
                    'registered_name' => $c['name'],
                    'trade_name' => $c['name'],
                    'registration_number_masked' => 'SEC-DEMO-00'.($idx + 1),
                    'registration_number_hash' => hash('sha256', $c['code']),
                    'business_type' => 'corporation',
                    'industry_code' => $industries[$idx % max(1, $industries->count())]?->code ?? 'IND-01',
                    'business_address' => $c['addr'],
                    'years_in_operation' => 5 + $idx,
                ],
            );

            $createdClients[] = $client;
        }

        $indivClient = Client::query()->firstOrCreate(
            ['client_code' => 'CL-DEMO-004'],
            [
                'client_type' => 'individual',
                'display_name' => 'Marco Antonio Reyes (Demo)',
                'email' => 'marco.reyes@demo.finex.local',
                'phone' => '+639175550104',
                'status' => 'active',
                'assigned_cro_id' => $cro?->id,
                'assigned_department_id' => $salesDept?->id,
                'duplicate_review_status' => 'confirmed_unique',
                'created_by' => $cro?->id ?? 1,
            ],
        );

        IndividualBorrower::query()->firstOrCreate(
            ['client_id' => $indivClient->id],
            [
                'first_name' => 'Marco Antonio',
                'last_name' => 'Reyes',
                'nationality' => 'Filipino',
                'civil_status' => 'Married',
                'residential_address' => 'Quezon City, Metro Manila',
                'employment_status' => 'Self-Employed',
                'employer_name' => 'Reyes Hardware & Supply',
                'monthly_income' => 185000,
                'id_type' => 'Passport',
                'id_number_masked' => 'P***8821',
                'id_number_hash' => hash('sha256', 'CL-DEMO-004'),
            ],
        );
        $createdClients[] = $indivClient;

        // 2. Synthetic Leads across all 6 official stages + Lost
        $leadStages = [
            ['code' => 'LD-DEMO-01', 'name' => 'Sunrise Builders Co.', 'stage' => 'new', 'amount' => 1500000],
            ['code' => 'LD-DEMO-02', 'name' => 'Northstar Freight Services', 'stage' => 'contacted', 'amount' => 2200000],
            ['code' => 'LD-DEMO-03', 'name' => 'Golden Harvest Milling', 'stage' => 'qualified', 'amount' => 3500000],
            ['code' => 'LD-DEMO-04', 'name' => 'Bayanihan Medical Clinic', 'stage' => 'requirements_collected', 'amount' => 1800000],
            ['code' => 'LD-DEMO-05', 'name' => 'Tagaytay Ridge Hospitality', 'stage' => 'complete', 'amount' => 4000000],
            ['code' => 'LD-DEMO-06', 'name' => 'Cebu Coastal Shipyard', 'stage' => 'lost', 'amount' => 950000],
        ];

        $checklistService = app(IndustryChecklistService::class);
        foreach ($leadStages as $idx => $ls) {
            $ind = $industries[$idx % max(1, $industries->count())] ?? null;
            $lead = Lead::query()->firstOrCreate(
                ['lead_code' => $ls['code']],
                [
                    'company_or_name' => $ls['name'],
                    'contact_person' => 'Demo Contact '.($idx + 1),
                    'email' => "lead{$idx}@demo.finex.local",
                    'phone' => '+63917555020'.$idx,
                    'lead_source' => 'referral',
                    'stage' => $ls['stage'],
                    'stage_entered_at' => now()->subDays(6 - $idx),
                    'priority' => $idx % 2 === 0 ? 'high' : 'normal',
                    'industry_id' => $ind?->id,
                    'business_entity_type' => 'corporation',
                    'estimated_amount' => $ls['amount'],
                    'loan_purpose' => 'Working Capital & Fleet Expansion',
                    'assigned_cro_id' => $cro?->id,
                    'assigned_department_id' => $salesDept?->id,
                    'next_follow_up_at' => now()->addDays($idx + 1),
                    'first_call_notes' => '[Note] Initial synthetic qualification call completed.',
                    'lost_reason' => $ls['stage'] === 'lost' ? 'Borrower deferred expansion plan.' : null,
                ],
            );

            if ($ind && $lead->checklistItems()->count() === 0 && $dev) {
                $checklistService->syncLeadChecklist($lead, $ind->id, $dev, false);
            }
        }

        // 3. Synthetic Opportunities across all 8 stages + Disbursed
        $oppSpecs = [
            ['no' => 'APP-DEMO-001', 'stage' => 'new', 'amount' => 2500000, 'client' => $createdClients[0]],
            ['no' => 'APP-DEMO-002', 'stage' => 'scheduled', 'amount' => 3200000, 'client' => $createdClients[1]],
            ['no' => 'APP-DEMO-003', 'stage' => 'ongoing', 'amount' => 1750000, 'client' => $createdClients[2]],
            ['no' => 'APP-DEMO-004', 'stage' => 'for_approval', 'amount' => 4500000, 'client' => $createdClients[0]],
            ['no' => 'APP-DEMO-005', 'stage' => 'contracted', 'amount' => 2800000, 'client' => $createdClients[1]],
            ['no' => 'APP-DEMO-006', 'stage' => 'awaiting_insurance', 'amount' => 1950000, 'client' => $createdClients[2]],
            ['no' => 'APP-DEMO-007', 'stage' => 'for_disbursement', 'amount' => 3000000, 'client' => $createdClients[3]],
            ['no' => 'APP-DEMO-008', 'stage' => 'for_disbursement', 'amount' => 2100000, 'client' => $createdClients[0], 'disbursed' => true],
        ];

        $demoApps = [];
        foreach ($oppSpecs as $idx => $spec) {
            $isDisbursed = ! empty($spec['disbursed']);
            $app = LoanApplication::query()->firstOrCreate(
                ['application_no' => $spec['no']],
                [
                    'primary_client_id' => $spec['client']->id,
                    'industry_id' => $industries[$idx % max(1, $industries->count())]?->id,
                    'loan_product_name' => 'SME Term Loan',
                    'requested_amount' => $spec['amount'],
                    'requested_term_months' => 12,
                    'loan_purpose' => 'Working Capital & Equipment',
                    'opportunity_stage' => $spec['stage'],
                    'status' => $isDisbursed ? 'disbursed' : $spec['stage'],
                    'disbursed_outcome' => $isDisbursed ? 'disbursed' : null,
                    'assigned_cro_id' => $cro?->id,
                    'assigned_cad_id' => $cad?->id,
                    'assigned_department_id' => $cadDept?->id,
                    'created_by' => $cad?->id ?? 1,
                ],
            );
            $demoApps[] = $app;

            if (in_array($spec['stage'], ['scheduled', 'ongoing'], true)) {
                CreditInvestigation::query()->firstOrCreate(
                    ['loan_application_id' => $app->id],
                    [
                        'investigation_type' => 'business_verification',
                        'subject_client_id' => $spec['client']->id,
                        'assigned_investigator_id' => $ci?->id,
                        'visit_type' => 'onsite',
                        'scheduled_date' => now()->addDays($idx + 1)->toDateString(),
                        'start_time' => '10:00:00',
                        'end_time' => '11:30:00',
                        'location' => 'Metro Manila Client Site',
                        'appointment_status' => 'scheduled',
                        'status' => $spec['stage'] === 'scheduled' ? 'scheduled' : 'in_progress',
                        'notes' => 'Synthetic field investigation appointment.',
                    ],
                );
            }

            if (in_array($spec['stage'], ['for_approval', 'contracted', 'awaiting_insurance', 'for_disbursement'], true)) {
                CreditApprovalMemo::query()->firstOrCreate(
                    ['loan_application_id' => $app->id],
                    [
                        'memo_date' => now()->toDateString(),
                        'recommended_amount' => $spec['amount'],
                        'proposed_exposure' => $spec['amount'],
                        'recommended_tenor_months' => 12,
                        'status' => $spec['stage'] === 'for_approval' ? 'pending_decision' : 'approved',
                        'prepared_by' => $cad?->id ?? 1,
                        'approved_by' => $spec['stage'] === 'for_approval' ? null : $ceo?->id,
                    ],
                );
            }

            if (in_array($spec['stage'], ['contracted', 'awaiting_insurance', 'for_disbursement'], true)) {
                LoanDocumentation::query()->firstOrCreate(
                    ['loan_application_id' => $app->id],
                    [
                        'lcps_reference' => 'LCPS-'.$app->application_no,
                        'tila_reference' => 'TILA-'.$app->application_no,
                        'client_approval_status' => $spec['stage'] === 'contracted' ? 'pending' : 'client_approved',
                        'signing_status' => $spec['stage'] === 'contracted' ? 'for_signing' : 'signed',
                        'notarization_status' => $spec['stage'] === 'for_disbursement' ? 'notarized' : 'pending',
                    ],
                );
            }

            if (in_array($spec['stage'], ['awaiting_insurance', 'for_disbursement'], true)) {
                InsuranceRecord::query()->firstOrCreate(
                    ['loan_application_id' => $app->id],
                    [
                        'provider_or_broker' => 'Pioneer Life Insurance',
                        'application_reference' => 'INS-'.$app->application_no,
                        'status' => $spec['stage'] === 'for_disbursement' ? 'issued' : 'applied',
                        'policy_number' => $spec['stage'] === 'for_disbursement' ? 'POL-2026-'.$app->id : null,
                        'expiry_date' => now()->addYear()->toDateString(),
                        'assigned_to' => $hr?->id,
                    ],
                );
            }

            if ($isDisbursed) {
                $loanAccount = LoanAccount::query()->firstOrCreate(
                    ['account_no' => 'LN-DEMO-001'],
                    [
                        'loan_application_id' => $app->id,
                        'primary_client_id' => $app->primary_client_id,
                        'principal_amount' => $spec['amount'],
                        'total_interest' => $spec['amount'] * 0.12,
                        'total_payable' => $spec['amount'] * 1.12,
                        'principal_outstanding' => $spec['amount'],
                        'interest_outstanding' => $spec['amount'] * 0.12,
                        'total_receivable_outstanding' => $spec['amount'] * 1.12,
                        'monthly_interest_rate' => 1.50,
                        'tenor_months' => 12,
                        'payment_frequency' => 'monthly',
                        'loan_date' => now()->subDays(15)->toDateString(),
                        'first_payment_date' => now()->addDays(15)->toDateString(),
                        'maturity_date' => now()->addMonths(12)->toDateString(),
                        'operational_status' => 'active',
                        'days_past_due' => 0,
                        'booked_by' => $cad?->id,
                        'booked_at' => now()->subDays(15),
                    ],
                );

                DisbursementRequest::query()->firstOrCreate(
                    ['request_no' => 'DISB-DEMO-001'],
                    [
                        'loan_application_id' => $app->id,
                        'loan_account_id' => $loanAccount->id,
                        'idempotency_key' => 'disb-demo-001',
                        'gross_amount' => $spec['amount'],
                        'total_deductions' => 25000,
                        'net_proceeds' => $spec['amount'] - 25000,
                        'status' => 'released',
                        'prepared_by' => $cad?->id ?? 1,
                        'approved_by' => $ceo?->id,
                        'approved_at' => now()->subDays(15),
                        'released_by' => $cad?->id,
                        'released_at' => now()->subDays(15),
                        'payment_reference' => 'CHK-2026-0001',
                    ],
                );

                CollectionCase::query()->firstOrCreate(
                    ['loan_account_id' => $loanAccount->id],
                    [
                        'case_no' => 'COL-DEMO-001',
                        'track' => 'pre_default',
                        'bounce_count' => 1,
                        'first_bounce_date' => now()->subDays(5)->toDateString(),
                        'status' => 'monitoring',
                        'assigned_officer_id' => $cro?->id,
                        'notes' => 'Synthetic active loan monitoring case.',
                    ],
                );
            }
        }

        // 4. Synthetic Tasks
        $wfInstance = WorkflowInstance::query()->first();
        if ($wfInstance && $dev) {
            foreach (['Verify Endorsement Pack for Metro Luzon', 'Schedule CI Field Visit for Visayas Agri', 'Prepare Contract & TILA for Pacific Cold Chain'] as $idx => $title) {
                WorkflowTask::query()->firstOrCreate(
                    ['reference_no' => 'TSK-DEMO-00'.($idx + 1)],
                    [
                        'workflow_instance_id' => $wfInstance->id,
                        'title' => $title,
                        'description' => 'Synthetic operational task for QA and UAT.',
                        'assigned_user_id' => $idx === 0 ? $cad?->id : ($idx === 1 ? $ci?->id : $cro?->id),
                        'assigned_department_id' => $cadDept?->id,
                        'priority' => $idx === 0 ? 'high' : 'normal',
                        'status' => $idx === 2 ? 'completed' : 'open',
                        'due_date' => now()->addDays($idx + 2),
                        'created_by' => $dev->id,
                    ],
                );
            }
        }

        // 5. Unified Contact Inbox (Conversations, Messages, Templates)
        foreach ($createdClients as $idx => $client) {
            $conv = Conversation::query()->firstOrCreate(
                ['client_id' => $client->id],
                [
                    'contact_phone' => $client->phone,
                    'contact_email' => $client->email,
                    'contact_label' => $client->display_name,
                    'assigned_user_id' => $cro?->id,
                    'assigned_department_id' => $salesDept?->id,
                    'channel' => 'sms',
                    'status' => 'open',
                    'unread_count' => $idx === 0 ? 1 : 0,
                    'last_message_preview' => 'Thank you, we will send the updated DTI certificate today.',
                    'last_message_at' => now()->subHours($idx + 1),
                ],
            );

            if ($conv->messages()->count() === 0) {
                CommunicationMessage::query()->create([
                    'conversation_id' => $conv->id,
                    'sender_user_id' => $cro?->id,
                    'channel' => 'sms',
                    'direction' => 'outbound',
                    'body' => "Good day {$client->display_name}, this is FINEX.PH regarding your loan application requirements.",
                    'status' => 'delivered',
                    'occurred_at' => now()->subHours($idx + 5),
                ]);
                CommunicationMessage::query()->create([
                    'conversation_id' => $conv->id,
                    'channel' => 'sms',
                    'direction' => 'inbound',
                    'body' => 'Thank you, we will send the updated DTI certificate today.',
                    'status' => 'delivered',
                    'occurred_at' => now()->subHours($idx + 3),
                ]);
                CommunicationMessage::query()->create([
                    'conversation_id' => $conv->id,
                    'sender_user_id' => $cro?->id,
                    'channel' => 'call',
                    'direction' => 'outbound',
                    'body' => 'Outbound follow-up call completed with authorized representative.',
                    'status' => 'completed',
                    'call_duration_seconds' => 142,
                    'occurred_at' => now()->subHours($idx + 2),
                ]);
                CommunicationMessage::query()->create([
                    'conversation_id' => $conv->id,
                    'sender_user_id' => $cro?->id,
                    'channel' => 'note',
                    'direction' => 'internal',
                    'body' => 'Internal Note: Borrower confirmed original documents are ready for pickup.',
                    'status' => 'sent',
                    'occurred_at' => now()->subHours($idx + 1),
                ]);
            }
        }

        $templates = [
            ['code' => 'TPL-INIT-01', 'name' => 'Initial Contact Greeting', 'channel' => 'sms', 'category' => 'Initial Contact', 'body' => 'Hello {{contact_name}}, thank you for inquiring with FINEX.PH. Our CRO will reach out shortly.'],
            ['code' => 'TPL-REQ-01', 'name' => 'Missing Requirements Reminder', 'channel' => 'email', 'category' => 'Loan Requirements', 'subject' => 'FINEX.PH — Pending Loan Requirements', 'body' => 'Dear {{contact_name}}, kindly submit your remaining endorsement documents at your earliest convenience.'],
            ['code' => 'TPL-PAY-01', 'name' => 'Upcoming Payment Reminder', 'channel' => 'sms', 'category' => 'Payment Reminder', 'body' => 'Reminder from FINEX.PH: Your upcoming loan installment is due on {{due_date}}.'],
        ];
        foreach ($templates as $t) {
            CommunicationTemplate::query()->firstOrCreate(['code' => $t['code']], [...$t, 'status' => 'draft', 'created_by' => $dev?->id]);
        }

        // 6. General Folder & Sample Documents for File Explorer
        if ($dev) {
            $folder = DocumentFolder::query()->firstOrCreate(
                ['name' => 'Company Policies & Templates'],
                ['scope' => 'general', 'created_by' => $dev->id],
            );

            foreach ($demoApps as $idx => $app) {
                if ($idx > 2) {
                    break;
                }
                $ref = 'DOC-DEMO-00'.($idx + 1);
                $doc = Document::query()->firstOrCreate(
                    ['reference_no' => $ref],
                    [
                        'document_type_id' => $docType->id,
                        'subject_type' => LoanApplication::class,
                        'subject_id' => $app->id,
                        'title' => "Supporting Pack — {$app->application_no}",
                        'status' => $idx === 0 ? 'verified' : 'submitted',
                        'current_version_no' => 1,
                        'uploaded_by' => $cad?->id ?? $dev->id,
                    ],
                );
                DocumentVersion::query()->firstOrCreate(
                    ['document_id' => $doc->id, 'version_no' => 1],
                    [
                        'original_filename' => strtolower($app->application_no).'-pack.pdf',
                        'safe_filename' => strtolower($app->application_no).'-pack.pdf',
                        'storage_disk' => 'local',
                        'storage_path' => 'private/demo/'.strtolower($app->application_no).'-pack.pdf',
                        'mime_type' => 'application/pdf',
                        'size_bytes' => 245760,
                        'sha256_hash' => hash('sha256', $ref),
                        'scan_status' => 'scanner_unavailable',
                        'uploaded_by' => $cad?->id ?? $dev->id,
                    ],
                );
            }

            $genDoc = Document::query()->firstOrCreate(
                ['reference_no' => 'DOC-DEMO-GEN1'],
                [
                    'document_type_id' => $docType->id,
                    'subject_type' => LoanApplication::class,
                    'subject_id' => $demoApps[0]->id ?? 1,
                    'virtual_folder_id' => $folder->id,
                    'title' => 'FINEX Standard Lending Checklist Guide',
                    'status' => 'verified',
                    'current_version_no' => 1,
                    'uploaded_by' => $dev->id,
                ],
            );
            DocumentVersion::query()->firstOrCreate(
                ['document_id' => $genDoc->id, 'version_no' => 1],
                [
                    'original_filename' => 'finex-checklist-guide.pdf',
                    'safe_filename' => 'finex-checklist-guide.pdf',
                    'storage_disk' => 'local',
                    'storage_path' => 'private/demo/finex-checklist-guide.pdf',
                    'mime_type' => 'application/pdf',
                    'size_bytes' => 102400,
                    'sha256_hash' => hash('sha256', 'DOC-DEMO-GEN1'),
                    'scan_status' => 'scanner_unavailable',
                    'uploaded_by' => $dev->id,
                ],
            );
        }

        // 7. Synthetic Accounting Journal Entry
        $journal = DB::table('accounting_journals')->first();
        $period = DB::table('accounting_periods')->first();
        $cashAcc = ChartOfAccount::query()->first();
        $loanAcc = ChartOfAccount::query()->skip(1)->first();

        if ($journal && $period && $cashAcc && $loanAcc && $dev) {
            DB::transaction(function () use ($journal, $period, $cashAcc, $loanAcc, $dev) {
                $entry = JournalEntry::query()->firstOrCreate(
                    ['entry_number' => 'JE-DEMO-0001'],
                    [
                        'accounting_journal_id' => $journal->id,
                        'accounting_period_id' => $period->id,
                        'journal_type' => 'disbursement',
                        'entry_date' => now()->toDateString(),
                        'posting_date' => now()->toDateString(),
                        'reference_number' => 'DISB-DEMO-001',
                        'source_module' => 'lending',
                        'description' => 'Synthetic Loan Principal Disbursement (LN-DEMO-001)',
                        'status' => 'posted',
                        'config_status' => 'approved',
                        'total_debit' => 2100000,
                        'total_credit' => 2100000,
                        'created_by' => $dev->id,
                        'posted_by' => $dev->id,
                        'posted_at' => now(),
                        'idempotency_key' => 'je-demo-0001',
                    ],
                );

                if ($entry->lines()->count() === 0) {
                    JournalEntryLine::query()->create([
                        'journal_entry_id' => $entry->id,
                        'chart_of_account_id' => $loanAcc->id,
                        'debit_amount' => 2100000,
                        'credit_amount' => 0,
                        'memo' => 'Loan Principal Receivable',
                    ]);
                    JournalEntryLine::query()->create([
                        'journal_entry_id' => $entry->id,
                        'chart_of_account_id' => $cashAcc->id,
                        'debit_amount' => 0,
                        'credit_amount' => 2100000,
                        'memo' => 'Cash in Bank Release',
                    ]);
                }
            });
        }

        // 8. Synthetic Mobile Gateway Device
        MobileDevice::query()->firstOrCreate(
            ['device_uid' => 'CHM-DEMO-01'],
            [
                'name' => 'Contact Hub Mobile 01 (Demo)',
                'company_number' => '+639171234567',
                'capabilities' => ['sms', 'calls'],
                'assigned_department_id' => $salesDept?->id,
                'is_active' => true,
                'app_version' => '1.0.0',
                'android_version' => '14',
                'battery_level' => 92,
                'network_type' => '5G',
                'last_heartbeat_at' => now()->subMinutes(2),
                'registered_by' => $dev?->id,
            ],
        );
    }
}
