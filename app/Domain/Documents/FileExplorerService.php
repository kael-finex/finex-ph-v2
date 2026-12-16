<?php

namespace App\Domain\Documents;

use App\Domain\Workflow\SubjectRegistry;
use App\Models\Client;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentFolder;
use App\Models\DocumentShare;
use App\Models\DocumentStar;
use App\Models\DocumentType;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class FileExplorerService
{
    public function __construct(
        private readonly DocumentAuthorizationService $authService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildExplorerPayload(User $user, Request $request): array
    {
        $section = (string) $request->query('section', 'company-files');
        $folder = trim((string) $request->query('folder', ''));
        $search = trim((string) $request->query('search', ''));
        $fileType = trim((string) $request->query('file_type', ''));
        $status = trim((string) $request->query('status', ''));
        $scanStatus = trim((string) $request->query('scan_status', ''));
        $category = trim((string) $request->query('category', ''));
        $uploadedBy = $request->integer('uploaded_by') ?: null;
        $departmentId = $request->integer('department_id') ?: null;
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $sort = (string) $request->query('sort', 'updated_at');
        $dir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';

        $baseQuery = $this->authService->scopeDocumentsQuery(Document::query(), $user);

        if ($section === 'archived') {
            $baseQuery->whereNotNull('archived_at');
        } else {
            $baseQuery->whereNull('archived_at');
        }

        $this->applySectionFilter($baseQuery, $user, $section);
        $this->applyFolderFilter($baseQuery, $folder);
        $this->applySearchAndFilters($baseQuery, $search, $fileType, $status, $scanStatus, $category, $uploadedBy, $departmentId, $dateFrom, $dateTo);
        $this->applySorting($baseQuery, $sort, $dir);

        /** @var LengthAwarePaginator $paginator */
        $paginator = $baseQuery
            ->with([
                'documentType:id,code,name,category,pack_type',
                'uploader:id,name',
                'versions' => fn ($q) => $q->with('uploader:id,name')->orderByDesc('version_no'),
                'reviews' => fn ($q) => $q->with('reviewer:id,name')->orderByDesc('reviewed_at'),
                'workflowInstance:id,uuid,reference_no,title,department_id',
            ])
            ->paginate(24)
            ->withQueryString();

        $starredDocIds = DocumentStar::query()
            ->where('user_id', $user->id)
            ->whereNotNull('document_id')
            ->pluck('document_id')
            ->flip();

        $starredFolderKeys = DocumentStar::query()
            ->where('user_id', $user->id)
            ->whereNotNull('folder_key')
            ->pluck('folder_key')
            ->flip();

        $enrichedItems = $this->serializeDocuments(
            collect($paginator->items()),
            $starredDocIds,
        );

        $virtualFolders = $this->resolveFolders($user, $section, $folder, $starredFolderKeys);
        $breadcrumbs = $this->resolveBreadcrumbs($section, $folder);

        // Authorized recent files for Home view
        $recentFiles = $section === 'home'
            ? $this->serializeDocuments(
                $this->authService->scopeDocumentsQuery(Document::query(), $user)
                    ->whereNull('archived_at')
                    ->with(['documentType:id,code,name,category,pack_type', 'uploader:id,name', 'versions.uploader:id,name', 'reviews.reviewer:id,name', 'workflowInstance:id,uuid,reference_no,title,department_id'])
                    ->latest('updated_at')
                    ->limit(8)
                    ->get(),
                $starredDocIds,
            )
            : [];

        return [
            'files' => [
                'data' => $enrichedItems,
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'links' => $paginator->linkCollection()->toArray(),
            ],
            'folders' => $virtualFolders,
            'breadcrumbs' => $breadcrumbs,
            'recentFiles' => $recentFiles,
            'filters' => [
                'section' => $section,
                'folder' => $folder,
                'search' => $search,
                'file_type' => $fileType,
                'status' => $status,
                'scan_status' => $scanStatus,
                'category' => $category,
                'uploaded_by' => $uploadedBy,
                'department_id' => $departmentId,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'dir' => $dir,
            ],
            'filterOptions' => [
                'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'code', 'name']),
                'uploaders' => User::query()->where('account_status', 'active')->orderBy('name')->get(['id', 'name']),
                'documentTypes' => DocumentType::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name', 'category']),
                'categories' => [
                    'Sales',
                    'Credit Assessment',
                    'Credit Investigation',
                    'Contracts',
                    'Insurance',
                    'Disbursement',
                    'Accounting and Finance',
                    'General Documents',
                ],
            ],
            'uploadTargets' => $this->resolveUploadTargets($user),
            'shareRecipients' => $user->can('documents.view')
                ? User::query()->where('account_status', 'active')->where('id', '!=', $user->id)->orderBy('name')->get(['id', 'name', 'email'])
                : [],
            'capabilities' => [
                'canUpload' => $user->can('documents.upload'),
                'canReview' => $user->can('documents.review'),
                'canDownload' => $user->can('documents.download') || $user->can('documents.view'),
                'canArchive' => $user->can('documents.review') || $user->can('documents.reject'),
                'canRename' => $user->can('documents.upload') || $user->can('documents.review'),
                'canShare' => $user->can('documents.review') || $user->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Credit Assessment Department']),
            ],
        ];
    }

    private function applySectionFilter(Builder $query, User $user, string $section): void
    {
        if ($section === 'my-files') {
            $query->where('uploaded_by', $user->id);
        } elseif ($section === 'shared-with-me') {
            $sharedDocIds = DocumentShare::query()
                ->where('shared_with_user_id', $user->id)
                ->whereNull('revoked_at')
                ->pluck('document_id');
            $query->whereIn('id', $sharedDocIds);
        } elseif ($section === 'starred') {
            $starredIds = DocumentStar::query()
                ->where('user_id', $user->id)
                ->whereNotNull('document_id')
                ->pluck('document_id');
            $query->whereIn('id', $starredIds);
        } elseif ($section === 'recent') {
            $query->where('updated_at', '>=', now()->subDays(30));
        } elseif ($section === 'leads') {
            $query->whereIn('subject_type', [Lead::class, 'lead']);
        } elseif ($section === 'opportunities') {
            $query->whereIn('subject_type', [LoanApplication::class, 'loan_application']);
        }
    }

    private function applyFolderFilter(Builder $query, string $folder): void
    {
        if ($folder === '') {
            return;
        }

        if (str_starts_with($folder, 'lead:')) {
            $leadId = (int) substr($folder, 5);
            $query->whereIn('subject_type', [Lead::class, 'lead'])->where('subject_id', $leadId);

            return;
        }

        if (str_starts_with($folder, 'opportunity:')) {
            $appId = (int) substr($folder, 12);
            $query->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->where('subject_id', $appId);

            return;
        }

        if (str_starts_with($folder, 'client:')) {
            $clientId = (int) substr($folder, 7);
            $leadIds = Lead::query()->where('converted_client_id', $clientId)->pluck('id');
            $appIds = LoanApplication::query()->where('primary_client_id', $clientId)->pluck('id');
            $query->where(fn ($q) => $q
                ->where(fn ($c) => $c->whereIn('subject_type', [Client::class, 'client'])->where('subject_id', $clientId))
                ->orWhere(fn ($l) => $l->whereIn('subject_type', [Lead::class, 'lead'])->whereIn('subject_id', $leadIds))
                ->orWhere(fn ($a) => $a->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->whereIn('subject_id', $appIds)));

            return;
        }

        if (str_starts_with($folder, 'dept:')) {
            $deptId = (int) substr($folder, 5);
            $leadIds = Lead::query()->where('assigned_department_id', $deptId)->pluck('id');
            $appIds = LoanApplication::query()->where('assigned_department_id', $deptId)->pluck('id');
            $query->where(fn ($q) => $q
                ->where(fn ($l) => $l->whereIn('subject_type', [Lead::class, 'lead'])->whereIn('subject_id', $leadIds))
                ->orWhere(fn ($a) => $a->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->whereIn('subject_id', $appIds)));

            return;
        }

        if (str_starts_with($folder, 'folder:')) {
            $folderId = (int) substr($folder, 7);
            $query->where('virtual_folder_id', $folderId);

            return;
        }

        // Business category virtual folders
        match ($folder) {
            'sales', 'sales-leads' => $query->whereIn('subject_type', [Lead::class, 'lead']),
            'sales-clients' => $query->whereIn('subject_type', [Client::class, 'client']),
            'cad', 'cad-opportunities' => $query->whereIn('subject_type', [LoanApplication::class, 'loan_application']),
            'cad-endorsement' => $query->whereHas('documentType', fn ($q) => $q->where('pack_type', 'endorsement')),
            'cad-completion' => $query->whereHas('documentType', fn ($q) => $q->where('pack_type', 'completion')),
            'ci' => $query->whereHas('documentType', fn ($q) => $q->where('category', 'like', '%investigation%')),
            'contracts' => $query->whereHas('documentType', fn ($q) => $q->where('category', 'like', '%contract%')),
            'insurance' => $query->whereHas('documentType', fn ($q) => $q->where('category', 'like', '%insurance%')),
            'disbursement' => $query->whereHas('documentType', fn ($q) => $q->where('category', 'like', '%disbursement%')),
            'accounting' => $query->whereHas('documentType', fn ($q) => $q->where('category', 'like', '%accounting%')->orWhere('category', 'like', '%tax%')),
            'general' => $query->whereNotNull('virtual_folder_id'),
            default => null,
        };
    }

    private function applySearchAndFilters(
        Builder $query,
        string $search,
        string $fileType,
        string $status,
        string $scanStatus,
        string $category,
        ?int $uploadedBy,
        ?int $departmentId,
        string $dateFrom,
        string $dateTo,
    ): void {
        if ($search !== '') {
            $matchingLeadIds = Lead::query()
                ->where('lead_code', 'like', "%{$search}%")
                ->orWhere('company_or_name', 'like', "%{$search}%")
                ->orWhere('contact_person', 'like', "%{$search}%")
                ->pluck('id');
            $matchingAppIds = LoanApplication::query()
                ->where('application_no', 'like', "%{$search}%")
                ->orWhereHas('primaryClient', fn ($c) => $c->where('display_name', 'like', "%{$search}%"))
                ->pluck('id');

            $query->where(function ($q) use ($search, $matchingLeadIds, $matchingAppIds) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('display_name', 'like', "%{$search}%")
                    ->orWhere('reference_no', 'like', "%{$search}%")
                    ->orWhereHas('versions', fn ($vq) => $vq->where('original_filename', 'like', "%{$search}%"))
                    ->orWhereHas('uploader', fn ($uq) => $uq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('documentType', fn ($dq) => $dq->where('name', 'like', "%{$search}%")->orWhere('category', 'like', "%{$search}%"));

                if ($matchingLeadIds->isNotEmpty()) {
                    $q->orWhere(fn ($lq) => $lq->whereIn('subject_type', [Lead::class, 'lead'])->whereIn('subject_id', $matchingLeadIds));
                }
                if ($matchingAppIds->isNotEmpty()) {
                    $q->orWhere(fn ($aq) => $aq->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->whereIn('subject_id', $matchingAppIds));
                }
            });
        }

        if ($fileType !== '') {
            $query->whereHas('versions', function ($vq) use ($fileType) {
                match ($fileType) {
                    'pdf' => $vq->where('mime_type', 'application/pdf'),
                    'image' => $vq->where('mime_type', 'like', 'image/%'),
                    'docx' => $vq->where('mime_type', 'like', '%wordprocessingml%'),
                    'spreadsheet' => $vq->where('mime_type', 'like', '%spreadsheetml%')->orWhere('mime_type', 'text/csv'),
                    default => $vq,
                };
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($scanStatus !== '') {
            $query->whereHas('versions', fn ($vq) => $vq->where('scan_status', $scanStatus));
        }

        if ($category !== '') {
            $catLower = strtolower($category);
            if ($catLower === 'sales') {
                $query->whereIn('subject_type', [Lead::class, 'lead']);
            } elseif ($catLower === 'credit assessment') {
                $query->whereIn('subject_type', [LoanApplication::class, 'loan_application']);
            } else {
                $query->whereHas('documentType', fn ($dq) => $dq->where('category', 'like', "%{$category}%"));
            }
        }

        if ($uploadedBy) {
            $query->where('uploaded_by', $uploadedBy);
        }

        if ($departmentId) {
            $leadIds = Lead::query()->where('assigned_department_id', $departmentId)->pluck('id');
            $appIds = LoanApplication::query()->where('assigned_department_id', $departmentId)->pluck('id');
            $query->where(fn ($q) => $q
                ->where(fn ($l) => $l->whereIn('subject_type', [Lead::class, 'lead'])->whereIn('subject_id', $leadIds))
                ->orWhere(fn ($a) => $a->whereIn('subject_type', [LoanApplication::class, 'loan_application'])->whereIn('subject_id', $appIds)));
        }

        if ($dateFrom !== '') {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo !== '') {
            $query->whereDate('created_at', '<=', $dateTo);
        }
    }

    private function applySorting(Builder $query, string $sort, string $dir): void
    {
        match ($sort) {
            'name' => $query->orderByRaw('COALESCE(display_name, title) '.$dir),
            'created_at' => $query->orderBy('created_at', $dir),
            default => $query->orderBy('updated_at', $dir),
        };
    }

    /**
     * @param  Collection<int, Document>  $documents
     * @param  Collection<int|string, int>  $starredDocIds
     * @return array<int, array<string, mixed>>
     */
    private function serializeDocuments(Collection $documents, Collection $starredDocIds): array
    {
        if ($documents->isEmpty()) {
            return [];
        }

        $leadIds = [];
        $appIds = [];
        $clientIds = [];

        foreach ($documents as $doc) {
            $resolved = class_exists($doc->subject_type) ? $doc->subject_type : SubjectRegistry::resolve($doc->subject_type);
            if ($resolved === Lead::class && $doc->subject_id) {
                $leadIds[] = (int) $doc->subject_id;
            } elseif ($resolved === LoanApplication::class && $doc->subject_id) {
                $appIds[] = (int) $doc->subject_id;
            } elseif ($resolved === Client::class && $doc->subject_id) {
                $clientIds[] = (int) $doc->subject_id;
            }
        }

        $leads = $leadIds ? Lead::query()->with(['assignedDepartment:id,name', 'industry:id,name', 'convertedClient:id,display_name'])->whereIn('id', array_unique($leadIds))->get()->keyBy('id') : collect();
        $apps = $appIds ? LoanApplication::query()->with(['assignedDepartment:id,name', 'primaryClient:id,display_name', 'industry:id,name'])->whereIn('id', array_unique($appIds))->get()->keyBy('id') : collect();
        $clients = $clientIds ? Client::query()->whereIn('id', array_unique($clientIds))->get()->keyBy('id') : collect();

        return $documents->map(function (Document $doc) use ($leads, $apps, $clients, $starredDocIds) {
            $resolved = class_exists($doc->subject_type) ? $doc->subject_type : SubjectRegistry::resolve($doc->subject_type);
            $latestVersion = $doc->versions->first();

            $sourceRecordLabel = $doc->reference_no;
            $sourceUrl = null;
            $clientName = null;
            $departmentName = $doc->workflowInstance?->department_id ? Department::find($doc->workflowInstance->department_id)?->name : null;
            $categoryLabel = $doc->documentType?->category ?? 'General Documents';

            if ($resolved === Lead::class && $doc->subject_id && ($lead = $leads->get((int) $doc->subject_id))) {
                $sourceRecordLabel = "{$lead->lead_code} — {$lead->company_or_name}";
                $sourceUrl = "/crm/leads/{$lead->id}?tab=Requirements+%26+Documents";
                $clientName = $lead->convertedClient?->display_name ?? $lead->company_or_name;
                $departmentName = $lead->assignedDepartment?->name ?? 'Sales';
                $categoryLabel = 'Sales';
            } elseif ($resolved === LoanApplication::class && $doc->subject_id && ($app = $apps->get((int) $doc->subject_id))) {
                $sourceRecordLabel = $app->application_no;
                $sourceUrl = "/opportunities/{$app->id}?tab=Requirements+%26+Documents";
                $clientName = $app->primaryClient?->display_name ?? 'Borrower';
                $departmentName = $app->assignedDepartment?->name ?? 'Credit Assessment';
                $categoryLabel = 'Credit Assessment';
            } elseif ($resolved === Client::class && $doc->subject_id && ($client = $clients->get((int) $doc->subject_id))) {
                $sourceRecordLabel = $client->client_code ?? $client->display_name;
                $sourceUrl = "/lending/clients/{$client->id}";
                $clientName = $client->display_name;
                $departmentName = 'Sales';
                $categoryLabel = 'Client Records';
            }

            $mime = $latestVersion?->mime_type ?? 'application/octet-stream';
            $isImage = str_starts_with($mime, 'image/');

            return [
                'id' => $doc->id,
                'reference_no' => $doc->reference_no,
                'title' => $doc->display_name ?: $doc->title,
                'original_title' => $doc->title,
                'original_filename' => $latestVersion?->original_filename ?? $doc->title,
                'mime_type' => $mime,
                'is_image' => $isImage,
                'size_bytes' => (int) ($latestVersion?->size_bytes ?? 0),
                'status' => $doc->status,
                'scan_status' => $latestVersion?->scan_status ?? 'pending',
                'current_version_no' => $doc->current_version_no,
                'category' => $categoryLabel,
                'document_type' => $doc->documentType?->name,
                'department_name' => $departmentName ?? 'Organization',
                'client_name' => $clientName,
                'source_record_label' => $sourceRecordLabel,
                'source_url' => $sourceUrl,
                'uploader_name' => $doc->uploader?->name ?? $latestVersion?->uploader?->name ?? 'System',
                'is_starred' => $starredDocIds->has($doc->id),
                'is_archived' => $doc->archived_at !== null,
                'preview_url' => "/workflows/documents/{$doc->id}/preview?inline=1",
                'download_url' => "/workflows/documents/{$doc->id}/download",
                'created_at' => $doc->created_at?->toIso8601String(),
                'updated_at' => $doc->updated_at?->toIso8601String(),
                'versions' => $doc->versions->map(fn ($v) => [
                    'id' => $v->id,
                    'version_no' => $v->version_no,
                    'original_filename' => $v->original_filename,
                    'mime_type' => $v->mime_type,
                    'size_bytes' => $v->size_bytes,
                    'scan_status' => $v->scan_status,
                    'created_at' => $v->created_at?->toIso8601String(),
                    'uploader' => $v->uploader ? ['id' => $v->uploader->id, 'name' => $v->uploader->name] : null,
                ])->values()->all(),
                'reviews' => $doc->reviews->map(fn ($r) => [
                    'id' => $r->id,
                    'decision' => $r->decision,
                    'remarks' => $r->remarks,
                    'reviewed_at' => $r->reviewed_at?->toIso8601String(),
                    'reviewer' => $r->reviewer ? ['id' => $r->reviewer->id, 'name' => $r->reviewer->name] : null,
                ])->values()->all(),
            ];
        })->all();
    }

    /**
     * @param  Collection<string, int>  $starredFolderKeys
     * @return array<int, array<string, mixed>>
     */
    private function resolveFolders(User $user, string $section, string $folder, Collection $starredFolderKeys): array
    {
        if ($folder !== '') {
            return [];
        }

        if ($section === 'company-files' || $section === 'home') {
            $virtual = [
                ['key' => 'sales', 'name' => 'Sales & Leads', 'subtitle' => 'Lead & Client documents'],
                ['key' => 'cad', 'name' => 'Credit Assessment', 'subtitle' => 'Opportunities & Packs'],
                ['key' => 'ci', 'name' => 'Credit Investigation', 'subtitle' => 'Field verification & reports'],
                ['key' => 'contracts', 'name' => 'Contracts', 'subtitle' => 'Draft & signed contracts'],
                ['key' => 'insurance', 'name' => 'Insurance', 'subtitle' => 'Policies & applications'],
                ['key' => 'disbursement', 'name' => 'Disbursement', 'subtitle' => 'Release & supporting evidence'],
                ['key' => 'accounting', 'name' => 'Accounting & Finance', 'subtitle' => 'Statements, GL & tax'],
                ['key' => 'general', 'name' => 'General Documents', 'subtitle' => 'Shared general folders'],
            ];

            $customFolders = DocumentFolder::query()
                ->whereNull('parent_id')
                ->where('is_archived', false)
                ->orderBy('name')
                ->get()
                ->map(fn ($f) => [
                    'key' => "folder:{$f->id}",
                    'name' => $f->name,
                    'subtitle' => 'Custom Folder',
                    'is_starred' => $starredFolderKeys->has("folder:{$f->id}"),
                ])
                ->all();

            return array_merge(
                array_map(fn ($v) => [...$v, 'is_starred' => $starredFolderKeys->has($v['key'])], $virtual),
                $customFolders,
            );
        }

        if ($section === 'clients') {
            return Client::query()
                ->orderBy('display_name')
                ->limit(24)
                ->get(['id', 'client_code', 'display_name'])
                ->map(fn ($c) => [
                    'key' => "client:{$c->id}",
                    'name' => $c->display_name,
                    'subtitle' => $c->client_code,
                    'is_starred' => $starredFolderKeys->has("client:{$c->id}"),
                ])
                ->all();
        }

        if ($section === 'departments') {
            return Department::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'code', 'name'])
                ->map(fn ($d) => [
                    'key' => "dept:{$d->id}",
                    'name' => $d->name,
                    'subtitle' => $d->code,
                    'is_starred' => $starredFolderKeys->has("dept:{$d->id}"),
                ])
                ->all();
        }

        if ($section === 'starred') {
            $virtual = collect([
                ['key' => 'sales', 'name' => 'Sales & Leads', 'subtitle' => 'Lead & Client documents'],
                ['key' => 'cad', 'name' => 'Credit Assessment', 'subtitle' => 'Opportunities & Packs'],
                ['key' => 'ci', 'name' => 'Credit Investigation', 'subtitle' => 'Field verification & reports'],
                ['key' => 'contracts', 'name' => 'Contracts', 'subtitle' => 'Draft & signed contracts'],
                ['key' => 'insurance', 'name' => 'Insurance', 'subtitle' => 'Policies & applications'],
                ['key' => 'disbursement', 'name' => 'Disbursement', 'subtitle' => 'Release & supporting evidence'],
                ['key' => 'accounting', 'name' => 'Accounting & Finance', 'subtitle' => 'Statements, GL & tax'],
                ['key' => 'general', 'name' => 'General Documents', 'subtitle' => 'Shared general folders'],
            ])->filter(fn ($v) => $starredFolderKeys->has($v['key']))
                ->map(fn ($v) => [...$v, 'is_starred' => true])
                ->values()
                ->all();

            $customStarred = DocumentFolder::query()
                ->where('is_archived', false)
                ->get()
                ->filter(fn ($f) => $starredFolderKeys->has("folder:{$f->id}"))
                ->map(fn ($f) => [
                    'key' => "folder:{$f->id}",
                    'name' => $f->name,
                    'subtitle' => 'Custom Folder',
                    'is_starred' => true,
                ])
                ->values()
                ->all();

            return array_merge($virtual, $customStarred);
        }

        return [];
    }

    /**
     * @return array<int, array{label: string, folder: string}>
     */
    private function resolveBreadcrumbs(string $section, string $folder): array
    {
        $sectionTitles = [
            'home' => 'Home',
            'my-files' => 'My Files',
            'company-files' => 'Company Files',
            'shared-with-me' => 'Shared with Me',
            'recent' => 'Recent',
            'starred' => 'Starred',
            'departments' => 'Departments',
            'clients' => 'Clients',
            'leads' => 'Leads',
            'opportunities' => 'Opportunities',
            'archived' => 'Archived',
        ];

        $crumbs = [
            ['label' => $sectionTitles[$section] ?? 'Company Files', 'folder' => ''],
        ];

        if ($folder !== '') {
            $crumbs[] = ['label' => ucwords(str_replace(['-', '_', ':'], ' ', $folder)), 'folder' => $folder];
        }

        return $crumbs;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function resolveUploadTargets(User $user): array
    {
        if (! $user->can('documents.upload')) {
            return ['leads' => [], 'opportunities' => []];
        }

        $leadsQuery = Lead::query()->orderByDesc('id')->limit(30);
        if ($user->hasRole('Client Relations Officer') || ($user->hasRole('User') && ! $user->hasAnyRole(['Developer', 'Sales Manager', 'Chief Executive Officer', 'Chief Operating Officer']))) {
            $leadsQuery->where('assigned_cro_id', $user->id);
        }

        $appsQuery = LoanApplication::query()->with('primaryClient:id,display_name')->orderByDesc('id')->limit(30);
        if ($user->hasRole('Client Relations Officer')) {
            $appsQuery->where('assigned_cro_id', $user->id);
        }

        return [
            'leads' => $leadsQuery->get(['id', 'lead_code', 'company_or_name'])->map(fn ($l) => [
                'id' => $l->id,
                'label' => "{$l->lead_code} — {$l->company_or_name}",
            ])->all(),
            'opportunities' => $appsQuery->get(['id', 'application_no', 'primary_client_id'])->map(fn ($a) => [
                'id' => $a->id,
                'label' => "{$a->application_no}".($a->primaryClient ? " — {$a->primaryClient->display_name}" : ''),
            ])->all(),
        ];
    }
}
