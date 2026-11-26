<?php

use App\Http\Controllers\Admin\DomainController;
use App\Http\Controllers\Admin\ThemeController;
use App\Http\Controllers\Admin\WorkflowController;
use App\Http\Controllers\Admin\ExperimentController;
use App\Http\Controllers\Admin\RagController;
use App\Http\Controllers\Admin\SegmentController;
use App\Http\Controllers\Admin\PersonalizationRuleController;
use App\Http\Controllers\Admin\SamlIdpController;
use App\Http\Controllers\Admin\ScimTokenController;
use App\Http\Controllers\Admin\AuditStreamController;
use App\Http\Controllers\Admin\ConnectorController;
use App\Http\Controllers\Admin\FeatureFlagController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EntryController;
use App\Http\Controllers\Admin\CollectionController;
use App\Http\Controllers\Admin\BlueprintController;
use App\Http\Controllers\Admin\TaxonomyController;
use App\Http\Controllers\Admin\GlobalController;
use App\Http\Controllers\Admin\NavigationController;
use App\Http\Controllers\Admin\FormController;
use App\Http\Controllers\Admin\AssetController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\RedirectController;
use App\Http\Controllers\Admin\ImportController;
use App\Http\Controllers\Admin\UtilityController;
use Illuminate\Support\Facades\Route;

// Dashboard (the main admin page)
Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

