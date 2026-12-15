<?php

namespace App\Http\Controllers\Reporting;

use App\Http\Controllers\Controller;
use App\Models\CollectionCase;
use App\Models\Department;
use App\Models\LegalCase;
use App\Models\LoanAccount;
use App\Models\LoanApplication;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsAnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->can('reports.view'), 403);

        $departmentId = $request->integer('department_id') ?: null;
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $appQuery = LoanApplication::query()
            ->with(['client:id,client_code,display_name', 'assignedDepartment:id,name']);

        if ($departmentId) {
            $appQuery->where('assigned_department_id', $departmentId);
        }
        if ($dateFrom) {
            $appQuery->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $appQuery->whereDate('created_at', '<=', $dateTo);
        }

        $applications = $appQuery->latest()->limit(100)->get()->map(fn ($a) => [
            'id' => $a->id,
            'reference_number' => $a->application_no,
            'client_name' => $a->client?->display_name ?? 'Unknown',
            'department_name' => $a->assignedDepartment?->name ?? 'Unassigned',
            'status' => $a->status,
            'current_phase_code' => $a->current_phase_code,
            'requested_amount' => (string) ($a->requested_amount ?? '0.00'),
            'created_at' => $a->created_at?->toDateString(),
        ]);

        return Inertia::render('reports/index', [
            'applications' => $applications,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => [
                'department_id' => $departmentId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'summary' => [
                'total_applications' => $applications->count(),
                'active_loans' => LoanAccount::query()->where('operational_status', 'active')->count(),
                'open_collections' => CollectionCase::query()->whereNotIn('status', ['settled', 'closed'])->count(),
                'active_legal_cases' => LegalCase::query()->where('is_legal_hold', true)->count(),
            ],
            'canExport' => $request->user()->can('reports.export'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('reports.export'), 403);

        $rows = LoanApplication::query()
            ->with(['client:id,client_code,display_name', 'assignedDepartment:id,name'])
            ->latest()
            ->get();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Application #', 'Client', 'Department', 'Phase', 'Status', 'Requested Amount', 'Created At']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->application_no,
                    $row->client?->display_name ?? '',
                    $row->assignedDepartment?->name ?? '',
                    $row->current_phase_code,
                    $row->status,
                    $row->requested_amount,
                    $row->created_at?->toDateString(),
                ]);
            }
            fclose($out);
        }, 'finex-pipeline-report.csv');
    }
}
