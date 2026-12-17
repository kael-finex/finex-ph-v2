<?php

use App\Http\Controllers\Accounting\AccountingDashboardController;
use App\Http\Controllers\Accounting\AccountingWorkspaceController;
use App\Http\Controllers\Admin\AccessDiagnosticsController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AppSettingController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\DepartmentContextController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\IntegrationsAdminController;
use App\Http\Controllers\Admin\MicrosoftMailConnectionController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PipelineController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SecurityEventController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Api\MobileGatewayApiController;
use App\Http\Controllers\Auth\AccountActivationController;
use App\Http\Controllers\Auth\DevQuickLoginController;
use App\Http\Controllers\Auth\ForcePasswordChangeController;
use App\Http\Controllers\Collections\CollectionController;
use App\Http\Controllers\Communications\ConversationsController;
use App\Http\Controllers\CRM\CrmLeadController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Documents\FileExplorerController;
use App\Http\Controllers\Executive\ExecutiveDashboardController;
use App\Http\Controllers\Governance\OperationsController;
use App\Http\Controllers\Lending\ChecklistCatalogController;
use App\Http\Controllers\Lending\ClientController;
use App\Http\Controllers\Lending\CreditAssessmentController;
use App\Http\Controllers\Lending\LendingWorkspaceController;
use App\Http\Controllers\Lending\LoanApplicationController;
use App\Http\Controllers\Lending\LoanServicingController;
use App\Http\Controllers\Lending\OpportunityController;
use App\Http\Controllers\Lending\OriginationExtendedController;
use App\Http\Controllers\Organization\DepartmentWorkspaceController;
use App\Http\Controllers\Organization\OrganizationChartController;
use App\Http\Controllers\Reporting\ReportsAnalyticsController;
use App\Http\Controllers\Workflow\ApprovalController;
use App\Http\Controllers\Workflow\CollaborationController;
use App\Http\Controllers\Workflow\DocumentController;
use App\Http\Controllers\Workflow\SavedViewController;
use App\Http\Controllers\Workflow\SlaController;
use App\Http\Controllers\Workflow\TaskController;
use App\Http\Controllers\Workflow\WorkflowDefinitionController;
use App\Http\Controllers\Workflow\WorkflowInstanceController;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

if (app()->isLocal() && config('finex.dev_quick_login_enabled') === true) {
    Route::post('/dev/quick-login', DevQuickLoginController::class)
        ->middleware('guest')
        ->name('dev.quick-login');
}

Route::middleware(['guest'])->group(function () {
    Route::get('activate-account/{token}', [AccountActivationController::class, 'show'])->name('account.activate');
    Route::post('activate-account', [AccountActivationController::class, 'store'])->name('account.activate.store');
});

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::get('force-password-change', [ForcePasswordChangeController::class, 'edit'])->name('password.force-change');
    Route::put('force-password-change', [ForcePasswordChangeController::class, 'update'])->name('password.force-change.update');
});

