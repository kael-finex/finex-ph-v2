<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\DocumentType;
use App\Models\Industry;
use App\Models\IndustryDocumentRequirement;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowStep;
use App\Models\WorkflowTransition;
use App\Models\WorkflowVersion;
use Illuminate\Database\Seeder;

class CreditAssessmentWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedIndustries();
        $this->publishAndEnrichCreditAssessmentWorkflow();
    }

    private function seedIndustries(): void
    {
        $industries = [
            ['IND-TRANS', 'Transport and Logistics'],
            ['IND-TRADE', 'Trading and Distribution'],
            ['IND-TOUR', 'Tourism and Hospitality'],
            ['IND-PRINT', 'Printing and Office Supplies'],
            ['IND-MED', 'Medical Supplies'],
            ['IND-MANP', 'Manpower'],
            ['IND-ICT', 'Information and Communications Technology'],
            ['IND-CONST', 'Construction'],
            ['IND-AUTO', 'Automotive Supplies'],
            ['IND-NPO', 'Nonprofit Organizations'],
            ['IND-TELCO', 'Telecommunications'],
            ['IND-TRAVEL', 'Travel'],
            ['IND-MEDIA', 'Media and Entertainment'],
            ['IND-RETAIL', 'Retail and Wholesale'],
            ['IND-FNB', 'Food and Beverage'],
            ['IND-FIN', 'Finance'],
            ['IND-MKT', 'Marketing'],
            ['IND-HLTH', 'Healthcare'],
            ['IND-MFG', 'Manufacturing'],
            ['IND-REAL', 'Real Estate'],
            ['IND-SAAS', 'Software and SaaS'],
            ['IND-ECOM', 'E-Commerce'],
            ['IND-OTHER', 'Other Approved Industries'],
        ];

        $defaultDocType = DocumentType::query()->first();

        foreach ($industries as [$code, $name]) {
            $industry = Industry::query()->updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_active' => true],
            );

            if ($defaultDocType) {
                IndustryDocumentRequirement::query()->firstOrCreate(
                    [
                        'industry_id' => $industry->id,
                        'document_type_id' => $defaultDocType->id,
                        'checklist_version' => 1,
                    ],
                    [
                        'is_mandatory' => false,
                        'applicability_condition' => 'Baseline endorsement requirement (configurable by Admin)',
                        'is_active' => true,
                    ],
                );
            }
        }
    }

    private function publishAndEnrichCreditAssessmentWorkflow(): void
    {
        // Ensure baseline template exists if running on a fresh test DB
        if (! WorkflowDefinition::query()->where('code', 'BP-001')->exists()) {
            $this->call(WorkflowTemplateSeeder::class);
        }

        $cadDept = Department::query()->where('code', 'DEPT-CAD')->first();
        $definition = WorkflowDefinition::query()->where('code', 'BP-001')->firstOrFail();

        $definition->update([
            'description' => 'End-to-end 34-step Credit Assessment & Loan Origination workflow across Phases A through G.',
            'domain' => 'Credit Assessment',
            'owning_department_id' => $cadDept?->id,
            'status' => 'published',
        ]);

        $version = WorkflowVersion::query()
            ->where('workflow_definition_id', $definition->id)
            ->where('version_no', 1)
            ->firstOrFail();

        $version->update([
            'status' => 'published',
            'is_locked' => true,
            'published_at' => $version->published_at ?? now(),
        ]);

        $stepMetadata = [
            1 => ['CRO Hands Over the File', 'Client Relations Officer', false],
            2 => ['CAD Receives the File', 'Internal CAD Officer', false],
            3 => ['Process the File Checklist', 'Internal CAD Officer', true],
            4 => ['Stack Physical File in CRAM', 'Internal CAD Officer', false],
            5 => ['Insurance Application Check', 'Office Admin', false],
            6 => ['CRIF Credit Pull', 'Internal CAD Officer', false],
            7 => ['eKYC and CRIF Summary Report', 'Internal CAD Officer', false],
            8 => ['Internal CI Report', 'Internal CAD Officer', false],
            9 => ['AML / PEP / Sanctions Screening', 'Compliance Officer', true],
            10 => ['Bank Verification', 'Internal CAD Officer', false],
            11 => ['External CI Visits', 'External CAD Officer', false],
            12 => ['Bank Statement Analysis', 'CAD Manager', false],
            13 => ['Borrowing Analysis', 'CAD Manager', false],
            14 => ['Financial and Ratio Analysis', 'CAD Manager', false],
            15 => ['Compliance File Review', 'Compliance Officer', true],
            16 => ['Credit Committee Review', 'Credit Committee Approver', true],
            17 => ['Confirm Insurance Quote', 'Office Admin', false],
            18 => ['Final Requirements', 'CAD Manager', false],
            19 => ['Internal Loan Approval Notification', 'CAD Manager', false],
            20 => ['LCPS and TILA', 'Client Relations Officer', false],
            21 => ['NOA and Disbursement Request Form', 'Loan Documentation Officer', false],
            22 => ['Approval Email to Client', 'Client Relations Officer', true],
            23 => ['Loan Documents', 'Loan Documentation Officer', false],
            24 => ['Client Signing and PDC Collection', 'Client Relations Officer', false],
            25 => ['Confirm Insurance Policy', 'Office Admin', false],
            26 => ['Funding Closing Form', 'Loan Documentation Officer', false],
            27 => ['Disbursement of Funds (Phase 6 Handoff)', 'Finance Approver', true],
            28 => ['Log File in LMS', 'Loan Documentation Officer', false],
            29 => ['Encode PDCs (Accounting Handoff)', 'Loan Documentation Officer', false],
            30 => ['Notarize Loan Documents', 'Loan Documentation Officer', false],
            31 => ['Upload Notarized Documents to LMS', 'Loan Documentation Officer', false],
            32 => ['Physical File to Storage', 'Loan Documentation Officer', false],
            33 => ['Compliance Reporting (AMLA & CIC)', 'Compliance Officer', false],
            34 => ['DST Reporting (CAD Closeout)', 'Loan Documentation Officer', false],
        ];

        $steps = WorkflowStep::query()
            ->where('workflow_version_id', $version->id)
            ->orderBy('sequence')
            ->get()
            ->keyBy('sequence');

        foreach ($stepMetadata as $seq => [$title, $role, $requiresApproval]) {
            if (isset($steps[$seq])) {
                $steps[$seq]->update([
                    'title' => $title,
                    'responsible_role' => $role,
                    'requires_approval' => $requiresApproval,
                ]);
            }
        }

        // Ensure return-to-CRO transitions at key gates (Step 3 File Checklist, Step 16 Credit Committee)
        if (isset($steps[1], $steps[3], $steps[16])) {
            foreach ([$steps[3], $steps[16]] as $gateStep) {
                WorkflowTransition::query()->firstOrCreate(
                    [
                        'workflow_version_id' => $version->id,
                        'from_step_id' => $gateStep->id,
                        'to_step_id' => $steps[1]->id,
                    ],
                    [
                        'code' => "TR-{$gateStep->step_code}-RETURN",
                        'name' => 'Return to CRO for Correction',
                        'transition_type' => 'return',
                        'required_permission' => 'loan-applications.return',
                        'requires_reason' => true,
                    ],
                );
            }
        }
    }
}
