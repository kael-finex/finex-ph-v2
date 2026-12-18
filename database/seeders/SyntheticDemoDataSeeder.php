<?php

namespace Database\Seeders;

use App\Domain\Lending\IndustryChecklistService;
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

        // 3. Synthetic Opportunities across the revised Opportunity workflow + Disbursed
        $oppSpecs = [
            ['no' => 'APP-DEMO-001', 'stage' => 'review', 'amount' => 2500000, 'client' => $createdClients[0]],
            ['no' => 'APP-DEMO-009', 'stage' => 'verification', 'amount' => 2250000, 'client' => $createdClients[3]],
            ['no' => 'APP-DEMO-010', 'stage' => 'for_schedule', 'amount' => 1850000, 'client' => $createdClients[0]],
            ['no' => 'APP-DEMO-002', 'stage' => 'scheduled', 'amount' => 3200000, 'client' => $createdClients[1]],
            ['no' => 'APP-DEMO-003', 'stage' => 'analysis_compliance', 'amount' => 1750000, 'client' => $createdClients[2]],
            ['no' => 'APP-DEMO-004', 'stage' => 'for_approval', 'amount' => 4500000, 'client' => $createdClients[0]],
            ['no' => 'APP-DEMO-011', 'stage' => 'final_requirements', 'amount' => 4100000, 'client' => $createdClients[2]],
            ['no' => 'APP-DEMO-005', 'stage' => 'processing_contract', 'amount' => 2800000, 'client' => $createdClients[1]],
            ['no' => 'APP-DEMO-006', 'stage' => 'processing_insurance', 'amount' => 1950000, 'client' => $createdClients[2]],
            ['no' => 'APP-DEMO-007', 'stage' => 'disbursement', 'amount' => 3000000, 'client' => $createdClients[3]],
            ['no' => 'APP-DEMO-012', 'stage' => 'closeout', 'amount' => 1600000, 'client' => $createdClients[1]],
            ['no' => 'APP-DEMO-013', 'stage' => 'closed', 'amount' => 1250000, 'client' => $createdClients[2]],
            ['no' => 'APP-DEMO-014', 'stage' => 'lost', 'amount' => 900000, 'client' => $createdClients[3]],
            ['no' => 'APP-DEMO-008', 'stage' => 'disbursement', 'amount' => 2100000, 'client' => $createdClients[0], 'disbursed' => true],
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

            if (in_array($spec['stage'], ['for_schedule', 'scheduled'], true)) {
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
                        'status' => $spec['stage'] === 'scheduled' ? 'scheduled' : 'pending',
                        'notes' => 'Synthetic field investigation appointment.',
                    ],
                );
            }

            if (in_array($spec['stage'], ['analysis_compliance', 'for_approval', 'final_requirements', 'processing_contract', 'processing_insurance', 'disbursement', 'closeout', 'closed'], true)) {
                CreditApprovalMemo::query()->firstOrCreate(
                    ['loan_application_id' => $app->id],
                    [
                        'memo_date' => now()->toDateString(),
                        'recommended_amount' => $spec['amount'],
                        'proposed_exposure' => $spec['amount'],
                        'recommended_tenor_months' => 12,
                        'status' => in_array($spec['stage'], ['analysis_compliance', 'for_approval'], true) ? 'pending_decision' : 'approved',
                        'prepared_by' => $cad?->id ?? 1,
                        'approved_by' => $spec['stage'] === 'for_approval' ? null : $ceo?->id,
                    ],
                );
            }

            if (in_array($spec['stage'], ['processing_contract', 'processing_insurance', 'disbursement', 'closeout', 'closed'], true)) {
                LoanDocumentation::query()->firstOrCreate(
                    ['loan_application_id' => $app->id],
                    [
                        'lcps_reference' => 'LCPS-'.$app->application_no,
                        'tila_reference' => 'TILA-'.$app->application_no,
                        'client_approval_status' => $spec['stage'] === 'processing_contract' ? 'pending' : 'client_approved',
                        'signing_status' => $spec['stage'] === 'processing_contract' ? 'for_signing' : 'signed',
                        'notarization_status' => in_array($spec['stage'], ['closeout', 'closed'], true) ? 'notarized' : 'pending',
                    ],
                );
            }

            if (in_array($spec['stage'], ['processing_insurance', 'disbursement', 'closeout', 'closed'], true)) {
                InsuranceRecord::query()->firstOrCreate(
                    ['loan_application_id' => $app->id],
                    [
                        'provider_or_broker' => 'Pioneer Life Insurance',
                        'application_reference' => 'INS-'.$app->application_no,
                        'status' => in_array($spec['stage'], ['disbursement', 'closeout', 'closed'], true) ? 'issued' : 'applied',
                        'policy_number' => in_array($spec['stage'], ['disbursement', 'closeout', 'closed'], true) ? 'POL-2026-'.$app->id : null,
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

        // 7. Connected Accounting: Banks, Budgets (auto-deducted), Customers, Suppliers, Payments, Fixed Assets & Journal Entries
        $journal = DB::table('accounting_journals')->first();
        $period = DB::table('accounting_periods')->first();
        $fiscalYear = DB::table('fiscal_years')->first();
        $assetCategory = DB::table('asset_categories')->first();
        $cashAcc = ChartOfAccount::query()->first();
        $loanAcc = ChartOfAccount::query()->skip(1)->first() ?? $cashAcc;
        $incomeAcc = ChartOfAccount::query()->skip(2)->first() ?? $cashAcc;
        $expenseAcc = ChartOfAccount::query()->skip(3)->first() ?? $cashAcc;

        if ($journal && $period && $cashAcc && $loanAcc && $dev) {
            DB::transaction(function () use ($journal, $period, $fiscalYear, $assetCategory, $cashAcc, $loanAcc, $incomeAcc, $expenseAcc, $dev, $ceo, $cadDept, $createdClients) {
                // Bank Accounts reflecting ₱2,100,000 loan disbursement + ₱145,000 expense deduction + ₱68,250 fee inflow
                $bdoId = DB::table('bank_accounts')->where('account_code', 'BNK-BDO-01')->value('id');
                if (! $bdoId) {
                    $bdoId = DB::table('bank_accounts')->insertGetId([
                        'account_code' => 'BNK-BDO-01',
                        'bank_name' => 'BDO Unibank',
                        'account_name' => 'FINEX Lending Operating Account',
                        'account_number_encrypted' => encrypt('001234567890'),
                        'account_number_masked' => '****7890',
                        'currency' => 'PHP',
                        'gl_account_id' => $cashAcc->id,
                        'opening_balance' => 25000000.00,
                        'book_balance' => 22823250.00,
                        'available_balance' => 22823250.00,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                $bpiId = DB::table('bank_accounts')->where('account_code', 'BNK-BPI-01')->value('id');
                if (! $bpiId) {
                    $bpiId = DB::table('bank_accounts')->insertGetId([
                        'account_code' => 'BNK-BPI-01',
                        'bank_name' => 'Bank of the Philippine Islands',
                        'account_name' => 'FINEX Collections & Reserve Account',
                        'account_number_encrypted' => encrypt('009876543210'),
                        'account_number_masked' => '****3210',
                        'currency' => 'PHP',
                        'gl_account_id' => $cashAcc->id,
                        'opening_balance' => 10000000.00,
                        'book_balance' => 10250000.00,
                        'available_balance' => 10250000.00,
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Budget connected to Lending Disbursement (₱30M allocated, ₱3M committed for APP-DEMO-007, ₱2.1M actual deducted for LN-DEMO-001)
                if ($fiscalYear) {
                    $budgetId = DB::table('budgets')->where('budget_code', 'BUD-2026-LEND')->value('id');
                    if (! $budgetId) {
                        $budgetId = DB::table('budgets')->insertGetId([
                            'budget_code' => 'BUD-2026-LEND',
                            'name' => '2026 Lending Capital & Operations Budget',
                            'fiscal_year_id' => $fiscalYear->id,
                            'department_id' => $cadDept?->id,
                            'period_scope' => 'annual',
                            'status' => 'approved',
                            'total_allocated' => 30000000.00,
                            'created_by' => $dev->id,
                            'approved_by' => $ceo?->id ?? $dev->id,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        DB::table('budget_lines')->insert([
                            'budget_id' => $budgetId,
                            'chart_of_account_id' => $loanAcc->id,
                            'accounting_period_id' => $period->id,
                            'allocated_amount' => 30000000.00,
                            'committed_amount' => 3000000.00,
                            'actual_amount' => 2100000.00,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Accounting Customers linked to Borrower Contacts
                foreach ($createdClients as $idx => $c) {
                    $custCode = 'CUST-DEMO-00'.($idx + 1);
                    if (! DB::table('accounting_customers')->where('customer_code', $custCode)->exists()) {
                        DB::table('accounting_customers')->insert([
                            'customer_code' => $custCode,
                            'client_id' => $c->id,
                            'name' => $c->display_name,
                            'email' => $c->email,
                            'phone' => $c->phone,
                            'payment_terms_days' => 30,
                            'receivable_account_id' => $loanAcc->id,
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Accounting Suppliers
                foreach ([
                    ['code' => 'SUP-DEMO-001', 'name' => 'Pioneer Life Insurance Corp.', 'email' => 'billing@pioneer.demo.local'],
                    ['code' => 'SUP-DEMO-002', 'name' => 'Makati Office & IT Solutions', 'email' => 'ar@makatiit.demo.local'],
                ] as $sup) {
                    if (! DB::table('accounting_suppliers')->where('supplier_code', $sup['code'])->exists()) {
                        DB::table('accounting_suppliers')->insert([
                            'supplier_code' => $sup['code'],
                            'name' => $sup['name'],
                            'tax_classification' => 'vat',
                            'email' => $sup['email'],
                            'payment_terms_days' => 30,
                            'payable_account_id' => $cashAcc->id,
                            'is_active' => true,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Posted Journal Entries (Disbursement, Fee Income, Interest Accrual, Operating Expense)
                $jeSpecs = [
                    ['no' => 'JE-DEMO-0001', 'type' => 'disbursement', 'ref' => 'DISB-DEMO-001', 'desc' => 'Loan Principal Disbursement (LN-DEMO-001 — Metro Luzon Logistics)', 'amt' => 2100000.00, 'dr' => $loanAcc->id, 'cr' => $cashAcc->id],
                    ['no' => 'JE-DEMO-0002', 'type' => 'lending_fee', 'ref' => 'FEE-DEMO-001', 'desc' => 'Processing & Service Fee Recognition (LN-DEMO-001)', 'amt' => 68250.00, 'dr' => $cashAcc->id, 'cr' => $incomeAcc->id],
                    ['no' => 'JE-DEMO-0003', 'type' => 'interest_accrual', 'ref' => 'INT-DEMO-001', 'desc' => 'Monthly Loan Interest Accrual (LN-DEMO-001)', 'amt' => 26250.00, 'dr' => $loanAcc->id, 'cr' => $incomeAcc->id],
                    ['no' => 'JE-DEMO-0004', 'type' => 'operating_expense', 'ref' => 'EXP-DEMO-001', 'desc' => 'Branch Operations & Credit Investigation Expense', 'amt' => 145000.00, 'dr' => $expenseAcc->id, 'cr' => $cashAcc->id],
                ];

                $disbJeId = null;
                foreach ($jeSpecs as $spec) {
                    $entry = JournalEntry::query()->firstOrCreate(
                        ['entry_number' => $spec['no']],
                        [
                            'accounting_journal_id' => $journal->id,
                            'accounting_period_id' => $period->id,
                            'journal_type' => $spec['type'],
                            'entry_date' => now()->toDateString(),
                            'posting_date' => now()->toDateString(),
                            'reference_number' => $spec['ref'],
                            'source_module' => 'lending',
                            'description' => $spec['desc'],
                            'status' => 'posted',
                            'config_status' => 'approved',
                            'total_debit' => $spec['amt'],
                            'total_credit' => $spec['amt'],
                            'created_by' => $dev->id,
                            'posted_by' => $dev->id,
                            'posted_at' => now(),
                            'idempotency_key' => strtolower($spec['no']),
                        ],
                    );
                    if ($spec['no'] === 'JE-DEMO-0001') {
                        $disbJeId = $entry->id;
                    }

                    if ($entry->lines()->count() === 0) {
                        JournalEntryLine::query()->create([
                            'journal_entry_id' => $entry->id,
                            'chart_of_account_id' => $spec['dr'],
                            'debit_amount' => $spec['amt'],
                            'credit_amount' => 0,
                            'memo' => $spec['desc'].' (DR)',
                        ]);
                        JournalEntryLine::query()->create([
                            'journal_entry_id' => $entry->id,
                            'chart_of_account_id' => $spec['cr'],
                            'debit_amount' => 0,
                            'credit_amount' => $spec['amt'],
                            'memo' => $spec['desc'].' (CR)',
                        ]);
                    }
                }

                // Treasury / Bank Payments linked to Loan & Bank Accounts
                $payments = [
                    ['no' => 'PAY-DISB-0001', 'dir' => 'outbound', 'cat' => 'loan_disbursement', 'name' => 'Metro Luzon Logistics Inc.', 'bank' => $bdoId, 'amt' => 2100000.00, 'ref' => 'CHK-2026-0001', 'je' => $disbJeId, 'notes' => 'Auto-deducted from BDO Lending Operating Account & 2026 Budget'],
                    ['no' => 'PAY-FEE-0001', 'dir' => 'inbound', 'cat' => 'lending_fee', 'name' => 'Metro Luzon Logistics Inc.', 'bank' => $bdoId, 'amt' => 68250.00, 'ref' => 'OR-2026-0001', 'je' => null, 'notes' => 'Processing fee collected at loan release'],
                    ['no' => 'PAY-COL-0001', 'dir' => 'inbound', 'cat' => 'loan_repayment', 'name' => 'Metro Luzon Logistics Inc.', 'bank' => $bpiId, 'amt' => 250000.00, 'ref' => 'OR-2026-0002', 'je' => null, 'notes' => 'First installment collection deposited to BPI Reserve Account'],
                ];
                foreach ($payments as $p) {
                    if (! DB::table('accounting_payments')->where('payment_number', $p['no'])->exists()) {
                        DB::table('accounting_payments')->insert([
                            'payment_number' => $p['no'],
                            'direction' => $p['dir'],
                            'payment_category' => $p['cat'],
                            'counterparty_name' => $p['name'],
                            'payment_date' => now()->toDateString(),
                            'payment_method' => 'bank_transfer',
                            'bank_account_id' => $p['bank'],
                            'amount' => $p['amt'],
                            'reference_no' => $p['ref'],
                            'status' => 'released',
                            'is_internal_transfer' => false,
                            'idempotency_key' => strtolower($p['no']),
                            'journal_entry_id' => $p['je'],
                            'created_by' => $dev->id,
                            'approved_by' => $ceo?->id ?? $dev->id,
                            'approved_at' => now(),
                            'released_by' => $dev->id,
                            'released_at' => now(),
                            'notes' => $p['notes'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Fixed Asset
                if ($assetCategory && ! DB::table('fixed_assets')->where('asset_code', 'AST-DEMO-001')->exists()) {
                    DB::table('fixed_assets')->insert([
                        'asset_code' => 'AST-DEMO-001',
                        'name' => 'FINEX Core Server & Security Appliance',
                        'asset_category_id' => $assetCategory->id,
                        'department_id' => $cadDept?->id,
                        'custodian_user_id' => $dev->id,
                        'location' => 'Head Office Server Room',
                        'acquisition_date' => now()->subMonths(3)->toDateString(),
                        'acquisition_cost' => 450000.00,
                        'residual_value' => 50000.00,
                        'useful_life_months' => 36,
                        'depreciation_method' => 'straight_line',
                        'accumulated_depreciation' => 37500.00,
                        'net_book_value' => 412500.00,
                        'status' => 'active',
                        'created_at' => now(),
                        'updated_at' => now(),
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