Route::middleware(['auth', 'active.account', 'password.changed', 'mfa.enrolled'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::post('context/department', DepartmentContextController::class)->name('context.department');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('notifications/items/read', [NotificationController::class, 'markItemRead'])->name('notifications.items.read');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('access-diagnostics', AccessDiagnosticsController::class)->name('access-diagnostics');
        Route::get('users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('users', [UserManagementController::class, 'store'])->name('users.store');
        Route::get('users/{user}', [UserManagementController::class, 'show'])->name('users.show');
        Route::get('users/{user}/edit', [UserManagementController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserManagementController::class, 'update'])->name('users.update');
        Route::patch('users/{user}/status', [UserManagementController::class, 'updateStatus'])
            ->middleware('password.confirm')
            ->name('users.status');
        Route::put('users/{user}/roles', [UserManagementController::class, 'assignRoles'])
            ->middleware('password.confirm')
            ->name('users.roles');
        Route::post('users/{user}/revoke-sessions', [UserManagementController::class, 'revokeSessions'])
            ->middleware('password.confirm')
            ->name('users.revoke-sessions');

        Route::get('departments', [DepartmentController::class, 'index'])->name('departments.index');
        Route::post('departments', [DepartmentController::class, 'store'])->name('departments.store');
        Route::put('departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');

        Route::get('positions', [PositionController::class, 'index'])->name('positions.index');
        Route::post('positions', [PositionController::class, 'store'])->name('positions.store');
        Route::put('positions/{position}', [PositionController::class, 'update'])->name('positions.update');

        Route::get('roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');

        Route::get('permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::get('crm/pipelines', [PipelineController::class, 'index'])->name('crm.pipelines.index');

        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        Route::get('security-events', [SecurityEventController::class, 'index'])->name('security-events.index');
        Route::post('security-events/{securityEvent}/review', [SecurityEventController::class, 'review'])->name('security-events.review');

        Route::get('settings', [AppSettingController::class, 'index'])->name('settings.index');
        Route::put('settings', [AppSettingController::class, 'update'])
            ->middleware('password.confirm')
            ->name('settings.update');

        Route::prefix('integrations')->name('integrations.')->group(function () {
            Route::get('/', [IntegrationsAdminController::class, 'index'])->name('index');
            Route::post('pairing-codes', [IntegrationsAdminController::class, 'generatePairingCode'])->name('pairing-codes.store');
            Route::post('devices/{device}/toggle', [IntegrationsAdminController::class, 'toggleDevice'])->name('devices.toggle');
            Route::post('devices/{device}/revoke', [IntegrationsAdminController::class, 'revokeDevice'])->name('devices.revoke');
            Route::post('email', [IntegrationsAdminController::class, 'saveEmailConfig'])->name('email.save');
            Route::post('email/microsoft/connect', [MicrosoftMailConnectionController::class, 'connect'])->middleware('throttle:10,1')->name('email.microsoft.connect');
            Route::get('email/microsoft/callback', [MicrosoftMailConnectionController::class, 'callback'])->middleware('throttle:10,1')->name('email.microsoft.callback');
            Route::post('email/microsoft/disconnect', [MicrosoftMailConnectionController::class, 'disconnect'])->name('email.microsoft.disconnect');
            Route::post('email/test/{protocol}', [IntegrationsAdminController::class, 'testEmailConnection'])
                ->whereIn('protocol', ['smtp', 'imap'])
                ->name('email.test');
        });
    });

    Route::prefix('workflows')->name('workflows.')->group(function () {
        Route::get('definitions', [WorkflowDefinitionController::class, 'index'])->name('definitions.index');
        Route::post('definitions', [WorkflowDefinitionController::class, 'store'])->name('definitions.store');
        Route::get('definitions/{definition}', [WorkflowDefinitionController::class, 'show'])->name('definitions.show');
        Route::post('versions/{version}/steps', [WorkflowDefinitionController::class, 'addStep'])->name('versions.steps.store');
        Route::post('versions/{version}/transitions', [WorkflowDefinitionController::class, 'addTransition'])->name('versions.transitions.store');
        Route::post('versions/{version}/publish', [WorkflowDefinitionController::class, 'publish'])->name('versions.publish');
        Route::post('versions/{version}/retire', [WorkflowDefinitionController::class, 'retire'])->name('versions.retire');
        Route::post('definitions/{definition}/new-version', [WorkflowDefinitionController::class, 'newVersion'])->name('definitions.new-version');

        Route::get('instances', [WorkflowInstanceController::class, 'index'])->name('instances.index');
        Route::post('instances', [WorkflowInstanceController::class, 'store'])->name('instances.store');
        Route::get('instances/{instance}', [WorkflowInstanceController::class, 'show'])->name('instances.show');
        Route::post('instances/{instance}/transition', [WorkflowInstanceController::class, 'transition'])->name('instances.transition');

        Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
        Route::post('instances/{instance}/tasks', [TaskController::class, 'store'])->name('tasks.store');
        Route::post('tasks/{task}/complete', [TaskController::class, 'complete'])->name('tasks.complete');

        Route::get('approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('instances/{instance}/approvals', [ApprovalController::class, 'store'])->name('approvals.store');
        Route::post('approvals/{approval}/decide', [ApprovalController::class, 'decide'])
            ->middleware('password.confirm')
            ->name('approvals.decide');

        Route::get('documents', fn () => redirect('/files'))->name('documents.index');
        Route::post('instances/{instance}/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::post('documents/{document}/review', [DocumentController::class, 'review'])->name('documents.review');
        Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
        Route::get('documents/{document}/meta', [DocumentController::class, 'meta'])->name('documents.meta');

        Route::get('activities', [CollaborationController::class, 'activitiesIndex'])->name('activities.index');
        Route::post('instances/{instance}/comments', [CollaborationController::class, 'postComment'])->name('comments.store');
        Route::post('instances/{instance}/follow', [CollaborationController::class, 'toggleFollow'])->name('follow.toggle');
        Route::post('instances/{instance}/activities', [CollaborationController::class, 'scheduleActivity'])->name('activities.store');
        Route::post('activities/{activity}/complete', [CollaborationController::class, 'completeActivity'])->name('activities.complete');

        Route::get('sla', [SlaController::class, 'index'])->name('sla.index');
        Route::post('sla/{slaInstance}/pause', [SlaController::class, 'pause'])->name('sla.pause');
        Route::post('sla/{slaInstance}/resume', [SlaController::class, 'resume'])->name('sla.resume');

        Route::get('saved-views', [SavedViewController::class, 'index'])->name('saved-views.index');
        Route::post('preferences', [SavedViewController::class, 'savePreference'])->name('preferences.save');
        Route::post('saved-filters', [SavedViewController::class, 'storeFilter'])->name('saved-filters.store');
        Route::delete('saved-filters/{savedFilter}', [SavedViewController::class, 'destroyFilter'])->name('saved-filters.destroy');
    });

    Route::prefix('conversations')->name('conversations.')->group(function () {
        Route::get('/', fn () => redirect('/lending/clients'))->name('index');
        Route::post('send', [ConversationsController::class, 'send'])->name('send');
        Route::post('sync-email', [ConversationsController::class, 'syncEmail'])->name('sync-email');
        Route::post('call', [ConversationsController::class, 'requestCall'])->name('call');
        Route::post('{conversation}/status', [ConversationsController::class, 'updateStatus'])->name('status');
    });

    // Universal Company File Explorer (/files)
    Route::prefix('files')->name('files.')->group(function () {
        Route::get('/', [FileExplorerController::class, 'index'])->name('index');
        Route::post('star', [FileExplorerController::class, 'toggleStar'])->name('star');
        Route::post('folders', [FileExplorerController::class, 'storeFolder'])->name('folders.store');
        Route::post('upload', [FileExplorerController::class, 'upload'])->name('upload');
        Route::patch('{document}/rename', [FileExplorerController::class, 'rename'])->name('rename');
        Route::post('{document}/archive', [FileExplorerController::class, 'archive'])->name('archive');
        Route::post('{document}/restore', [FileExplorerController::class, 'restore'])->name('restore');
        Route::post('{document}/share', [FileExplorerController::class, 'share'])->name('share');
        Route::delete('{document}/share/{recipient}', [FileExplorerController::class, 'revokeShare'])->name('share.revoke');
    });

    // Executive & Board Governance
    Route::prefix('executive')->group(function () {
        Route::get('dashboard', [ExecutiveDashboardController::class, 'index'])->name('executive.dashboard');
        Route::get('financial-intelligence', [AccountingDashboardController::class, 'executiveIntelligence'])->name('executive.financial-intelligence');
        Route::post('authority-rules/{rule}', [ExecutiveDashboardController::class, 'updateAuthorityRule'])->name('executive.authority-rules.update');
    });

    // CRM & Sales Management
    Route::prefix('crm')->group(function () {
        Route::get('leads', [CrmLeadController::class, 'index'])->name('crm.leads.index');
        Route::post('leads', [CrmLeadController::class, 'store'])->name('crm.leads.store');
        Route::get('leads/{lead}', [CrmLeadController::class, 'show'])->name('crm.leads.show');
        Route::put('leads/{lead}', [CrmLeadController::class, 'update'])->name('crm.leads.update');
        Route::delete('leads/{lead}', [CrmLeadController::class, 'destroy'])->name('crm.leads.destroy');
        Route::post('leads/{leadId}/restore', [CrmLeadController::class, 'restore'])->name('crm.leads.restore');
        Route::post('leads/{lead}/stage', [CrmLeadController::class, 'updateStage'])->name('crm.leads.stage');
        Route::post('leads/{lead}/convert', [CrmLeadController::class, 'convertToClient'])->name('crm.leads.convert');
        Route::post('leads/{lead}/convert-opportunity', [CrmLeadController::class, 'convertToOpportunity'])->name('crm.leads.convert-opportunity');
        Route::post('leads/{lead}/checklist-items/{checklistItem}/status', [CrmLeadController::class, 'updateChecklistItem'])->name('crm.leads.checklist-items.status');
        Route::post('leads/{lead}/checklist-items/{checklistItem}/upload', [CrmLeadController::class, 'uploadChecklistDocument'])->name('crm.leads.checklist-items.upload');
        Route::get('leads/{lead}/checklist-items/{checklistItem}/download', [CrmLeadController::class, 'downloadChecklistDocument'])->name('crm.leads.checklist-items.download');
        Route::get('leads/{lead}/checklist-items/{checklistItem}/preview', [CrmLeadController::class, 'previewChecklistDocument'])->name('crm.leads.checklist-items.preview');
        Route::post('pipeline-stages/reorder', [CrmLeadController::class, 'reorderStages'])->name('crm.pipeline-stages.reorder');
        Route::patch('pipeline-stages/{pipelineStage}', [CrmLeadController::class, 'configureStage'])->name('crm.pipeline-stages.update');
        Route::post('pipeline-stages', [CrmLeadController::class, 'storeStage'])->name('crm.pipeline-stages.store');
        Route::post('pipeline-stages/{pipelineStage}/archive', [CrmLeadController::class, 'archiveStage'])->name('crm.pipeline-stages.archive');
        Route::post('pipeline-stages/{pipelineStage}/migration-preview', [CrmLeadController::class, 'previewStageMigration'])->name('crm.pipeline-stages.migration-preview');
        Route::post('pipeline-stages/{pipelineStage}/migrate-archive', [CrmLeadController::class, 'migrateAndArchiveStage'])->name('crm.pipeline-stages.migrate-archive');
        Route::post('pipeline-stages/{pipelineStage}/restore', [CrmLeadController::class, 'restoreStage'])->name('crm.pipeline-stages.restore');
    });

    Route::get('api/industries/{industry}/checklist-preview', [CrmLeadController::class, 'previewIndustryChecklist'])
        ->name('api.industries.checklist-preview');

    // Canonical Opportunities / Deals Pipeline
    Route::prefix('opportunities')->name('opportunities.')->group(function () {
        Route::get('/', [OpportunityController::class, 'index'])->name('index');
        Route::get('{loanApplication}', [OpportunityController::class, 'show'])->name('show');
        Route::post('{loanApplication}/transition', [OpportunityController::class, 'transition'])->name('transition');
    });

    // Phase 5: Credit Assessment & Loan Origination
    Route::prefix('lending')->group(function () {
        Route::get('dashboard', [CreditAssessmentController::class, 'dashboard'])->name('credit-assessment.dashboard');
        Route::get('checklists', [ChecklistCatalogController::class, 'index'])->name('lending.checklists.index');
        Route::post('checklists/{item}/review', [ChecklistCatalogController::class, 'reviewItem'])->name('lending.checklists.review');

        Route::get('clients', [ClientController::class, 'index'])->name('clients.index');
        Route::post('clients', [ClientController::class, 'store'])->name('clients.store');
        Route::get('clients/{client}', [ClientController::class, 'show'])->name('clients.show');
        Route::delete('clients/{client}', [ClientController::class, 'destroy'])->name('clients.destroy');
        Route::get('clients/{client}/workspace', [ClientController::class, 'workspace'])->name('clients.workspace');
        Route::post('clients/{client}/review-duplicate', [ClientController::class, 'reviewDuplicate'])->name('clients.review-duplicate');

        Route::get('applications', [LoanApplicationController::class, 'index'])->name('loan-applications.index');
        Route::post('applications', [LoanApplicationController::class, 'store'])->name('loan-applications.store');
        Route::get('applications/{loanApplication}', [LoanApplicationController::class, 'show'])->name('loan-applications.show');
        Route::post('applications/{loanApplication}/endorse', [LoanApplicationController::class, 'endorse'])->name('loan-applications.endorse');
        Route::post('applications/{loanApplication}/cad-intake', [LoanApplicationController::class, 'cadIntake'])->name('loan-applications.cad-intake');
        Route::post('applications/{loanApplication}/transition', [LoanApplicationController::class, 'transition'])->name('loan-applications.transition');

        Route::post('applications/{loanApplication}/verifications', [CreditAssessmentController::class, 'storeVerification'])->name('loan-applications.verifications.store');
        Route::post('applications/{loanApplication}/investigations', [CreditAssessmentController::class, 'storeInvestigation'])->name('loan-applications.investigations.store');
        Route::post('applications/{loanApplication}/investigations/schedule', [CreditAssessmentController::class, 'scheduleInvestigation'])->name('loan-applications.investigations.schedule');
        Route::post('investigations/{investigation}/reschedule', [CreditAssessmentController::class, 'rescheduleInvestigation'])->name('investigations.reschedule');
        Route::post('investigations/{investigation}/cancel', [CreditAssessmentController::class, 'cancelInvestigation'])->name('investigations.cancel');
        Route::post('investigations/{investigation}/complete', [CreditAssessmentController::class, 'completeInvestigation'])->name('investigations.complete');
        Route::post('applications/{loanApplication}/financial-assessments', [CreditAssessmentController::class, 'storeFinancialAssessment'])->name('loan-applications.financial-assessments.store');
        Route::post('applications/{loanApplication}/compliance-screenings', [CreditAssessmentController::class, 'storeComplianceScreening'])->name('loan-applications.compliance-screenings.store');
        Route::post('applications/{loanApplication}/committee-decisions', [CreditAssessmentController::class, 'recordCommitteeDecision'])->name('loan-applications.committee-decisions.store');
        Route::post('applications/{loanApplication}/insurance', [CreditAssessmentController::class, 'storeInsurance'])->name('loan-applications.insurance.store');
        Route::post('applications/{loanApplication}/documentation', [CreditAssessmentController::class, 'updateDocumentation'])->name('loan-applications.documentation.update');
        Route::get('applications/{loanApplication}/forms', [OriginationExtendedController::class, 'formsIndex'])->name('loan-applications.forms');
        Route::post('applications/{loanApplication}/kyc', [OriginationExtendedController::class, 'saveKycProfile'])->name('loan-applications.kyc.save');
        Route::post('applications/{loanApplication}/external-ci', [OriginationExtendedController::class, 'storeExternalCi'])->name('loan-applications.external-ci.store');
        Route::post('applications/{loanApplication}/ltr', [OriginationExtendedController::class, 'storeLtr'])->name('loan-applications.ltr.store');
        Route::post('applications/{loanApplication}/credit-memo', [OriginationExtendedController::class, 'storeCreditMemo'])->name('loan-applications.credit-memo.store');
        Route::post('applications/{loanApplication}/pioneer-insurance', [OriginationExtendedController::class, 'storePioneerInsurance'])->name('loan-applications.pioneer-insurance.store');
        Route::post('handoffs/{handoff}/acknowledge', [CreditAssessmentController::class, 'acknowledgeHandoff'])->name('handoffs.acknowledge');

        Route::post('applications/{loanApplication}/calculations', [LoanServicingController::class, 'storeCalculation'])->name('loan-applications.calculations.store');
        Route::post('disbursements/{disbursementRequest}/approve', [LoanServicingController::class, 'approveDisbursement'])->name('disbursements.approve');
        Route::get('servicing', [LoanServicingController::class, 'index'])->name('servicing.index');
        Route::get('investigations', [LendingWorkspaceController::class, 'investigations'])->name('lending.investigations');
        Route::get('contracts', [LendingWorkspaceController::class, 'contracts'])->name('lending.contracts');
        Route::get('insurance', [LendingWorkspaceController::class, 'insurance'])->name('lending.insurance');
        Route::get('disbursement', [LendingWorkspaceController::class, 'disbursement'])->name('lending.disbursement');
        Route::get('servicing/{loanAccount}', [LoanServicingController::class, 'show'])->name('servicing.show');
        Route::post('servicing/{loanAccount}/payments', [LoanServicingController::class, 'recordPayment'])->name('servicing.payments.store');
    });

    // Collections, PDC Register & Extensions
    Route::prefix('collections')->group(function () {
        Route::get('/', [CollectionController::class, 'index'])->name('collections.index');
        Route::post('accounts/{loanAccount}/cheques', [CollectionController::class, 'storeCheque'])->name('collections.cheques.store');
        Route::post('projections', [CollectionController::class, 'storeProjection'])->name('collections.projections.store');
        Route::post('projections/{arProjection}/countersign', [CollectionController::class, 'countersignProjection'])->name('collections.projections.countersign');
        Route::post('accounts/{loanAccount}/cheques/{cheque}/extensions', [CollectionController::class, 'storeExtension'])->name('collections.extensions.store');
        Route::post('extensions/{extensionRequest}/decide', [CollectionController::class, 'decideExtension'])->name('collections.extensions.decide');
        Route::post('cheques/{cheque}/bounce', [CollectionController::class, 'bounceCheque'])->name('collections.cheques.bounce');
    });

    // Accounting, Legal, Compliance/Privacy & Enterprise Operations
    Route::prefix('accounting')->group(function () {
        Route::get('/', [OperationsController::class, 'accountingIndex'])->name('accounting.index');
        Route::post('accounts', [OperationsController::class, 'storeAccount'])->name('accounting.accounts.store');
        Route::patch('accounts/{account}', [OperationsController::class, 'updateAccount'])->name('accounting.accounts.update');
        Route::post('accounts/{account}/archive', [OperationsController::class, 'archiveAccount'])->name('accounting.accounts.archive');
        Route::post('entries', [OperationsController::class, 'storeJournalEntry'])->name('accounting.entries.store');
        Route::patch('entries/{journalEntry}', [OperationsController::class, 'updateJournalEntry'])->name('accounting.entries.update');
        Route::post('entries/{journalEntry}/post', [OperationsController::class, 'postJournalEntry'])->name('accounting.entries.post');
        Route::post('entries/{journalEntry}/transition', [AccountingWorkspaceController::class, 'transitionEntry'])->name('accounting.entries.transition');
        Route::post('entries/{journalEntry}/reverse', [AccountingWorkspaceController::class, 'reverseEntry'])->name('accounting.entries.reverse');

        // Overview & Intelligence
        Route::get('dashboard', [AccountingDashboardController::class, 'dashboard'])->name('accounting.dashboard');
        Route::get('analytics', [AccountingDashboardController::class, 'analytics'])->name('accounting.analytics');
        Route::get('forecasting', [AccountingDashboardController::class, 'forecasting'])->name('accounting.forecasting');
        Route::post('forecasting', [AccountingDashboardController::class, 'storeForecast'])->name('accounting.forecasting.store');

        // Receivables & Payables
        Route::get('receivables', [AccountingWorkspaceController::class, 'receivables'])->name('accounting.receivables');
        Route::post('customers', [AccountingWorkspaceController::class, 'storeCustomer'])->name('accounting.customers.store');
        Route::post('invoices', [AccountingWorkspaceController::class, 'storeInvoice'])->name('accounting.invoices.store');
        Route::post('invoices/{invoice}/approve', [AccountingWorkspaceController::class, 'approveInvoice'])->name('accounting.invoices.approve');
        Route::patch('invoices/{invoice}', [AccountingWorkspaceController::class, 'updateInvoice'])->name('accounting.invoices.update');
        Route::post('invoices/{invoice}/cancel', [AccountingWorkspaceController::class, 'cancelInvoice'])->name('accounting.invoices.cancel');
        Route::post('invoices/{invoice}/credit-note', [AccountingWorkspaceController::class, 'createCreditNote'])->name('accounting.invoices.credit-note');
        Route::get('customers/{customer}/statement.csv', [AccountingWorkspaceController::class, 'customerStatement'])->name('accounting.customers.statement');

        Route::get('payables', [AccountingWorkspaceController::class, 'payables'])->name('accounting.payables');
        Route::post('suppliers', [AccountingWorkspaceController::class, 'storeSupplier'])->name('accounting.suppliers.store');
        Route::post('bills', [AccountingWorkspaceController::class, 'storeBill'])->name('accounting.bills.store');
        Route::post('bills/{bill}/approve', [AccountingWorkspaceController::class, 'approveBill'])->name('accounting.bills.approve');
        Route::patch('bills/{bill}', [AccountingWorkspaceController::class, 'updateBill'])->name('accounting.bills.update');
        Route::post('bills/{bill}/cancel', [AccountingWorkspaceController::class, 'cancelBill'])->name('accounting.bills.cancel');
        Route::post('bills/{bill}/debit-note', [AccountingWorkspaceController::class, 'createDebitNote'])->name('accounting.bills.debit-note');
        Route::get('suppliers/{supplier}/statement.csv', [AccountingWorkspaceController::class, 'supplierStatement'])->name('accounting.suppliers.statement');

        // Treasury, Bank, Petty Cash & Advances
        Route::get('treasury', [AccountingWorkspaceController::class, 'treasury'])->name('accounting.treasury');
        Route::post('bank-accounts', [AccountingWorkspaceController::class, 'storeBankAccount'])->name('accounting.bank-accounts.store');
        Route::post('payments', [AccountingWorkspaceController::class, 'storePayment'])->name('accounting.payments.store');
        Route::post('payments/{payment}/reverse', [AccountingWorkspaceController::class, 'reversePayment'])->name('accounting.payments.reverse');
        Route::post('transfers', [AccountingWorkspaceController::class, 'storeInternalTransfer'])->name('accounting.transfers.store');
        Route::post('reconciliations', [AccountingWorkspaceController::class, 'createBankReconciliation'])->name('accounting.reconciliations.store');
        Route::post('bank-statements/import', [AccountingWorkspaceController::class, 'importBankStatement'])->name('accounting.bank-statements.import');
        Route::post('bank-statements/{line}/match', [AccountingWorkspaceController::class, 'matchBankStatementLine'])->name('accounting.bank-statements.match');

        // Expenses, Fixed Assets & Budgets
        Route::get('expenses-assets', [AccountingWorkspaceController::class, 'expensesAssetsBudgets'])->name('accounting.expenses-assets');
        Route::post('expenses', [AccountingWorkspaceController::class, 'storeExpense'])->name('accounting.expenses.store');
        Route::post('expenses/{expense}/decision', [AccountingWorkspaceController::class, 'decideExpense'])->name('accounting.expenses.decision');
        Route::post('fixed-assets', [AccountingWorkspaceController::class, 'storeFixedAsset'])->name('accounting.fixed-assets.store');
        Route::post('depreciation/run', [AccountingWorkspaceController::class, 'runDepreciation'])->name('accounting.depreciation.run');
        Route::post('fixed-assets/{asset}/retire', [AccountingWorkspaceController::class, 'retireAsset'])->name('accounting.fixed-assets.retire');
        Route::post('budgets', [AccountingWorkspaceController::class, 'storeBudget'])->name('accounting.budgets.store');
        Route::post('budgets/{budget}/approve', [AccountingWorkspaceController::class, 'approveBudget'])->name('accounting.budgets.approve');

        // Tax, Periods, Lending GL & Financial Statements
        Route::get('tax-operations', [AccountingWorkspaceController::class, 'taxAndOperations'])->name('accounting.tax-operations');
        Route::post('tax-codes/{taxCode}/approve', [AccountingWorkspaceController::class, 'approveTaxCode'])->name('accounting.tax-codes.approve');
        Route::post('posting-rules/{postingRule}/approve', [AccountingWorkspaceController::class, 'approvePostingRule'])->name('accounting.posting-rules.approve');
        Route::post('periods/{period}/close', [AccountingWorkspaceController::class, 'closePeriod'])->name('accounting.periods.close');
        Route::post('periods/{period}/reopen', [AccountingWorkspaceController::class, 'reopenPeriod'])->name('accounting.periods.reopen');
        Route::get('reports', [AccountingDashboardController::class, 'statements'])->name('accounting.reports');
        Route::get('reports/trial-balance.csv', [AccountingDashboardController::class, 'exportTrialBalanceCsv'])->name('accounting.reports.trial-balance.csv');
    });

    Route::prefix('legal')->group(function () {
        Route::get('/', [OperationsController::class, 'legalIndex'])->name('legal.index');
        Route::post('cases', [OperationsController::class, 'storeLegalCase'])->name('legal.cases.store');
        Route::patch('cases/{legalCase}', [OperationsController::class, 'updateLegalCase'])->name('legal.cases.update');
    });

    Route::prefix('compliance')->group(function () {
        Route::get('/', [OperationsController::class, 'complianceIndex'])->name('compliance.index');
        Route::post('reports', [OperationsController::class, 'storeRegulatoryReport'])->name('compliance.reports.store');
        Route::post('privacy-requests', [OperationsController::class, 'storePrivacyRequest'])->name('compliance.privacy.store');
    });

    Route::prefix('operations')->group(function () {
        Route::get('/', [OperationsController::class, 'operationsIndex'])->name('operations.index');
        Route::post('hr', [OperationsController::class, 'storeHrRecord'])->name('operations.hr.store');
        Route::post('campaigns', [OperationsController::class, 'storeCampaign'])->name('operations.campaigns.store');
        Route::post('tickets', [OperationsController::class, 'storeItTicket'])->name('operations.tickets.store');
        Route::post('communications', [OperationsController::class, 'storeCommunicationLog'])->name('operations.communications.store');
    });

    Route::prefix('departments')->group(function () {
        Route::get('workspace', DepartmentWorkspaceController::class)->name('departments.workspace');
    });

    Route::prefix('organization')->group(function () {
        Route::get('chart', [OrganizationChartController::class, 'index'])->name('organization.chart');
        Route::post('reporting-lines', [OrganizationChartController::class, 'storeReportingRelationship'])->name('organization.reporting-lines.store');
        Route::post('board-members', [OrganizationChartController::class, 'storeBoardMember'])->name('organization.board-members.store');
        Route::post('committees/{committee}/members', [OrganizationChartController::class, 'storeCommitteeMember'])->name('organization.committees.members.store');
    });

    Route::prefix('reports')->group(function () {
        Route::get('/', [ReportsAnalyticsController::class, 'index'])->name('reports.index');
        Route::get('export', [ReportsAnalyticsController::class, 'export'])->name('reports.export');
    });
});

require __DIR__.'/settings.php';

// Contact Hub Mobile Gateway API (Token-scoped, rate-limited, no session CSRF)
Route::prefix('api/v1/mobile')
    ->withoutMiddleware([ValidateCsrfToken::class])
    ->group(function () {
        Route::post('pair', [MobileGatewayApiController::class, 'pair'])->middleware('throttle:10,1');
        Route::post('heartbeat', [MobileGatewayApiController::class, 'heartbeat']);
        Route::post('commands/{commandUuid}/ack', [MobileGatewayApiController::class, 'ackCommand']);
        Route::post('sms/inbound', [MobileGatewayApiController::class, 'inboundSms']);
        Route::post('sms/status', [MobileGatewayApiController::class, 'smsStatus']);
        Route::post('calls/sync', [MobileGatewayApiController::class, 'syncCall']);
    });
