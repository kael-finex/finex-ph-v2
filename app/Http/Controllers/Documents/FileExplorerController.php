<?php

namespace App\Http\Controllers\Documents;

use App\Domain\Audit\AuditLogger;
use App\Domain\Documents\DocumentAuthorizationService;
use App\Domain\Documents\FileExplorerService;
use App\Domain\Documents\PrivateDocumentService;
use App\Events\WorkflowSynchronized;
use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentFolder;
use App\Models\DocumentShare;
use App\Models\DocumentStar;
use App\Models\DocumentType;
use App\Models\Lead;
use App\Models\LoanApplication;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class FileExplorerController extends Controller
{
    public function index(Request $request, FileExplorerService $service): Response
    {
        abort_unless($request->user()?->can('documents.view'), 403);

        return Inertia::render('files/index', $service->buildExplorerPayload($request->user(), $request));
    }

    public function toggleStar(Request $request, DocumentAuthorizationService $authService): RedirectResponse
    {
        abort_unless($request->user()?->can('documents.view'), 403);

        $validated = $request->validate([
            'document_id' => ['nullable', 'integer', 'exists:documents,id'],
            'folder_key' => ['nullable', 'string', 'max:160'],
        ]);

        if (! empty($validated['document_id'])) {
            $document = Document::query()->findOrFail((int) $validated['document_id']);
            $authService->authorizeDocument($request->user(), $document);

            $existing = DocumentStar::query()
                ->where('user_id', $request->user()->id)
                ->where('document_id', $document->id)
                ->first();

            if ($existing) {
                $existing->delete();
            } else {
                DocumentStar::query()->create([
                    'user_id' => $request->user()->id,
                    'document_id' => $document->id,
                    'created_at' => now(),
                ]);
            }
        } elseif (! empty($validated['folder_key'])) {
            $existing = DocumentStar::query()
                ->where('user_id', $request->user()->id)
                ->where('folder_key', $validated['folder_key'])
                ->first();

            if ($existing) {
                $existing->delete();
            } else {
                DocumentStar::query()->create([
                    'user_id' => $request->user()->id,
                    'folder_key' => $validated['folder_key'],
                    'created_at' => now(),
                ]);
            }
        }

        return back();
    }

    public function rename(
        Request $request,
        Document $document,
        DocumentAuthorizationService $authService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can('documents.upload') || $request->user()?->can('documents.review'),
            403,
        );
        $authService->authorizeDocument($request->user(), $document);

        $validated = $request->validate([
            'display_name' => ['required', 'string', 'max:200'],
        ]);

        $previous = $document->display_name ?: $document->title;
        $document->update(['display_name' => trim($validated['display_name'])]);

        $auditLogger->log(
            'document.renamed',
            Document::class,
            $document->id,
            ['display_name' => $previous],
            ['display_name' => $document->display_name, 'reference_no' => $document->reference_no],
            $request->user(),
        );

        DB::afterCommit(fn () => event(new WorkflowSynchronized($document->uuid, $document->workflowInstance?->department_id, $request->user()->id, 'document.updated', $document->status, now()->toIso8601String())));

        return back()->with('status', 'Document display name updated.');
    }

    public function archive(
        Request $request,
        Document $document,
        DocumentAuthorizationService $authService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can('documents.review') || $request->user()?->can('documents.reject'),
            403,
        );
        $authService->authorizeDocument($request->user(), $document);

        $document->update([
            'archived_at' => now(),
            'archived_by' => $request->user()->id,
        ]);

        $auditLogger->log('document.archived', Document::class, $document->id, null, ['reference_no' => $document->reference_no], $request->user());
        DB::afterCommit(fn () => event(new WorkflowSynchronized($document->uuid, $document->workflowInstance?->department_id, $request->user()->id, 'document.updated', $document->status, now()->toIso8601String())));

        return back()->with('status', 'Document moved to archive.');
    }

    public function restore(
        Request $request,
        Document $document,
        DocumentAuthorizationService $authService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can('documents.review') || $request->user()?->can('documents.reject'),
            403,
        );
        $authService->authorizeDocument($request->user(), $document);

        $document->update([
            'archived_at' => null,
            'archived_by' => null,
        ]);

        $auditLogger->log('document.restored', Document::class, $document->id, null, ['reference_no' => $document->reference_no], $request->user());
        DB::afterCommit(fn () => event(new WorkflowSynchronized($document->uuid, $document->workflowInstance?->department_id, $request->user()->id, 'document.updated', $document->status, now()->toIso8601String())));

        return back()->with('status', 'Document restored from archive.');
    }

    public function storeFolder(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()?->can('documents.upload'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'parent_id' => ['nullable', 'integer', 'exists:document_folders,id'],
        ]);

        $folder = DocumentFolder::query()->create([
            'name' => trim($validated['name']),
            'parent_id' => $validated['parent_id'] ?? null,
            'scope' => 'general',
            'created_by' => $request->user()->id,
        ]);

        $auditLogger->log('document_folder.created', DocumentFolder::class, $folder->id, null, ['name' => $folder->name], $request->user());

        return back()->with('status', "Folder [{$folder->name}] created.");
    }

    public function upload(
        Request $request,
        PrivateDocumentService $service,
        DocumentAuthorizationService $authService,
    ): RedirectResponse {
        abort_unless($request->user()?->can('documents.upload'), 403);

        $validated = $request->validate([
            'subject_type' => ['required', 'in:lead,loan_application'],
            'subject_id' => ['required', 'integer', 'min:1'],
            'document_type_id' => ['required', 'integer', 'exists:document_types,id'],
            'title' => ['required', 'string', 'max:200'],
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $subjectClass = $validated['subject_type'] === 'lead' ? Lead::class : LoanApplication::class;
        $authService->authorizeSubject($request->user(), $subjectClass, (int) $validated['subject_id']);

        $docType = DocumentType::query()->findOrFail((int) $validated['document_type_id']);

        try {
            $document = $service->upload(
                file: $request->file('file'),
                docType: $docType,
                subjectType: $subjectClass,
                subjectId: (int) $validated['subject_id'],
                instance: null,
                title: trim($validated['title']),
                actor: $request->user(),
            );
            DB::afterCommit(fn () => event(new WorkflowSynchronized($document->uuid, $document->workflowInstance?->department_id, $request->user()->id, 'document.updated', $document->status, now()->toIso8601String())));
        } catch (Throwable $e) {
            return back()->withErrors(['file' => $e->getMessage()]);
        }

        return back()->with('status', 'File uploaded to private MinIO storage.');
    }

    public function share(
        Request $request,
        Document $document,
        DocumentAuthorizationService $authService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can('documents.review')
            || $request->user()?->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Credit Assessment Department']),
            403,
        );
        $authService->authorizeDocument($request->user(), $document);

        $validated = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $recipient = User::query()->where('account_status', 'active')->findOrFail((int) $validated['recipient_id']);

        // Sharing must never bypass underlying subject/record policies
        $authService->authorizeDocument($recipient, $document);

        DocumentShare::query()->updateOrCreate(
            [
                'document_id' => $document->id,
                'shared_with_user_id' => $recipient->id,
            ],
            [
                'shared_by_user_id' => $request->user()->id,
                'permission' => 'view',
                'revoked_at' => null,
            ],
        );

        $auditLogger->log(
            'document.shared',
            Document::class,
            $document->id,
            null,
            ['recipient_id' => $recipient->id, 'reference_no' => $document->reference_no],
            $request->user(),
        );

        return back()->with('status', "Document shared with {$recipient->name}.");
    }

    public function revokeShare(
        Request $request,
        Document $document,
        User $recipient,
        DocumentAuthorizationService $authService,
        AuditLogger $auditLogger,
    ): RedirectResponse {
        abort_unless(
            $request->user()?->can('documents.review')
            || $request->user()?->hasAnyRole(['Developer', 'Chief Executive Officer', 'Chief Operating Officer', 'Sales Manager', 'Credit Assessment Department']),
            403,
        );
        $authService->authorizeDocument($request->user(), $document);

        DocumentShare::query()
            ->where('document_id', $document->id)
            ->where('shared_with_user_id', $recipient->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $auditLogger->log(
            'document.share_revoked',
            Document::class,
            $document->id,
            null,
            ['recipient_id' => $recipient->id, 'reference_no' => $document->reference_no],
            $request->user(),
        );

        return back()->with('status', 'Document share access revoked.');
    }
}
