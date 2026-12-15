<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WorkflowTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $docTypes = [
            ['code' => 'DOC-0001', 'name' => 'First Call / Interview Report', 'category' => 'Client Relations', 'pack_type' => 'endorsement'],
            ['code' => 'DOC-0002', 'name' => 'Borrowing Data Sheet', 'category' => 'Client Relations', 'pack_type' => 'endorsement'],
            ['code' => 'DOC-0003', 'name' => 'Endorsement Pack', 'category' => 'Client Relations', 'pack_type' => 'endorsement'],
            ['code' => 'DOC-0006', 'name' => 'File Checklist', 'category' => 'Credit Assessment', 'pack_type' => 'endorsement'],
            ['code' => 'DOC-0013', 'name' => 'AML / PEP / Sanctions Screening Report', 'category' => 'Compliance', 'pack_type' => 'compliance'],
            ['code' => 'DOC-0028', 'name' => 'Compliance File Review Certification', 'category' => 'Compliance', 'pack_type' => 'compliance'],
            ['code' => 'DOC-0039', 'name' => 'Client Approval Email (APPROVED)', 'category' => 'Documentation', 'pack_type' => 'documentation'],
            ['code' => 'DOC-DEMO-01', 'name' => 'Demonstration Verification Packet', 'category' => 'Demonstration', 'pack_type' => 'demo'],
        ];

        foreach ($docTypes as $dt) {
            DB::table('document_types')->updateOrInsert(
                ['code' => $dt['code']],
                [
                    'name' => $dt['name'],
                    'category' => $dt['category'],
                    'pack_type' => $dt['pack_type'],
                    'allowed_mimes' => 'application/pdf,image/jpeg,image/png,text/plain',
                    'max_size_kb' => 10240,
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );
        }

        $templates = [
            ['code' => 'BP-001', 'name' => 'Credit Assessment Department — File Process', 'domain' => 'Credit Assessment', 'status' => 'draft', 'is_template' => true, 'steps' => 34, 'phases' => [
                ['code' => 'PHASE-A', 'name' => 'Phase A — Intake', 'tat' => 3, 'count' => 5],
                ['code' => 'PHASE-B', 'name' => 'Phase B — Verification and Data Pull', 'tat' => 48, 'count' => 6],
                ['code' => 'PHASE-C', 'name' => 'Phase C — Financial Analysis and Compliance', 'tat' => 48, 'count' => 4],
                ['code' => 'PHASE-D', 'name' => 'Phase D — Decision and Insurance', 'tat' => 24, 'count' => 4],
                ['code' => 'PHASE-E', 'name' => 'Phase E — Documentation and Signing', 'tat' => 48, 'count' => 5],
                ['code' => 'PHASE-F', 'name' => 'Phase F — Book and Release', 'tat' => 48, 'count' => 5],
                ['code' => 'PHASE-G', 'name' => 'Phase G — Closeout', 'tat' => 72, 'count' => 5],
            ]],
            ['code' => 'BP-002', 'name' => 'Collection Process — Pre-Due', 'domain' => 'Collections Management', 'status' => 'draft', 'is_template' => true, 'steps' => 9, 'phases' => [
                ['code' => 'PRE-DUE', 'name' => 'Pre-Due Collection Cycle', 'tat' => null, 'count' => 9],
            ]],
            ['code' => 'BP-003', 'name' => 'Extension Request Sub-Process', 'domain' => 'Extension Management', 'status' => 'draft', 'is_template' => true, 'steps' => 9, 'phases' => [
                ['code' => 'EXTENSION', 'name' => 'Extension Request Processing', 'tat' => 24, 'count' => 9],
            ]],
            ['code' => 'BP-004', 'name' => 'Collection Process — Post-Due', 'domain' => 'Collections Management', 'status' => 'draft', 'is_template' => true, 'steps' => 10, 'phases' => [
                ['code' => 'TRACK-A', 'name' => 'Track A — Client Responds (Settle & Re-date)', 'tat' => null, 'count' => 4],
                ['code' => 'TRACK-B', 'name' => 'Track B — No Contact, Field & Formal Demand', 'tat' => 48, 'count' => 6],
            ]],
            ['code' => 'WF-DEMO', 'name' => 'Phase 4 Demonstration Workflow (Synthetic)', 'domain' => 'Workflow Management', 'status' => 'published', 'is_template' => false, 'steps' => 4, 'phases' => [
                ['code' => 'DEMO-P1', 'name' => 'Intake & Preparation', 'tat' => 24, 'count' => 2],
                ['code' => 'DEMO-P2', 'name' => 'Review & Completion', 'tat' => 24, 'count' => 2],
            ]],
        ];

        foreach ($templates as $tpl) {
            $defId = DB::table('workflow_definitions')->where('code', $tpl['code'])->value('id');
            if (! $defId) {
                $defId = DB::table('workflow_definitions')->insertGetId([
                    'code' => $tpl['code'],
                    'name' => $tpl['name'],
                    'description' => "Seeded from Phase 1 specification ({$tpl['steps']} steps).",
                    'domain' => $tpl['domain'],
                    'status' => $tpl['status'],
                    'is_template' => $tpl['is_template'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $verId = DB::table('workflow_versions')
                ->where('workflow_definition_id', $defId)
                ->where('version_no', 1)
                ->value('id');

            if ($verId) {
                continue;
            }

            $verId = DB::table('workflow_versions')->insertGetId([
                'workflow_definition_id' => $defId,
                'version_no' => 1,
                'status' => $tpl['status'],
                'is_locked' => $tpl['status'] === 'published',
                'published_at' => $tpl['status'] === 'published' ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $stepSeq = 1;
            $prevStepId = null;

            foreach ($tpl['phases'] as $pIdx => $p) {
                $phaseId = DB::table('workflow_phases')->insertGetId([
                    'workflow_version_id' => $verId,
                    'code' => $p['code'],
                    'name' => $p['name'],
                    'sequence' => $pIdx + 1,
                    'color' => $pIdx % 2 === 0 ? 'blue' : 'indigo',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $stageId = DB::table('workflow_stages')->insertGetId([
                    'workflow_version_id' => $verId,
                    'workflow_phase_id' => $phaseId,
                    'code' => $p['code'].'-STG',
                    'name' => $p['name'],
                    'sequence' => $pIdx + 1,
                    'color' => $pIdx === count($tpl['phases']) - 1 ? 'emerald' : 'blue',
                    'is_terminal' => $pIdx === count($tpl['phases']) - 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($p['tat'] !== null) {
                    DB::table('workflow_sla_policies')->insert([
                        'workflow_version_id' => $verId,
                        'workflow_phase_id' => $phaseId,
                        'name' => "{$p['name']} SLA",
                        'clock_basis' => 'unresolved_pending_confirmation',
                        'warning_hours' => max(1, (int) floor($p['tat'] * 0.75)),
                        'deadline_hours' => $p['tat'],
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                for ($i = 1; $i <= $p['count']; $i++) {
                    $stepCode = sprintf('%s-S%02d', $tpl['code'], $stepSeq);
                    $isDemoApproval = $tpl['code'] === 'WF-DEMO' && $stepSeq === 3;

                    $stepId = DB::table('workflow_steps')->insertGetId([
                        'workflow_version_id' => $verId,
                        'workflow_phase_id' => $phaseId,
                        'workflow_stage_id' => $stageId,
                        'step_code' => $stepCode,
                        'title' => $tpl['code'] === 'WF-DEMO'
                            ? match ($stepSeq) {
                                1 => 'Demo Draft Intake',
                                2 => 'Demo Document Verification',
                                3 => 'Demo Independent Approval Gate',
                                default => 'Demo Completed',
                            }
                            : "{$p['code']} Step {$stepSeq}",
                        'sequence' => $stepSeq,
                        'is_mandatory_gate' => $isDemoApproval,
                        'requires_approval' => $isDemoApproval,
                        'required_approval_count' => 1,
                        'tat_hours' => $p['tat'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    if ($tpl['code'] === 'WF-DEMO' && $stepSeq === 1) {
                        $demoDocTypeId = DB::table('document_types')->where('code', 'DOC-DEMO-01')->value('id');
                        if ($demoDocTypeId) {
                            DB::table('workflow_document_requirements')->insert([
                                'workflow_version_id' => $verId,
                                'workflow_step_id' => $stepId,
                                'document_type_id' => $demoDocTypeId,
                                'is_mandatory' => true,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }

                    if ($prevStepId !== null) {
                        DB::table('workflow_transitions')->insert([
                            'workflow_version_id' => $verId,
                            'from_step_id' => $prevStepId,
                            'to_step_id' => $stepId,
                            'code' => "TR-{$stepSeq}",
                            'name' => "Advance to {$stepCode}",
                            'transition_type' => 'forward',
                            'required_permission' => 'workflow-instances.transition',
                            'requires_approval' => $tpl['code'] === 'WF-DEMO' && $stepSeq === 4,
                            'requires_all_mandatory_docs' => $tpl['code'] === 'WF-DEMO' && $stepSeq === 2,
                            'requires_all_tasks' => $tpl['code'] === 'WF-DEMO' && $stepSeq === 3,
                            'requires_reason' => false,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $prevStepId = $stepId;
                    $stepSeq++;
                }
            }
        }
    }
}
