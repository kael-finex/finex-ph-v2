<?php

namespace Database\Seeders;

use App\Models\RequirementCatalogItem;
use Illuminate\Database\Seeder;

class ChecklistCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // Source counts: Endorsement Pack (E01-E26 = 26), Completion Pack (C01-C14 = 14), CRO/CI (V01-V08 = 8) = 48 total
        for ($i = 1; $i <= 26; $i++) {
            $code = sprintf('E%02d', $i);
            RequirementCatalogItem::query()->firstOrCreate(
                ['item_code' => $code],
                [
                    'pack_group' => 'endorsement',
                    'title' => match ($i) {
                        1 => 'FLSC Loan Application & KYC Form (4 Pages)',
                        2 => 'First Call / Interview Report (CRO)',
                        3 => 'Borrowing Data Sheet (CRO)',
                        4 => 'Primary & Secondary Signatory Valid IDs (2 per Signatory)',
                        default => "Endorsement Pack Item {$code} (Pending CAD Checklist Mapping)",
                    },
                    'default_requirement_level' => $i <= 4 ? 'required' : 'if_applicable',
                    'cad_review_status' => 'pending_cad_review',
                    'is_active' => true,
                ],
            );
        }

        for ($i = 1; $i <= 14; $i++) {
            $code = sprintf('C%02d', $i);
            RequirementCatalogItem::query()->firstOrCreate(
                ['item_code' => $code],
                [
                    'pack_group' => 'completion',
                    'title' => $i === 1
                        ? 'CRO Call Report — Secondary Interview & Visitation'
                        : "Completion Pack Item {$code} (Pending CAD Checklist Mapping)",
                    'default_requirement_level' => 'if_applicable',
                    'cad_review_status' => 'pending_cad_review',
                    'is_active' => true,
                ],
            );
        }

        for ($i = 1; $i <= 8; $i++) {
            $code = sprintf('V%02d', $i);
            RequirementCatalogItem::query()->firstOrCreate(
                ['item_code' => $code],
                [
                    'pack_group' => 'cro_ci',
                    'title' => "CRO / CI Verification Item {$code} (Pending CAD Acceptance Rule)",
                    'default_requirement_level' => 'conditional',
                    'cad_review_status' => 'pending_cad_review',
                    'is_active' => true,
                ],
            );
        }
    }
}