Route::middleware(['auth'])->group(function () {

    // Sections that REQUIRE a resolved site (tenant) context.
    Route::middleware(['tenant-context'])->group(function () {
    // Domains (V4)
    Route::resource('domains', DomainController::class)->names('admin.domains');
Route::post('/domains/{id}/verify-dns', [DomainController::class, 'verifyDns'])->name('admin.domains.verify-dns');
    Route::post('/domains/{id}/request-ssl', [DomainController::class, 'requestSsl'])->name('admin.domains.request-ssl');
    Route::post('/domains/{id}/renew-ssl', [DomainController::class, 'renewSsl'])->name('admin.domains.renew-ssl');
    Route::post('/domains/{id}/activate-theme', [DomainController::class, 'activateTheme'])->name('admin.domains.activate-theme');
    Route::post('/domains/{id}/activate-site', [DomainController::class, 'activateSite'])->name('admin.domains.activate-site');

    // Themes (V3 retained, V4 enhancements)
    Route::resource('themes', ThemeController::class)->names('admin.themes');
Route::post('/themes/{id}/activate', [ThemeController::class, 'activate'])->name('admin.themes.activate');
    Route::post('/themes/{id}/settings', [ThemeController::class, 'updateSettings'])->name('admin.themes.settings');

    // Workflows (V4)
    Route::resource('workflows', WorkflowController::class)->names('admin.workflows');
Route::post('/workflows/{id}/start', [WorkflowController::class, 'start'])->name('admin.workflows.start');
    Route::post('/workflow-instances/{id}/advance', [WorkflowController::class, 'advance'])->name('admin.workflow-instances.advance');
    Route::post('/workflow-instances/{id}/cancel', [WorkflowController::class, 'cancel'])->name('admin.workflow-instances.cancel');

    // Experiments (V4)
    Route::resource('experiments', ExperimentController::class)->names('admin.experiments');
Route::post('/experiments/{id}/promote-winner', [ExperimentController::class, 'promoteWinner'])->name('admin.experiments.promote-winner');

    // RAG (V4)
    Route::get('/rag/playground', [RagController::class, 'playground']);
    Route::post('/rag/ask', [RagController::class, 'ask']);
    Route::get('/rag/index-status', [RagController::class, 'indexStatus']);
    Route::post('/rag/reindex/{entryId}', [RagController::class, 'reindexEntry'])->name('admin.rag.reindex');
    Route::get('/rag/queries-log', [RagController::class, 'queriesLog']);

    // Segments & Personalization (V4)
    Route::resource('segments', SegmentController::class)->names('admin.segments');
Route::resource('personalization-rules', PersonalizationRuleController::class)->names('admin.personalization-rules');
// SAML IdPs (V4)
    Route::resource('saml-idps', SamlIdpController::class)->names('admin.saml-idps');
Route::post('/saml-idps/{id}/test-login', [SamlIdpController::class, 'testLogin'])->name('admin.saml-idps.test-login');

    // SCIM Tokens (V4)
    Route::resource('scim-tokens', ScimTokenController::class)->only(['index', 'store', 'destroy'])->names('admin.scim-tokens');

    // Audit Streams (V4)
    Route::resource('audit-streams', AuditStreamController::class)->names('admin.audit-streams');
Route::post('/audit-streams/{id}/test', [AuditStreamController::class, 'testConnection'])->name('admin.audit-streams.test');
    Route::post('/audit-streams/{id}/retry-failed', [AuditStreamController::class, 'retryFailed'])->name('admin.audit-streams.retry-failed');

    // Connectors (V4)
    Route::resource('connectors', ConnectorController::class)->names('admin.connectors');
Route::post('/connectors/{id}/revoke', [ConnectorController::class, 'revoke'])->name('admin.connectors.revoke');

    // Feature Flags (V4)
    Route::get('/feature-flags', [FeatureFlagController::class, 'index']);
    Route::post('/feature-flags', [FeatureFlagController::class, 'update']);

    // ================================================================
    // V3 Content layer — collections, entries, blueprints, taxonomies,
    // globals, navigations, forms, assets (full CRUD + custom actions)
    // ================================================================

    // Collections
    Route::resource('collections', CollectionController::class)->names('admin.collections');
// Entries
    Route::resource('entries', EntryController::class)->names('admin.entries');
Route::post('/entries/{id}/publish', [EntryController::class, 'publish'])->name('admin.entries.publish');
    Route::post('/entries/{id}/schedule', [EntryController::class, 'schedule'])->name('admin.entries.schedule');
    Route::post('/entries/{id}/duplicate', [EntryController::class, 'duplicate'])->name('admin.entries.duplicate');
    Route::post('/entries/{id}/restore-revision', [EntryController::class, 'restoreRevision'])->name('admin.entries.restore-revision');
    Route::get('/entries/{id}/revisions', [EntryController::class, 'revisions'])->name('admin.entries.revisions');

    // Blueprints
    Route::resource('blueprints', BlueprintController::class)->names('admin.blueprints');
Route::post('/blueprints/{id}/fields', [BlueprintController::class, 'addField'])->name('admin.blueprints.fields.store');
    Route::post('/blueprints/{id}/validate-data', [BlueprintController::class, 'validateData'])->name('admin.blueprints.validate');

    // Taxonomies & terms
    Route::resource('taxonomies', TaxonomyController::class)->names('admin.taxonomies');
Route::post('/taxonomies/{id}/terms', [TaxonomyController::class, 'storeTerm'])->name('admin.taxonomies.terms.store');

    // Globals
    Route::resource('globals', GlobalController::class)->names('admin.globals');
// Navigations & items
    Route::resource('navigations', NavigationController::class)->names('admin.navigations');
Route::post('/navigations/{id}/items', [NavigationController::class, 'storeItem'])->name('admin.navigations.items.store');
    Route::put('/navigations/{id}/items/{itemId}', [NavigationController::class, 'updateItem'])->name('admin.navigations.items.update');
    Route::delete('/navigations/{id}/items/{itemId}', [NavigationController::class, 'destroyItem'])->name('admin.navigations.items.destroy');

    // Forms & submissions
    Route::resource('forms', FormController::class)->names('admin.forms');
Route::get('/forms/{id}/submissions', [FormController::class, 'submissions'])->name('admin.forms.submissions.index');
    Route::get('/forms/{id}/submissions/{submissionId}', [FormController::class, 'showSubmission'])->name('admin.forms.submissions.show');
    Route::post('/forms/{id}/submissions/{submissionId}/assign', [FormController::class, 'assignSubmission'])->name('admin.forms.submissions.assign');

    // Asset containers & assets
    Route::resource('assets', AssetController::class)->names('admin.assets');
Route::resource('asset-containers', AssetController::class)->only(['index', 'store', 'show', 'destroy'])->names('admin.asset-containers');
    Route::post('/asset-containers/store', [AssetController::class, 'storeContainer'])->name('admin.asset-containers.store-container');

    // Users & roles
    Route::resource('users', UserController::class)->names('admin.users');
Route::resource('roles', RoleController::class)->names('admin.roles');
Route::get('/roles/permissions', [RoleController::class, 'permissions'])->name('admin.roles.permissions');

    // Billing (tenant-facing: plan, invoices, payment methods)
    Route::get('/billing', [BillingController::class, 'currentPlan'])->name('admin.billing.index');
    Route::get('/billing/plans', [BillingController::class, 'plans'])->name('admin.billing.plans');
    Route::post('/billing/change-plan', [BillingController::class, 'changePlan'])->name('admin.billing.change-plan');
    Route::get('/billing/invoices', [BillingController::class, 'invoices'])->name('admin.billing.invoices');
    Route::get('/billing/invoices/{id}', [BillingController::class, 'showInvoice'])->name('admin.billing.invoices.show');
    Route::get('/billing/invoices/{id}/download', [BillingController::class, 'downloadInvoice'])->name('admin.billing.invoices.download');
    Route::get('/billing/payment-methods', [BillingController::class, 'paymentMethods'])->name('admin.billing.payment-methods');

    // Redirects
    Route::resource('redirects', RedirectController::class)->names('admin.redirects');
// Imports
    Route::resource('imports', ImportController::class)->names('admin.imports');
// Utilities
    Route::get('/utilities', [UtilityController::class, 'index'])->name('admin.utilities.index');
    Route::post('/utilities/clear-cache', [UtilityController::class, 'clearCache'])->name('admin.utilities.clear-cache');
    Route::post('/utilities/test-email', [UtilityController::class, 'testEmail'])->name('admin.utilities.test-email');
    Route::get('/utilities/failed-jobs', [UtilityController::class, 'failedJobs'])->name('admin.utilities.failed-jobs');
    Route::post('/utilities/failed-jobs/{id}/retry', [UtilityController::class, 'retryFailedJob'])->name('admin.utilities.failed-jobs.retry');
    }); // end tenant-context
});
