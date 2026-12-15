<?php

namespace App\Http\Controllers\Settings;

use App\Domain\Audit\AuditLogger;
use App\Http\Controllers\Controller;
use App\Models\Industry;
use App\Models\IndustryChecklistTemplate;
use App\Models\IndustryRequirementMapping;
use App\Models\RequirementCatalogItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class IndustryRequirementsAdminController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('settings.manage'), 403);

        $industries = Industry::query()
            ->orderBy('code')
            ->orderBy('name')
            ->get();

        $templates = IndustryChecklistTemplate::query()
            ->withCount([
                'mappings as endorsement_count' => fn ($q) => $q->where('pack_group', 'endorsement'),
                'mappings as completion_count' => fn ($q) => $q->where('pack_group', 'completion'),
                'mappings as industry_proposed_count' => fn ($q) => $q->where('pack_group', 'industry_proposed'),
            ])
            ->with('approver:id,name')
            ->orderBy('industry_id')
            ->orderByDesc('version_no')
            ->get()
            ->groupBy('industry_id');

        $selectedIndustryId = $request->integer('industry_id') ?: $industries->first()?->id;
        $selectedTemplates = $selectedIndustryId ? ($templates->get($selectedIndustryId) ?? collect()) : collect();
        $selectedTemplateId = $request->integer('template_id') ?: ($selectedTemplates->firstWhere('is_active', true)?->id ?? $selectedTemplates->first()?->id);

        $activeMappings = $selectedTemplateId
            ? IndustryRequirementMapping::query()
                ->where('template_id', $selectedTemplateId)
                ->with('requirementItem')
                ->orderBy('sort_order')
                ->get()
            : collect();

        return Inertia::render('settings/lending/industries', [
            'canApproveTemplates' => $request->user()?->can('approvals.decide') || $request->user()?->can('credit-committee.decide'),
            'industries' => $industries->map(function (Industry $ind) use ($templates) {
                $indTemplates = $templates->get($ind->id) ?? collect();
                $active = $indTemplates->firstWhere('is_active', true) ?? $indTemplates->first();

                return [
                    'id' => $ind->id,
                    'code' => $ind->code,
                    'name' => $ind->name,
                    'is_active' => $ind->is_active,
                    'active_template' => $active,
                    'versions_count' => $indTemplates->count(),
                ];
            }),
            'selectedIndustryId' => $selectedIndustryId,
            'selectedTemplates' => $selectedTemplates->values(),
            'selectedTemplateId' => $selectedTemplateId,
            'mappings' => $activeMappings,
            'catalogItems' => RequirementCatalogItem::query()->where('is_active', true)->orderBy('item_code')->get(['id', 'item_code', 'pack_group', 'title']),
        ]);
    }

    public function storeIndustry(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32', 'unique:industries,code'],
            'name' => ['required', 'string', 'max:160', 'unique:industries,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $industry = DB::transaction(function () use ($validated, $request, $auditLogger): Industry {
            $industry = Industry::query()->create([
                'code' => strtoupper(trim($validated['code'])),
                'name' => strtoupper(trim($validated['name'])),
                'description' => $validated['description'] ?? null,
                'is_active' => true,
            ]);

            IndustryChecklistTemplate::query()->create([
                'industry_id' => $industry->id,
                'version_no' => 1,
                'status' => 'draft_internal_approval',
                'source_reference' => 'FINEX Admin Created',
                'is_active' => true,
            ]);

            $auditLogger->log('industry.created', Industry::class, $industry->id, null, $validated, $request->user());

            return $industry;
        });

        return redirect()
            ->route('settings.lending.industries', ['industry_id' => $industry->id])
            ->with('status', "Industry {$industry->name} created with draft v1 template.");
    }

    public function toggleIndustry(Request $request, Industry $industry, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('settings.manage'), 403);

        $old = $industry->is_active;
        $industry->update(['is_active' => ! $old]);
        $auditLogger->log('industry.toggled', Industry::class, $industry->id, ['is_active' => $old], ['is_active' => ! $old], $request->user());

        return back()->with('status', "Industry {$industry->name} ".($industry->is_active ? 'activated' : 'deactivated').'.');
    }

    public function updateTemplateStatus(Request $request, IndustryChecklistTemplate $template, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:draft_internal_approval,approved,archived'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if ($validated['status'] === 'approved') {
            abort_unless(
                $request->user()?->can('approvals.decide') || $request->user()?->can('credit-committee.decide'),
                403,
                'Technical administrators cannot unilaterally approve and publish industry policy templates.',
            );
        }

        DB::transaction(function () use ($template, $validated, $request, $auditLogger): void {
            $oldStatus = $template->status;

            if ($validated['status'] === 'approved' || ($validated['is_active'] ?? false)) {
                IndustryChecklistTemplate::query()
                    ->where('industry_id', $template->industry_id)
                    ->where('id', '!=', $template->id)
                    ->update(['is_active' => false]);
            }

            $template->update([
                'status' => $validated['status'],
                'is_active' => $validated['status'] === 'archived' ? false : ($validated['is_active'] ?? true),
                'approved_by' => $validated['status'] === 'approved' ? $request->user()->id : $template->approved_by,
                'approved_at' => $validated['status'] === 'approved' ? now() : $template->approved_at,
            ]);

            if ($validated['status'] === 'approved') {
                IndustryRequirementMapping::query()
                    ->where('template_id', $template->id)
                    ->update(['approval_status' => 'approved']);
            }

            $auditLogger->log(
                'industry_template.status_updated',
                IndustryChecklistTemplate::class,
                $template->id,
                ['status' => $oldStatus],
                ['status' => $validated['status']],
                $request->user(),
            );
        });

        return back()->with('status', "Template v{$template->version_no} updated to {$validated['status']}.");
    }

    public function createTemplateVersion(Request $request, Industry $industry, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('settings.manage'), 403);

        $latest = IndustryChecklistTemplate::query()
            ->where('industry_id', $industry->id)
            ->orderByDesc('version_no')
            ->first();

        $newVersionNo = $latest ? ((int) $latest->version_no + 1) : 1;

        $newTemplate = DB::transaction(function () use ($industry, $latest, $newVersionNo, $request, $auditLogger): IndustryChecklistTemplate {
            $newTemplate = IndustryChecklistTemplate::query()->create([
                'industry_id' => $industry->id,
                'version_no' => $newVersionNo,
                'status' => 'draft_internal_approval',
                'source_reference' => $latest?->source_reference ?? 'FINEX Admin Version',
                'checklist_code' => $latest?->checklist_code,
                'is_active' => false,
            ]);

            if ($latest) {
                foreach ($latest->mappings()->orderBy('sort_order')->get() as $mapping) {
                    IndustryRequirementMapping::query()->create([
                        'industry_id' => $industry->id,
                        'template_id' => $newTemplate->id,
                        'requirement_catalog_item_id' => $mapping->requirement_catalog_item_id,
                        'pack_group' => $mapping->pack_group,
                        'requirement_level' => $mapping->requirement_level,
                        'approval_status' => $mapping->approval_status,
                        'responsible_role' => $mapping->responsible_role,
                        'sort_order' => $mapping->sort_order,
                    ]);
                }
            }

            $auditLogger->log(
                'industry_template.version_created',
                IndustryChecklistTemplate::class,
                $newTemplate->id,
                null,
                ['industry_id' => $industry->id, 'version_no' => $newVersionNo],
                $request->user(),
            );

            return $newTemplate;
        });

        return redirect()
            ->route('settings.lending.industries', ['industry_id' => $industry->id, 'template_id' => $newTemplate->id])
            ->with('status', "Draft template v{$newVersionNo} created for {$industry->name}.");
    }

    public function updateMapping(Request $request, IndustryRequirementMapping $mapping, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'requirement_level' => ['required', 'in:required,if_applicable,conditional'],
            'approval_status' => ['required', 'in:approved,provisional_draft'],
            'responsible_role' => ['nullable', 'string', 'max:80'],
        ]);

        $mapping->update($validated);
        $auditLogger->log('industry_mapping.updated', IndustryRequirementMapping::class, $mapping->id, null, $validated, $request->user());

        return back()->with('status', 'Requirement mapping updated.');
    }

    public function addRequirement(Request $request, IndustryChecklistTemplate $template, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('industries.manage') || $request->user()?->can('settings.manage'), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'pack_group' => ['required', 'in:endorsement,completion,industry_proposed'],
            'requirement_level' => ['required', 'in:required,if_applicable,conditional'],
        ]);

        DB::transaction(function () use ($template, $validated, $request, $auditLogger): void {
            $nextCode = sprintf('IND%02d-C%03d', $template->industry_id, RequirementCatalogItem::query()->count() + 1);
            $catalogItem = RequirementCatalogItem::query()->create([
                'item_code' => $nextCode,
                'pack_group' => $validated['pack_group'],
                'title' => $validated['title'],
                'default_requirement_level' => $validated['requirement_level'],
                'cad_review_status' => 'provisional_draft',
                'is_active' => true,
            ]);

            $maxSort = (int) $template->mappings()->max('sort_order');

            IndustryRequirementMapping::query()->create([
                'industry_id' => $template->industry_id,
                'template_id' => $template->id,
                'requirement_catalog_item_id' => $catalogItem->id,
                'pack_group' => $validated['pack_group'],
                'requirement_level' => $validated['requirement_level'],
                'approval_status' => 'provisional_draft',
                'responsible_role' => 'Credit Assessment Department',
                'sort_order' => $maxSort + 1,
            ]);

            $auditLogger->log('industry_mapping.added', IndustryChecklistTemplate::class, $template->id, null, ['item_code' => $nextCode], $request->user());
        });

        return back()->with('status', 'Industry requirement added.');
    }
}
