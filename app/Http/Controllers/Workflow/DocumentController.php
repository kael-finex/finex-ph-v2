<?php

namespace App\Http\Controllers\Workflow;

use App\Domain\Documents\PrivateDocumentService;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentType;
use App\Models\WorkflowInstance;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DocumentController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('documents.view'), 403);

        $documents = Document::query()
            ->with(['documentType:id,code,name', 'workflowInstance:id,uuid,reference_no,title', 'versions'])
            ->latest('updated_at')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('workflows/documents/index', [
            'documents' => $documents,
            'documentTypes' => DocumentType::query()->where('is_active', true)->orderBy('code')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request, WorkflowInstance $instance, PrivateDocumentService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('documents.upload'), 403);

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

        try {
            $service->upload(
                file: $request->file('file'),
                docType: $docType,
                subjectType: $instance->subject_type,
                subjectId: $instance->id,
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

    public function review(Request $request, Document $document, PrivateDocumentService $service): RedirectResponse
    {
        abort_unless($request->user()?->can('documents.review'), 403);

        $validated = $request->validate([
            'decision' => ['required', 'in:verified,rejected,correction_requested'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);

        $service->review($document, $request->user(), $validated['decision'], $validated['remarks'] ?? null);

        return back()->with('status', "Document marked [{$validated['decision']}].");
    }

    public function download(Request $request, Document $document, PrivateDocumentService $service): StreamedResponse
    {
        abort_unless($request->user()?->can('documents.download'), 403);

        return $service->download($document, $request->user(), (string) $request->ip());
    }
}
