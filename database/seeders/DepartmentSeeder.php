<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Position;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['code' => 'DEPT-EXEC', 'name' => 'Executive Management', 'description' => 'Executive leadership and Credit Committee governance'],
            ['code' => 'DEPT-CR', 'name' => 'Client Relations', 'description' => 'Loan origination, CRO endorsement, and client coordination'],
            ['code' => 'DEPT-CAD', 'name' => 'Credit Assessment', 'description' => 'Internal/external CI, credit pulls, and financial analysis'],
            ['code' => 'DEPT-COMP', 'name' => 'Compliance and Risk', 'description' => 'AML/PEP/Sanctions screening, compliance review, and data privacy'],
            ['code' => 'DEPT-FIN', 'name' => 'Finance and Accounting', 'description' => 'Disbursements, AR projections, PDC encoding, and DST/AP'],
            ['code' => 'DEPT-LDOC', 'name' => 'Loan Documentation and Servicing', 'description' => 'Loan documentation, LMS booking, notarization, and file custody'],
            ['code' => 'DEPT-COL', 'name' => 'Collections', 'description' => 'Pre-due reminders, extension screening, and post-due collections'],
            ['code' => 'DEPT-LEG', 'name' => 'Legal', 'description' => 'Legal notifications, formal demand review, and legal endorsements'],
            ['code' => 'DEPT-ADM', 'name' => 'Administration', 'description' => 'Insurance coordination and office administration'],
            ['code' => 'DEPT-IT', 'name' => 'Information Technology', 'description' => 'System administration, security monitoring, and infrastructure'],
        ];

        foreach ($departments as $dept) {
            $department = Department::query()->updateOrCreate(
                ['code' => $dept['code']],
                [
                    'name' => $dept['name'],
                    'description' => $dept['description'],
                    'is_active' => true,
                ]
            );

            $defaultPositions = match ($dept['code']) {
                'DEPT-IT' => [
                    ['code' => 'POS-SYSADMIN', 'title' => 'System Administrator'],
                    ['code' => 'POS-SECADMIN', 'title' => 'Security Administrator'],
                ],
                'DEPT-CAD' => [
                    ['code' => 'POS-CAD-MGR', 'title' => 'CAD Manager'],
                    ['code' => 'POS-CAD-INT', 'title' => 'Internal Credit Assessment Officer'],
                    ['code' => 'POS-CAD-EXT', 'title' => 'External Credit Assessment Officer'],
                ],
                'DEPT-COMP' => [
                    ['code' => 'POS-CCO', 'title' => 'Chief Compliance Officer'],
                    ['code' => 'POS-DPO', 'title' => 'Data Privacy Officer'],
                ],
                'DEPT-FIN' => [
                    ['code' => 'POS-FIN-MGR', 'title' => 'Finance Manager'],
                    ['code' => 'POS-FIN-ADM', 'title' => 'Finance Admin and Client Services'],
                    ['code' => 'POS-AP', 'title' => 'Accounts Payable Officer'],
                ],
                'DEPT-COL' => [
                    ['code' => 'POS-COL-OFF', 'title' => 'Collection Officer'],
                    ['code' => 'POS-COL-ACCT', 'title' => 'Collections Accounting Officer'],
                ],
                'DEPT-CR' => [
                    ['code' => 'POS-CRO', 'title' => 'Client Relations Officer'],
                ],
                'DEPT-LDOC' => [
                    ['code' => 'POS-LDOC', 'title' => 'Loan Documentation and Servicing Officer'],
                ],
                'DEPT-ADM' => [
                    ['code' => 'POS-OFF-ADM', 'title' => 'Office Admin'],
                ],
                'DEPT-EXEC' => [
                    ['code' => 'POS-CRECOM', 'title' => 'Credit Committee Member'],
                ],
                'DEPT-LEG' => [
                    ['code' => 'POS-LEGAL', 'title' => 'Legal Counsel'],
                ],
                default => [],
            };

            foreach ($defaultPositions as $pos) {
                Position::query()->updateOrCreate(
                    ['code' => $pos['code']],
                    [
                        'department_id' => $department->id,
                        'title' => $pos['title'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
