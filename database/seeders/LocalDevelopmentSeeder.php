<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Safe, repeatable baseline for a local FINEX development checkout.
 *
 * This creates the organization, roles, permissions, workflows and catalogs
 * required by the local-only Quick Login selector. It does not create real
 * employee credentials or run the synthetic demo data generator.
 */
class LocalDevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            DepartmentSeeder::class,
            Phase4PermissionSeeder::class,
            Phase5PermissionSeeder::class,
            RolePermissionSeeder::class,
            EnterpriseOrgAndRbacSeeder::class,
            OfficialRolesSeeder::class,
            PipelineStageSeeder::class,
            ChecklistCatalogSeeder::class,
            IndustryChecklist75Seeder::class,
            WorkflowTemplateSeeder::class,
            CreditAssessmentWorkflowSeeder::class,
            AccountingEnterpriseSeeder::class,
        ]);
    }
}
