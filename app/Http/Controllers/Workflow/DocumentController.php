<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Documents\DocumentAuthorizationService;
use App\Domain\Documents\PrivateDocumentService;
use App\Domain\Workflow\SubjectRegistry;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\WorkflowInstance;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request, DocumentAuthorizationService $authService): Response
    {
        abort_unless($request->user()?->can('documents.view'), 403);

        $documents = $authService->scopeDocumentsQuery(Document::query(), $request->user())
            ->with(['documentType:id,code,name', 'workflowInstance:id,uuid,reference_no,title', 'versions'])
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('workflows/documents/index', [
            'documents' => $documents,
            'documentTypes' => DocumentType::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(
        Request $request,
        WorkflowInstance $instance,
        PrivateDocumentService $service,
        DocumentAuthorizationService $authService,
    ): RedirectResponse {
        abort_unless($request->user()?->can('documents.upload'), 403);

        $canonicalSubjectId = (int) ($instance->subject_id ?: $instance->id);
        $canonicalSubjectType = SubjectRegistry::resolve($instance->subject_type);
        $authService->authorizeSubject($request->user(), $canonicalSubjectType, $canonicalSubjectId);

        $validated = $request->validate([
            'document_type_id' => ['required', 'integer', 'exists:document_types,id'],
            'title' => ['required', 'string', 'max:200'],
            'file' => ['required', 'file', 'max:10240'],
            'existing_document_id' => ['nullable', 'integer', 'exists:documents,id'],
        ]);

        $docType = DocumentType::query()->findOrFail($validated['document_type_id']);
        $existing = ! empty($validated['existing_document_id'])
            ? Document::query()->findOrFail($validated['existing_document_id'])
            : null;

        if ($existing) {
            $existingClass = class_exists($existing->subject_type)
                ? $existing->subject_type
                : SubjectRegistry::resolve($existing->subject_type);

            abort_unless(
                $existingClass === $canonicalSubjectType
                    && (int) $existing->subject_id === $canonicalSubjectId,
                403,
                'Replacement document does not belong to the authorized parent record.',
            );
        }

        try {
            $service->upload(
                file: $request->file('file'),
                docType: $docType,
                subjectType: $instance->subject_type,
                subjectId: $canonicalSubjectId,
                instance: $instance,
                title: $validated['title'],
                actor: $request->user(),
                existingDocument: $existing,
            );
        } catch (Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('status', 'Document uploaded to private storage.');
    }

    public function review(
        Request $request,
        Document $document,
        PrivateDocumentService $service,
        DocumentAuthorizationService $authService,
    ): RedirectResponse {
        abort_unless($request->user()?->can('documents.review'), 403);
        $authService->authorizeDocument($request->user(), $document);

        $validated = $request->validate([
            'decision' => ['required', 'in:verified,rejected,correction_requested'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $service->review($document, $request->user(), $validated['decision'], $validated['remarks'] ?? null);

        return back()->with('status', "Document marked [{$validated['decision']}].");
    }

    public function preview(
        Request $request,
        Document $document,
        PrivateDocumentService $service,
        DocumentAuthorizationService $authService,
    ): StreamedResponse {
        abort_unless($request->user()?->can('documents.view') || $request->user()?->can('crm.view'), 403);
        $authService->authorizeDocument($request->user(), $document);

        return $service->preview(
            $document,
            $request->user(),
            (string) $request->ip(),
            $request->integer('version_id') ?: null,
        );
    }

    public function download(
        Request $request,
        Document $document,
        PrivateDocumentService $service,
        DocumentAuthorizationService $authService,
    ): StreamedResponse {
        abort_unless($request->user()?->can('documents.download') || $request->user()?->can('crm.view'), 403);
        $authService->authorizeDocument($request->user(), $document);

        return $service->download(
            $document,
            $request->user(),
            (string) $request->ip(),
            $request->integer('version_id') ?: null,
        );
    }

    public function meta(
        Request $request,
        Document $document,
        DocumentAuthorizationService $authService,
    ): JsonResponse {
        abort_unless($request->user()?->can('documents.view') || $request->user()?->can('crm.view'), 403);
        $authService->authorizeDocument($request->user(), $document);

        $document->load([
            'documentType:id,code,name',
            'versions:id,document_id,version_no,original_filename,mime_type,size_bytes,sha256_hash,scan_status,uploaded_by,created_at',
            'versions.uploader:id,name',
            'reviews:id,document_id,document_version_id,reviewer_id,decision,remarks,reviewed_at',
            'reviews.reviewer:id,name',
        ]);

        $audits = AuditLog::query()
            ->where('resource_type', Document::class)
            ->where('resource_id', $document->id)
            ->with('actor:id,name')
            ->latest()
            ->limit(20)
            ->get(['id', 'action', 'actor_id', 'new_values', 'created_at']);

        return response()->json([
            'document' => $document,
            'audits' => $audits,
        ]);
    }
}
