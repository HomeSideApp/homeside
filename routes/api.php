<?php

use App\Enums\RegistrationChannel;
use App\Http\Controllers\Api\V1\AdminAiProviderController;
use App\Http\Controllers\Api\V1\AdminAiUsageController;
use App\Http\Controllers\Api\V1\AdminGoogleApprovalController;
use App\Http\Controllers\Api\V1\AdminProductImageController;
use App\Http\Controllers\Api\V1\AdminRoleController;
use App\Http\Controllers\Api\V1\AdminTranslationController;
use App\Http\Controllers\Api\V1\AdminUserController;
use App\Http\Controllers\Api\V1\AiProviderController;
use App\Http\Controllers\Api\V1\AssistantConversationController;
use App\Http\Controllers\Api\V1\AssistantMessageController;
use App\Http\Controllers\Api\V1\AssistantProposalController;
use App\Http\Controllers\Api\V1\AssistantRunController;
use App\Http\Controllers\Api\V1\Auth\GoogleAuthController;
use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\PublicAccountController;
use App\Http\Controllers\Api\V1\Auth\RefreshController;
use App\Http\Controllers\Api\V1\Auth\RegistrationCapabilitiesController;
use App\Http\Controllers\Api\V1\CatalogController as ApiCatalogController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\ContactDuplicateController;
use App\Http\Controllers\Api\V1\ContactSourceController;
use App\Http\Controllers\Api\V1\CryptoAssetController;
use App\Http\Controllers\Api\V1\EconomicAccountController;
use App\Http\Controllers\Api\V1\EconomicDocumentController;
use App\Http\Controllers\Api\V1\EconomicImportController;
use App\Http\Controllers\Api\V1\EconomicTransactionAttachmentController;
use App\Http\Controllers\Api\V1\EconomicTransactionController;
use App\Http\Controllers\Api\V1\EconomyCategoryController;
use App\Http\Controllers\Api\V1\EconomyOverviewController;
use App\Http\Controllers\Api\V1\ForkRecipeController;
use App\Http\Controllers\Api\V1\GoogleContactSourceController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\HouseholdAiSettingsController;
use App\Http\Controllers\Api\V1\HouseholdConfigurationController;
use App\Http\Controllers\Api\V1\HouseholdController;
use App\Http\Controllers\Api\V1\HouseholdDashboardController;
use App\Http\Controllers\Api\V1\HouseholdEconomicAccountController;
use App\Http\Controllers\Api\V1\HouseholdInvitationController;
use App\Http\Controllers\Api\V1\HouseholdMemberPermissionController;
use App\Http\Controllers\Api\V1\HouseholdOwnershipController;
use App\Http\Controllers\Api\V1\HouseholdRecipeController;
use App\Http\Controllers\Api\V1\IconController;
use App\Http\Controllers\Api\V1\Inventory\CategoryController as InventoryCategoryController;
use App\Http\Controllers\Api\V1\Inventory\DocumentController as InventoryDocumentController;
use App\Http\Controllers\Api\V1\Inventory\ItemController as InventoryItemController;
use App\Http\Controllers\Api\V1\Inventory\LoanController as InventoryLoanController;
use App\Http\Controllers\Api\V1\Inventory\LocationController as InventoryLocationController;
use App\Http\Controllers\Api\V1\Inventory\PhotoController as InventoryPhotoController;
use App\Http\Controllers\Api\V1\Inventory\RelationController as InventoryRelationController;
use App\Http\Controllers\Api\V1\Inventory\RestockRuleController as InventoryRestockRuleController;
use App\Http\Controllers\Api\V1\Inventory\ScanController as InventoryScanController;
use App\Http\Controllers\Api\V1\Inventory\UnitController as InventoryUnitController;
use App\Http\Controllers\Api\V1\Inventory\WarrantyController as InventoryWarrantyController;
use App\Http\Controllers\Api\V1\InviteLinkController;
use App\Http\Controllers\Api\V1\JobMonitoringController;
use App\Http\Controllers\Api\V1\ListItemController;
use App\Http\Controllers\Api\V1\MeAccountController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeGoogleIdentityController;
use App\Http\Controllers\Api\V1\PaymentMethodController;
use App\Http\Controllers\Api\V1\PersonalProductController;
use App\Http\Controllers\Api\V1\PersonalShoppingListController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProductSearchController;
use App\Http\Controllers\Api\V1\RecipeAiController;
use App\Http\Controllers\Api\V1\RecipeCollectionController;
use App\Http\Controllers\Api\V1\RecipeController;
use App\Http\Controllers\Api\V1\RecipeExportController;
use App\Http\Controllers\Api\V1\RecipeImageController;
use App\Http\Controllers\Api\V1\RecipeImportController;
use App\Http\Controllers\Api\V1\RecipeShoppingListController;
use App\Http\Controllers\Api\V1\SettlementController;
use App\Http\Controllers\Api\V1\ShoppingListController;
use App\Http\Controllers\Api\V1\StoreController;
use App\Http\Controllers\Api\V1\SyncController;
use App\Http\Controllers\Api\V1\SyncPushController;
use App\Http\Controllers\Api\V1\Tasks\CommentController as TasksCommentController;
use App\Http\Controllers\Api\V1\Tasks\ExecutionController as TasksExecutionController;
use App\Http\Controllers\Api\V1\Tasks\FamilyController as TasksFamilyController;
use App\Http\Controllers\Api\V1\Tasks\HistoryController as TasksHistoryController;
use App\Http\Controllers\Api\V1\Tasks\IncidentController as TasksIncidentController;
use App\Http\Controllers\Api\V1\Tasks\MaintenanceController as TasksMaintenanceController;
use App\Http\Controllers\Api\V1\Tasks\RoutineController as TasksRoutineController;
use App\Http\Controllers\Api\V1\Tasks\TaskController as TasksTaskController;
use App\Http\Controllers\Api\V1\Tasks\TemplateController as TasksTemplateController;
use App\Http\Controllers\Api\V1\TwoFactorController;
use App\Http\Controllers\Api\V1\UserAiProviderController;
use App\Http\Middleware\EnsureRegistrationInvitationsEnabled;
use Illuminate\Support\Facades\Route;

// === Enlaces de invitación públicos (registro vía enlace) ===
Route::prefix('v1/invite-links')->name('api.v1.invite-links.')
    ->middleware(EnsureRegistrationInvitationsEnabled::class.':'.RegistrationChannel::HouseholdInvitation->value)
    ->group(function () {
        Route::get('{token}', [InviteLinkController::class, 'show'])->name('show');
        Route::post('{token}/register', [InviteLinkController::class, 'store'])->middleware('throttle:registration')->name('store');
    });

Route::prefix('v1/contact-sources')->name('api.v1.contact-sources.')->middleware(['auth:sanctum', 'locale'])->group(function () {
    Route::get('/', [ContactSourceController::class, 'index'])->middleware('api.permission:contacts.sources.view')->name('index');
    Route::post('/', [ContactSourceController::class, 'store'])->middleware('api.permission:contacts.sources.create')->name('store');
    Route::post('test-connection', [ContactSourceController::class, 'testConnection'])->middleware(['api.permission:contacts.sources.create', 'throttle:6,1'])->name('test-connection');
    Route::post('discover-server', [ContactSourceController::class, 'discoverServer'])->middleware(['api.permission:contacts.sources.create', 'throttle:6,1'])->name('discover-server');
    Route::post('preview', [ContactSourceController::class, 'preview'])->middleware(['api.permission:contacts.sources.create', 'throttle:6,1'])->name('preview');
    Route::post('google/connect', [GoogleContactSourceController::class, 'connect'])->middleware(['api.permission:contacts.sources.create', 'throttle:10,1'])->name('google.connect');
    Route::post('google/complete', [GoogleContactSourceController::class, 'complete'])->middleware('api.permission:contacts.sources.create')->name('google.complete');
    Route::get('{source}', [ContactSourceController::class, 'show'])->middleware('api.permission:contacts.sources.view')->name('show');
    Route::put('{source}', [ContactSourceController::class, 'update'])->middleware('api.permission:contacts.sources.update')->name('update');
    Route::delete('{source}', [ContactSourceController::class, 'destroy'])->middleware('api.permission:contacts.sources.delete')->name('destroy');
    Route::post('{source}/test', [ContactSourceController::class, 'test'])->middleware('api.permission:contacts.sources.sync')->name('test');
    Route::post('{source}/discover', [ContactSourceController::class, 'discover'])->middleware('api.permission:contacts.sources.sync')->name('discover');
    Route::get('{source}/collections', [ContactSourceController::class, 'collections'])->middleware('api.permission:contacts.sources.view')->name('collections');
    Route::post('{source}/sync', [ContactSourceController::class, 'sync'])->middleware('api.permission:contacts.sources.sync')->name('sync');
});
Route::prefix('v1/contact-collections')->name('api.v1.contact-collections.')->middleware(['auth:sanctum', 'locale'])->group(function () {
    Route::patch('{collection}', [ContactSourceController::class, 'updateCollection'])->middleware('api.permission:contacts.sources.update')->name('update');
    Route::post('{collection}/sync', [ContactSourceController::class, 'syncCollection'])->middleware('api.permission:contacts.sources.sync')->name('sync');
});

Route::prefix('v1/contacts')->name('api.v1.contacts.')->middleware(['auth:sanctum', 'locale'])->group(function () {
    Route::get('/', [ContactController::class, 'index'])->middleware('api.permission:contacts.view')->name('index');
    Route::post('/', [ContactController::class, 'store'])->middleware('api.permission:contacts.create')->name('store');
    Route::get('duplicates', [ContactDuplicateController::class, 'index'])->middleware('api.permission:contacts.view')->name('duplicates.index');
    Route::post('duplicates', [ContactDuplicateController::class, 'store'])->middleware('api.permission:contacts.update')->name('duplicates.store');
    Route::get('{contact}', [ContactController::class, 'show'])->middleware('api.permission:contacts.view')->name('show');
    Route::put('{contact}', [ContactController::class, 'update'])->middleware('api.permission:contacts.update')->name('update');
    Route::patch('{contact}', [ContactController::class, 'update'])->middleware('api.permission:contacts.update')->name('patch');
    Route::delete('{contact}', [ContactController::class, 'destroy'])->middleware('api.permission:contacts.delete')->name('destroy');
});

// Auth routes (no auth required for login)
Route::prefix('v1/auth')->as('api.v1.auth.')->group(function () {
    Route::post('login', [LoginController::class, 'login'])->middleware('throttle:login')->name('login');
    Route::post('google', [GoogleAuthController::class, 'login'])->middleware('throttle:login')->name('google.login');
    Route::post('google/otp/setup', [GoogleAuthController::class, 'setup'])->middleware(['auth:sanctum', 'throttle:otp'])->name('google.otp.setup');
    Route::post('google/otp/confirm', [GoogleAuthController::class, 'confirm'])->middleware(['auth:sanctum', 'throttle:otp'])->name('google.otp.confirm');
    Route::post('register', [PublicAccountController::class, 'register'])->middleware('throttle:registration')->name('register');
    Route::get('registration', [RegistrationCapabilitiesController::class, 'show'])->middleware('throttle:registration')->name('registration');
    // Single-use bootstrap enrolment: the token is sent in the body, the secret
    // only comes back from the setup exchange, and the auth token only after a
    // verified code on an account allowed to hold a session.
    Route::post('two-factor/setup', [TwoFactorController::class, 'setupFromBootstrap'])->middleware('throttle:otp')->name('two-factor.setup');
    Route::post('two-factor/setup/confirm', [TwoFactorController::class, 'confirmFromBootstrap'])->middleware('throttle:otp')->name('two-factor.setup.confirm');
    Route::post('password/forgot', [PublicAccountController::class, 'forgotPassword'])->middleware('throttle:recovery')->name('password.forgot');
    Route::post('password/reset', [PublicAccountController::class, 'resetPassword'])->middleware('throttle:recovery')->name('password.reset');
    Route::post('otp/forgot', [PublicAccountController::class, 'forgotOtp'])->middleware('throttle:recovery')->name('otp.forgot');
    Route::post('otp/reset/setup', [PublicAccountController::class, 'setupOtpReset'])->middleware('throttle:recovery')->name('otp.reset.setup');
    Route::post('otp/reset/confirm', [PublicAccountController::class, 'confirmOtpReset'])->middleware('throttle:recovery')->name('otp.reset.confirm');
    Route::post('email/verification/confirm', [PublicAccountController::class, 'confirmEmail'])->middleware('throttle:recovery')->name('email-verification.confirm');
    Route::post('set-password', [PublicAccountController::class, 'setPassword'])->middleware('throttle:recovery')->name('password.set');
    Route::post('login/otp', [LoginController::class, 'loginOtp'])
        ->middleware(['auth:sanctum', 'locale', 'throttle:otp'])
        ->name('login.otp');
    Route::post('login/recovery-code', [PublicAccountController::class, 'recoveryCodeLogin'])
        ->middleware(['auth:sanctum', 'locale', 'throttle:otp'])
        ->name('login.recovery-code');
    Route::post('logout', [LogoutController::class, 'destroy'])
        ->middleware(['auth:sanctum', 'locale'])
        ->name('logout');

    Route::post('refresh', [RefreshController::class, 'refresh'])
        ->middleware(['auth:sanctum', 'locale', 'throttle:otp'])
        ->name('refresh');

    Route::post('login/otp/resend', [RefreshController::class, 'resendOtp'])
        ->middleware(['auth:sanctum', 'locale', 'throttle:otp'])
        ->name('login.otp.resend');
});

// Health check (no auth required — clients verify connectivity before sending credentials)
Route::prefix('v1')->as('api.v1.')->middleware('locale')->group(function () {
    Route::get('health', [HealthController::class, 'show'])->name('health');
});

// Read-only endpoints (auth required, no route permissions)
Route::prefix('v1')->as('api.v1.')->middleware(['auth:sanctum', 'locale'])->group(function () {
    // Perfil propio: roles y permisos del usuario autenticado (sin gate de permiso de ruta)
    Route::get('me', [MeController::class, 'show'])->name('me');
    Route::post('me/google', [MeGoogleIdentityController::class, 'store'])->name('me.google.store');
    Route::delete('me/google', [MeGoogleIdentityController::class, 'destroy'])->name('me.google.destroy');
    Route::patch('me/profile', [MeAccountController::class, 'updateProfile'])->name('me.profile.update');
    Route::put('me/password', [MeAccountController::class, 'updatePassword'])->name('me.password.update');
    Route::delete('me', [MeAccountController::class, 'destroy'])->name('me.destroy');
    Route::post('me/email-verification', [MeAccountController::class, 'sendVerification'])->middleware('throttle:recovery')->name('me.email-verification.store');
    Route::post('me/security-confirmations', [MeAccountController::class, 'confirmSecurity'])->middleware('throttle:recovery')->name('me.security-confirmations.store');
    Route::get('me/two-factor', [TwoFactorController::class, 'show'])->name('me.two-factor.show');
    Route::post('me/two-factor/setup', [TwoFactorController::class, 'setup'])->middleware('throttle:otp')->name('me.two-factor.setup');
    Route::post('me/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:otp')->name('me.two-factor.confirm');
    Route::post('me/two-factor/reset', [TwoFactorController::class, 'reset'])->middleware('throttle:otp')->name('me.two-factor.reset');
    Route::post('me/two-factor/reset/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:otp')->name('me.two-factor.reset.confirm');
    Route::get('me/two-factor/recovery-codes', [TwoFactorController::class, 'recoveryCodes'])->name('me.two-factor.recovery-codes.index');
    Route::post('me/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->middleware('throttle:otp')->name('me.two-factor.recovery-codes.store');
    Route::delete('me/two-factor', [TwoFactorController::class, 'destroy'])->name('me.two-factor.destroy');

    Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('icons', [IconController::class, 'index'])->name('icons.index');

    Route::get('products', [ProductController::class, 'index'])->name('products.index');

    // Product search endpoints for mobile app
    Route::get('products/search', [ProductSearchController::class, 'search'])->name('products.search');
    Route::get('products/recent', [ProductSearchController::class, 'recent'])->name('products.recent');

});

Route::prefix('v1/assistant')->as('api.v1.assistant.')->middleware(['auth:sanctum', 'locale'])->group(function () {
    Route::get('conversations', [AssistantConversationController::class, 'index'])->name('conversations.index');
    Route::post('conversations', [AssistantConversationController::class, 'store'])->name('conversations.store');
    Route::get('conversations/{conversation}', [AssistantConversationController::class, 'show'])->name('conversations.show');
    Route::delete('conversations/{conversation}', [AssistantConversationController::class, 'destroy'])->name('conversations.destroy');
    Route::get('conversations/{conversation}/messages', [AssistantMessageController::class, 'index'])->name('messages.index');
    Route::post('conversations/{conversation}/messages', [AssistantMessageController::class, 'store'])->middleware('idempotency')->name('messages.store');
    Route::get('runs/{run}', [AssistantRunController::class, 'show'])->name('runs.show');
    Route::post('runs/{run}/cancel', [AssistantRunController::class, 'cancel'])->name('runs.cancel');
    Route::post('conversations/{conversation}/runs/{run}/recipe', [AssistantRunController::class, 'storeRecipe'])->middleware('idempotency')->name('runs.recipe.store');
    Route::get('proposals', [AssistantProposalController::class, 'index'])->name('proposals.index');
    Route::get('proposals/{proposal}', [AssistantProposalController::class, 'show'])->name('proposals.show');
    Route::post('proposals/{proposal}/accept', [AssistantProposalController::class, 'accept'])->middleware('idempotency')->name('proposals.accept');
    Route::post('proposals/{proposal}/reject', [AssistantProposalController::class, 'reject'])->middleware('idempotency')->name('proposals.reject');
});

Route::prefix('v1/admin')->as('api.v1.admin.')->middleware(['auth:sanctum', 'locale', 'api.permission'])->group(function () {
    Route::apiResource('users', AdminUserController::class)->except('update');
    Route::patch('users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::post('users/{user}/approve', [AdminGoogleApprovalController::class, 'approve'])->name('users.approve');
    Route::post('users/{user}/reject', [AdminGoogleApprovalController::class, 'reject'])->name('users.reject');
    Route::apiResource('roles', AdminRoleController::class)->except('update');
    Route::patch('roles/{role}', [AdminRoleController::class, 'update'])->name('roles.update');
    Route::get('permissions', [AdminRoleController::class, 'permissions'])->name('permissions.index');

    Route::get('ai-providers', [AdminAiProviderController::class, 'index'])->name('ai-providers.index');
    Route::post('ai-providers', [AdminAiProviderController::class, 'store'])->name('ai-providers.store');
    Route::post('ai-providers/test-config', [AdminAiProviderController::class, 'testConfig'])->name('ai-providers.test-config');
    Route::get('ai-providers/{provider}', [AdminAiProviderController::class, 'show'])->name('ai-providers.show');
    Route::patch('ai-providers/{provider}', [AdminAiProviderController::class, 'update'])->name('ai-providers.update');
    Route::delete('ai-providers/{provider}', [AdminAiProviderController::class, 'destroy'])->name('ai-providers.destroy');
    Route::post('ai-providers/{provider}/test', [AdminAiProviderController::class, 'test'])->name('ai-providers.test');
    Route::post('ai-providers/{provider}/default', [AdminAiProviderController::class, 'markDefault'])->name('ai-providers.default');
    Route::get('ai-modules', [AdminAiProviderController::class, 'modules'])->name('ai-modules.index');
    Route::get('ai-prompts', [AdminAiProviderController::class, 'prompts'])->name('ai-prompts.index');
    Route::put('ai-prompts/{module}', [AdminAiProviderController::class, 'updatePrompt'])->name('ai-prompts.update');
    Route::put('ai-settings', [AdminAiProviderController::class, 'updateSettings'])->name('ai-settings.update');
    Route::get('ai-usage', [AdminAiUsageController::class, 'index'])->name('ai-usage.index');

    // Catálogo models.dev
    Route::get('catalog/providers', [ApiCatalogController::class, 'searchProviders'])->name('catalog.providers');
    Route::get('catalog/models', [ApiCatalogController::class, 'searchModels'])->name('catalog.models');
    Route::post('catalog/prefill', [ApiCatalogController::class, 'prefill'])->name('catalog.prefill');

    Route::get('translations', [AdminTranslationController::class, 'index'])->name('translations.index');
    Route::post('translations', [AdminTranslationController::class, 'store'])->name('translations.store');
    Route::post('translations/publish', [AdminTranslationController::class, 'publish'])->name('translations.publish');
    Route::post('translations/generate', [AdminTranslationController::class, 'generate'])->middleware('idempotency:optional')->name('translations.generate');
    Route::patch('translations/{translation}', [AdminTranslationController::class, 'update'])->name('translations.update');
    Route::delete('translations/{translation}', [AdminTranslationController::class, 'destroy'])->name('translations.destroy');

    Route::get('products/pending', [AdminProductImageController::class, 'pending'])->name('products.pending.index');
    Route::post('products/{product}/generate-images', [AdminProductImageController::class, 'generate'])->middleware('idempotency')->name('products.images.generate');
    Route::get('product-image-runs/{run}', [AdminProductImageController::class, 'showRun'])->name('product-image-runs.show');
    Route::post('images/{image}/approve', [AdminProductImageController::class, 'approve'])->middleware('idempotency')->name('images.approve');
});

// === Proveedores IA personales ===
Route::prefix('v1/me/ai-providers')->as('api.v1.me.ai-providers.')->middleware(['auth:sanctum', 'locale'])->group(function () {
    Route::get('/', [UserAiProviderController::class, 'index'])->name('index');
    Route::post('/', [UserAiProviderController::class, 'store'])->name('store');
    Route::post('/test-config', [UserAiProviderController::class, 'testConfig'])->name('test-config');
    Route::put('/{provider}', [UserAiProviderController::class, 'update'])->name('update');
    Route::delete('/{provider}', [UserAiProviderController::class, 'destroy'])->name('destroy');
    Route::post('/{provider}/test', [UserAiProviderController::class, 'test'])->name('test');
    Route::post('/{provider}/default', [UserAiProviderController::class, 'markDefault'])->name('default');
});

Route::prefix('v1')->as('api.v1.')->middleware(['auth:sanctum', 'locale'])->group(function () {
    Route::get('households/invitations', [HouseholdInvitationController::class, 'index'])->name('households.invitations.index');
    Route::get('households/configuration', [HouseholdConfigurationController::class, 'show'])->name('households.configuration.show');
    Route::post('households/accept', [HouseholdController::class, 'acceptInvitation'])->name('households.accept');
    Route::post('households/join', [HouseholdController::class, 'join'])->middleware('throttle:10,1')->name('households.join');
    Route::post('households/invitations/{invitation}/accept', [HouseholdController::class, 'acceptFromList'])->name('households.invitations.accept');
    Route::delete('households/invitations/{invitation}', [HouseholdController::class, 'cancelInvitation'])->name('households.invitations.cancel');
});

// === Cookbook personal (fuera de household context) ===
Route::prefix('v1/recipes')->as('api.v1.recipes.')->middleware(['auth:sanctum', 'locale', 'api.permission', 'entitlement:recipes'])->group(function () {
    Route::get('/', [RecipeController::class, 'index'])->name('index');
    Route::post('/', [RecipeController::class, 'store'])->middleware('idempotency:optional')->name('store');

    // Importación (antes de las rutas con {recipe})
    Route::post('import/json-ld', [RecipeImportController::class, 'previewJsonLd'])->middleware('idempotency:optional')->name('import.json-ld');
    Route::post('import/cooklang', [RecipeImportController::class, 'previewCooklang'])->middleware('idempotency:optional')->name('import.cooklang');
    Route::post('import/review', [RecipeImportController::class, 'review'])->middleware('idempotency:optional')->name('import.review');
    Route::post('ai-generate', [RecipeAiController::class, 'generate'])->middleware('idempotency:optional')->name('ai-generate');

    Route::get('collections', [RecipeCollectionController::class, 'index'])->name('collections.index');
    Route::post('collections', [RecipeCollectionController::class, 'store'])->name('collections.store');
    Route::put('collections/{recipeCollection}', [RecipeCollectionController::class, 'update'])->name('collections.update');
    Route::delete('collections/{recipeCollection}', [RecipeCollectionController::class, 'destroy'])->name('collections.destroy');

    Route::get('{recipe}', [RecipeController::class, 'show'])->name('show');
    Route::put('{recipe}', [RecipeController::class, 'update'])->name('update');
    Route::delete('{recipe}', [RecipeController::class, 'destroy'])->name('destroy');
    Route::post('{recipe}/fork', [ForkRecipeController::class, 'store'])->name('fork');
    Route::get('{recipe}/image', [RecipeImageController::class, 'show'])->name('image');
    Route::post('{recipe}/image', [RecipeImageController::class, 'store'])->name('image.store');
    Route::delete('{recipe}/image', [RecipeImageController::class, 'destroy'])->name('image.destroy');
    Route::get('{recipe}/steps/{step}/image', [RecipeImageController::class, 'show'])->name('steps.image');
    Route::post('{recipe}/steps/{step}/image', [RecipeImageController::class, 'storeStep'])->name('steps.image.store');
    Route::delete('{recipe}/steps/{step}/image', [RecipeImageController::class, 'destroyStep'])->name('steps.image.destroy');
    Route::get('{recipe}/export/cooklang', [RecipeExportController::class, 'cooklang'])->name('export.cooklang');
});

// Step images per-image endpoints. Kept outside the group above because their
// route names need an explicit permission name (the generic group middleware
// resolves permissions from the route name, which has no seeded entry for
// per-image routes).
Route::prefix('v1/recipes')->as('api.v1.recipes.')->middleware(['auth:sanctum', 'locale', 'entitlement:recipes'])->group(function () {
    Route::get('{recipe}/steps/{step}/images/{image}', [RecipeImageController::class, 'showStepImage'])
        ->middleware('api.permission:recipes.show')
        ->name('steps.images.show');
    Route::delete('{recipe}/steps/{step}/images/{image}', [RecipeImageController::class, 'destroyStepImage'])
        ->middleware('api.permission:recipes.update')
        ->name('steps.images.destroy');
});

Route::prefix('v1')->as('api.v1.')->middleware(['auth:sanctum', 'locale', 'api.permission'])->group(function () {
    // === Sincronización offline ===
    // Un solo delta con cursor opaco. El permiso `sync.changes` cubre los tres
    // dominios porque el feed mezcla listas, economía y hogares en una página.
    Route::get('sync/changes', [SyncController::class, 'changes'])->name('sync.changes');
    // El lote re-ejecuta otras rutas, así que sólo alcanza los nombres de ruta
    // que la allowlist `sync.push.allowed_routes` enumera. El `idempotency` del
    // lote hace que un reintento idéntico reproduzca la respuesta en vez de
    // re-ejecutar.
    Route::post('sync/push', [SyncPushController::class, 'store'])->middleware('idempotency')->name('sync.push');

    Route::post('categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::put('categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

    Route::post('products', [ProductController::class, 'store'])->name('products.store');
    Route::put('products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::post('products/quick-create', [ProductSearchController::class, 'quickCreate'])->name('products.quick-create');
    Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    // Productos personales
    Route::get('personal-products', [PersonalProductController::class, 'index'])->name('personal-products.index');
    Route::post('personal-products', [PersonalProductController::class, 'store'])->name('personal-products.store');

    // Listas privadas del usuario
    // The write routes carry the mandatory `idempotency` middleware: an offline
    // client retries a queued write after a lost response, and the replay must
    // return the first resource instead of creating a second one. The read
    // routes keep the plain resource registration.
    Route::apiResource('lists', PersonalShoppingListController::class)->only('index', 'show');
    Route::post('lists', [PersonalShoppingListController::class, 'store'])->middleware('idempotency')->name('lists.store');
    Route::match(['put', 'patch'], 'lists/{list}', [PersonalShoppingListController::class, 'update'])->middleware('idempotency')->name('lists.update');
    Route::delete('lists/{list}', [PersonalShoppingListController::class, 'destroy'])->middleware('idempotency')->name('lists.destroy');
    Route::post('lists/{list}/items/quick-create', [ListItemController::class, 'quickCreate'])->middleware('idempotency')->name('lists.items.quick-create');
    Route::post('lists/{list}/items', [ListItemController::class, 'store'])->middleware('idempotency')->name('lists.items.store');
    Route::put('lists/{list}/items/{item}', [ListItemController::class, 'update'])->middleware(['idempotency', 'not-stale'])->name('lists.items.update');
    Route::delete('lists/{list}/items/{item}', [ListItemController::class, 'destroy'])->middleware(['idempotency', 'not-stale'])->name('lists.items.destroy');
    Route::get('lists/{list}/items/{item}/image', [ListItemController::class, 'image'])->name('lists.items.image');
    Route::get('lists/{list}/cover', [PersonalShoppingListController::class, 'cover'])->name('lists.cover');

    // === Households ===
    Route::get('households', [HouseholdController::class, 'index'])->name('households.index');
    Route::post('households', [HouseholdController::class, 'store'])->name('households.store');
    Route::get('households/{household}', [HouseholdController::class, 'show'])->name('households.show');
    Route::put('households/{household}', [HouseholdController::class, 'update'])->name('households.update');
    Route::put('households/{household}/settings', [HouseholdController::class, 'update'])->name('households.settings.update');
    Route::get('households/{household}/settings', [HouseholdController::class, 'settings'])->name('households.settings.show');
    Route::delete('households/{household}', [HouseholdController::class, 'destroy'])->name('households.destroy');
    Route::post('households/{household}/leave', [HouseholdController::class, 'leave'])->name('households.leave');
    Route::post('households/{household}/invite', [HouseholdController::class, 'invite'])->name('households.invite');
    Route::post('households/{household}/invitations/{invitation}/resend', [HouseholdController::class, 'resendInvitation'])->name('households.invitations.resend');
    Route::patch('households/{household}/members/{member}/permissions', HouseholdMemberPermissionController::class)->name('households.members.permissions');
    Route::post('households/{household}/ownership/transfer', HouseholdOwnershipController::class)->name('households.ownership.transfer');
    Route::delete('households/{household}/members/{member}', [HouseholdController::class, 'removeMember'])->name('households.remove');
    Route::post('households/{household}/members/{member}/link-contact', [HouseholdController::class, 'linkMemberContact'])->name('households.members.link-contact');
    Route::get('households/{household}/invite-links', [HouseholdController::class, 'inviteLinks'])->name('households.invite-links.index');
    Route::post('households/{household}/invite-links', [HouseholdController::class, 'storeInviteLink'])->name('households.invite-links.store');
    Route::delete('households/{household}/invite-links/{link}', [HouseholdController::class, 'destroyInviteLink'])->name('households.invite-links.destroy');
    Route::post('households/switch/{household}', [HouseholdController::class, 'switchActive'])->name('households.switch');
    Route::get('households/{household}/dashboard', [HouseholdDashboardController::class, 'show'])->name('households.dashboard');

    // === Recursos anidadas bajo household ===
    Route::prefix('households/{household}')->as('households.')->group(function () {

        // Household image
        Route::get('image', [HouseholdController::class, 'image'])->name('image');
        Route::get('stores', [StoreController::class, 'index'])->name('stores.index');

        // Lists (requires shopping_lists module enabled)
        Route::middleware('module:shopping_lists')->group(function () {
            Route::get('lists', [ShoppingListController::class, 'index'])->name('lists.index');
            Route::post('lists', [ShoppingListController::class, 'store'])->middleware('idempotency')->name('lists.store');
            Route::get('lists/{list}', [ShoppingListController::class, 'show'])->scopeBindings()->name('lists.show');
            Route::put('lists/{list}', [ShoppingListController::class, 'update'])->middleware('idempotency')->scopeBindings()->name('lists.update');
            Route::delete('lists/{list}', [ShoppingListController::class, 'destroy'])->middleware('idempotency')->scopeBindings()->name('lists.destroy');

            // List Items
            Route::post('lists/{list}/items/quick-create', [ListItemController::class, 'quickCreate'])->middleware('idempotency')->scopeBindings()->name('lists.items.quick-create');
            Route::post('lists/{list}/items', [ListItemController::class, 'store'])->middleware('idempotency')->name('lists.items.store');
            Route::put('lists/{list}/items/{item}', [ListItemController::class, 'update'])->middleware(['idempotency', 'not-stale'])->name('lists.items.update');
            Route::delete('lists/{list}/items/{item}', [ListItemController::class, 'destroy'])->middleware(['idempotency', 'not-stale'])->name('lists.items.destroy');
            Route::get('lists/{list}/items/{item}/image', [ListItemController::class, 'image'])->name('lists.items.image');
            Route::get('lists/{list}/cover', [ShoppingListController::class, 'cover'])->scopeBindings()->name('lists.cover');
        });

        // Household shared recipes (requires recipes module enabled)
        Route::middleware(['module:recipes', 'entitlement:recipes'])->group(function () {
            Route::get('recipes', [HouseholdRecipeController::class, 'index'])->name('recipes.index');
            Route::post('recipes/{recipe}/share', [HouseholdRecipeController::class, 'share'])->name('recipes.share');
            Route::delete('recipes/{recipe}/share', [HouseholdRecipeController::class, 'unshare'])->name('recipes.unshare');
            Route::post('recipes/{recipe}/add-to-list/{list}', [RecipeShoppingListController::class, 'store'])->name('recipes.add-to-list');
        });

        // Household AI settings policy + prompts
        Route::get('ai-settings', [HouseholdAiSettingsController::class, 'show'])->name('ai-settings.show');
        Route::put('ai-settings', [HouseholdAiSettingsController::class, 'update'])->name('ai-settings.update');

        // AI Providers
        Route::prefix('ai-providers')->as('ai-providers.')->group(function () {
            Route::get('/', [AiProviderController::class, 'index'])->name('index');
            Route::post('/', [AiProviderController::class, 'store'])->name('store');
            Route::post('/test-config', [AiProviderController::class, 'testConfig'])->name('test-config');
            Route::put('/module-config', [AiProviderController::class, 'updateModuleConfig'])->name('module-config');
            Route::get('/{provider}', [AiProviderController::class, 'show'])->name('show');
            Route::put('/{provider}', [AiProviderController::class, 'update'])->name('update');
            Route::delete('/{provider}', [AiProviderController::class, 'destroy'])->name('destroy');
            Route::post('/{provider}/test', [AiProviderController::class, 'test'])->name('test');
            Route::post('/{provider}/default', [AiProviderController::class, 'markDefault'])->name('default');
        });
    });
});

// === Economía: cuenta privada del usuario (fuera del contexto household) ===
// Cada endpoint lleva un nombre de ruta ÚNICO cuyo route_name (sin prefijo
// api.v1.) coincide con un Permission del seeder, como exige api.permission.
Route::prefix('v1/economy')->as('api.v1.economy.')->middleware(['auth:sanctum', 'locale', 'api.permission'])->group(function () {
    Route::get('categories', [EconomyCategoryController::class, 'index'])->name('categories.index');
    Route::get('crypto-assets', [CryptoAssetController::class, 'index'])->name('crypto-assets.index');
});

Route::prefix('v1/economy/me')->as('api.v1.economy.me.')->middleware(['auth:sanctum', 'locale', 'api.permission'])->group(function () {
    Route::get('overview', [EconomyOverviewController::class, 'personal'])->name('overview');
    Route::get('accounts', [EconomicAccountController::class, 'index'])->name('accounts.index');
    Route::post('accounts', [EconomicAccountController::class, 'store'])->name('accounts.store');
    Route::get('accounts/{account}', [EconomicAccountController::class, 'show'])->name('accounts.show');
    Route::match(['put', 'patch'], 'accounts/{account}', [EconomicAccountController::class, 'update'])->name('accounts.update');
    Route::delete('accounts/{account}', [EconomicAccountController::class, 'destroy'])->name('accounts.destroy');
    Route::post('accounts/{account}/archive', [EconomicAccountController::class, 'archive'])->name('accounts.archive');

    Route::get('payment-methods', [PaymentMethodController::class, 'index'])->name('payment-methods.index');
    Route::post('payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::match(['put', 'patch'], 'payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::delete('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->name('payment-methods.destroy');

    Route::post('reimbursements/{transaction}/paid', [SettlementController::class, 'markPersonalReimbursementPaid'])->name('reimbursements.paid');

    Route::get('transactions', [EconomicTransactionController::class, 'personalIndex'])->name('transactions.index');
    Route::get('totals', [EconomicTransactionController::class, 'personalTotals'])->name('totals');
    Route::post('transactions', [EconomicTransactionController::class, 'store'])->middleware('idempotency')->name('transactions.store');
    Route::post('transactions/{transaction}/attachments', [EconomicTransactionAttachmentController::class, 'store'])->name('transactions.attachments.store');
    Route::delete('transactions/{transaction}/attachments/{attachment}', [EconomicTransactionAttachmentController::class, 'destroy'])->name('transactions.attachments.destroy');
    Route::get('transactions/{transaction}', [EconomicTransactionController::class, 'show'])->name('transactions.show');
    Route::put('transactions/{transaction}', [EconomicTransactionController::class, 'update'])->middleware(['idempotency', 'not-stale'])->name('transactions.update');
    Route::patch('transactions/{transaction}', [EconomicTransactionController::class, 'update'])->middleware(['idempotency', 'not-stale'])->name('transactions.patch');
    Route::delete('transactions/{transaction}', [EconomicTransactionController::class, 'destroy'])->middleware(['idempotency', 'not-stale'])->name('transactions.destroy');

    Route::post('documents', [EconomicDocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}', [EconomicDocumentController::class, 'show'])->name('documents.show');
    Route::get('documents/{document}/file', [EconomicDocumentController::class, 'file'])->name('documents.file');
    Route::delete('documents/{document}', [EconomicDocumentController::class, 'destroy'])->name('documents.destroy');

    Route::post('imports', [EconomicImportController::class, 'store'])->middleware('idempotency:optional')->name('imports.store');
    Route::get('imports/{import}', [EconomicImportController::class, 'show'])->name('imports.show');
    Route::post('imports/{import}/confirm', [EconomicImportController::class, 'confirm'])->middleware('idempotency')->name('imports.confirm');
    Route::post('imports/{import}/retry', [EconomicImportController::class, 'retry'])->middleware('idempotency')->name('imports.retry');
    Route::post('imports/{import}/reprocess', [EconomicImportController::class, 'reprocess'])->name('imports.reprocess');
    Route::post('imports/{import}/allow-ai', [EconomicImportController::class, 'allowAi'])->name('imports.allow-ai');
    Route::delete('imports/{import}', [EconomicImportController::class, 'discard'])->name('imports.destroy');
});

// === Economía de casa ===
Route::prefix('v1/households/{household}/economy')->as('api.v1.households.economy.')->middleware(['auth:sanctum', 'locale', 'api.permission', 'module:economy'])->group(function () {
    Route::get('overview', [EconomyOverviewController::class, 'household'])->name('overview');

    Route::get('accounts', [HouseholdEconomicAccountController::class, 'index'])->name('accounts.index');
    Route::post('accounts', [HouseholdEconomicAccountController::class, 'store'])->name('accounts.store');
    Route::get('accounts/{account}', [HouseholdEconomicAccountController::class, 'show'])->name('accounts.show');
    Route::match(['put', 'patch'], 'accounts/{account}', [HouseholdEconomicAccountController::class, 'update'])->name('accounts.update');
    Route::delete('accounts/{account}', [HouseholdEconomicAccountController::class, 'destroy'])->name('accounts.destroy');
    Route::post('accounts/{account}/archive', [HouseholdEconomicAccountController::class, 'archive'])->name('accounts.archive');

    Route::get('settle', [SettlementController::class, 'index'])->name('settle.index');
    Route::post('settle/close', [SettlementController::class, 'close'])->name('settle.close');
    Route::post('settle/payments/{payment}/paid', [SettlementController::class, 'markPaymentPaid'])->name('settle.payments.paid');
    Route::post('reimbursements/{transaction}/paid', [SettlementController::class, 'markReimbursementPaid'])->name('reimbursements.paid');
    Route::get('transactions', [EconomicTransactionController::class, 'index'])->name('transactions.index');
    Route::get('totals', [EconomicTransactionController::class, 'totals'])->name('totals');
    Route::post('transactions', [EconomicTransactionController::class, 'store'])->middleware('idempotency')->name('transactions.store');
    Route::post('transactions/{transaction}/attachments', [EconomicTransactionAttachmentController::class, 'store'])->name('transactions.attachments.store');
    Route::delete('transactions/{transaction}/attachments/{attachment}', [EconomicTransactionAttachmentController::class, 'destroy'])->name('transactions.attachments.destroy');
    Route::get('transactions/{transaction}', [EconomicTransactionController::class, 'show'])->name('transactions.show');
    Route::put('transactions/{transaction}', [EconomicTransactionController::class, 'update'])->middleware(['idempotency', 'not-stale'])->name('transactions.update');
    Route::patch('transactions/{transaction}', [EconomicTransactionController::class, 'update'])->middleware(['idempotency', 'not-stale'])->name('transactions.patch');
    Route::delete('transactions/{transaction}', [EconomicTransactionController::class, 'destroy'])->middleware(['idempotency', 'not-stale'])->name('transactions.destroy');

    Route::post('documents', [EconomicDocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}', [EconomicDocumentController::class, 'show'])->name('documents.show');
    Route::get('documents/{document}/file', [EconomicDocumentController::class, 'file'])->name('documents.file');
    Route::delete('documents/{document}', [EconomicDocumentController::class, 'destroy'])->name('documents.destroy');

    Route::post('imports', [EconomicImportController::class, 'store'])->middleware('idempotency:optional')->name('imports.store');
    Route::get('imports/{import}', [EconomicImportController::class, 'show'])->name('imports.show');
    Route::post('imports/{import}/confirm', [EconomicImportController::class, 'confirm'])->middleware('idempotency')->name('imports.confirm');
    Route::post('imports/{import}/retry', [EconomicImportController::class, 'retry'])->middleware('idempotency')->name('imports.retry');
    Route::post('imports/{import}/reprocess', [EconomicImportController::class, 'reprocess'])->name('imports.reprocess');
    Route::post('imports/{import}/allow-ai', [EconomicImportController::class, 'allowAi'])->name('imports.allow-ai');
    Route::delete('imports/{import}', [EconomicImportController::class, 'discard'])->name('imports.destroy');
});

// === Inventario y almacenamiento de casa ===
Route::prefix('v1/households/{household}/inventory')->as('api.v1.households.inventory.')->middleware(['auth:sanctum', 'locale', 'api.permission', 'module:inventory'])->group(function () {
    Route::get('locations', [InventoryLocationController::class, 'index'])->name('locations.index');
    Route::post('locations', [InventoryLocationController::class, 'store'])->name('locations.store');
    Route::get('locations/{location}', [InventoryLocationController::class, 'show'])->name('locations.show');
    Route::match(['put', 'patch'], 'locations/{location}', [InventoryLocationController::class, 'update'])->name('locations.update');
    Route::delete('locations/{location}', [InventoryLocationController::class, 'destroy'])->name('locations.destroy');
    Route::post('locations/{location}/move', [InventoryLocationController::class, 'move'])->name('locations.move');
    Route::get('locations/{location}/qr', [InventoryLocationController::class, 'qr'])->name('locations.qr');
    Route::post('locations/{location}/photo', [InventoryLocationController::class, 'storePhoto'])->name('locations.photo.store');
    Route::delete('locations/{location}/photo', [InventoryLocationController::class, 'destroyPhoto'])->name('locations.photo.destroy');
    Route::get('locations/{location}/photo', [InventoryLocationController::class, 'showPhoto'])->name('locations.photo.show');
    Route::post('move', [InventoryLocationController::class, 'assign'])->name('move');

    Route::get('items', [InventoryItemController::class, 'index'])->name('items.index');
    Route::post('items', [InventoryItemController::class, 'store'])->name('items.store');
    Route::get('items/{item}', [InventoryItemController::class, 'show'])->name('items.show');
    Route::match(['put', 'patch'], 'items/{item}', [InventoryItemController::class, 'update'])->name('items.update');
    Route::post('items/{item}/archive', [InventoryItemController::class, 'archive'])->name('items.archive');
    Route::post('items/{item}/move', [InventoryItemController::class, 'move'])->name('items.move');
    Route::post('items/{item}/individualize', [InventoryItemController::class, 'individualize'])->name('items.individualize');
    Route::post('items/{item}/stock', [InventoryItemController::class, 'stock'])->name('items.stock');
    Route::get('items/{item}/qr', [InventoryItemController::class, 'qr'])->name('items.qr');

    Route::post('items/{item}/warranties', [InventoryWarrantyController::class, 'store'])->name('items.warranties.store');
    Route::match(['put', 'patch'], 'items/{item}/warranties/{warranty}', [InventoryWarrantyController::class, 'update'])->name('items.warranties.update');
    Route::delete('items/{item}/warranties/{warranty}', [InventoryWarrantyController::class, 'destroy'])->name('items.warranties.destroy');

    Route::match(['put', 'patch', 'post'], 'items/{item}/restock-rule', [InventoryRestockRuleController::class, 'update'])->name('items.restock-rule.update');
    Route::delete('items/{item}/restock-rule', [InventoryRestockRuleController::class, 'destroy'])->name('items.restock-rule.destroy');

    Route::post('items/{item}/relations', [InventoryRelationController::class, 'store'])->name('items.relations.store');
    Route::delete('items/{item}/relations/{relation}', [InventoryRelationController::class, 'destroy'])->name('items.relations.destroy');

    Route::post('items/{item}/documents', [InventoryDocumentController::class, 'store'])->name('items.documents.store');
    Route::post('items/{item}/documents/link', [InventoryDocumentController::class, 'link'])->name('items.documents.link');
    Route::delete('documents/{document}', [InventoryDocumentController::class, 'destroy'])->name('documents.destroy');
    Route::get('documents/{document}/file', [InventoryDocumentController::class, 'file'])->name('documents.file');

    Route::post('items/{item}/photos', [InventoryPhotoController::class, 'store'])->name('items.photos.store');
    Route::delete('items/{item}/photos/{photo}', [InventoryPhotoController::class, 'destroy'])->name('items.photos.destroy');
    Route::post('items/{item}/photos/{photo}/primary', [InventoryPhotoController::class, 'primary'])->name('items.photos.primary');
    Route::get('photos/{photo}/file', [InventoryPhotoController::class, 'file'])->name('photos.file');

    Route::get('loans', [InventoryLoanController::class, 'index'])->name('loans.index');
    Route::post('loans', [InventoryLoanController::class, 'store'])->name('loans.store');
    Route::post('loans/{loan}/return', [InventoryLoanController::class, 'return'])->name('loans.return');

    Route::get('categories', [InventoryCategoryController::class, 'index'])->name('categories.index');

    Route::get('scan', [InventoryScanController::class, 'scan'])->name('scan');
    Route::get('units/{unit}/qr', [InventoryUnitController::class, 'qr'])->name('units.qr');
});

// === Tareas de la casa ===
Route::prefix('v1/households/{household}/tasks')->as('api.v1.households.tasks.')->middleware(['auth:sanctum', 'locale', 'module:tasks'])->group(function () {
    Route::get('/', [TasksTaskController::class, 'index'])->middleware('api.permission')->name('index');
    Route::get('calendar', [TasksTaskController::class, 'calendar'])->middleware('api.permission')->name('calendar');
    Route::post('/', [TasksTaskController::class, 'store'])->middleware('api.permission')->name('store');

    Route::get('routines', [TasksRoutineController::class, 'index'])->middleware('api.permission')->name('routines.index');
    Route::get('routines/{task}', [TasksRoutineController::class, 'show'])->middleware('api.permission')->name('routines.show');
    Route::post('routines/{task}/start', [TasksRoutineController::class, 'start'])->middleware('api.permission')->name('routines.start');
    Route::post('routines/{task}/pause', [TasksRoutineController::class, 'pause'])->middleware('api.permission')->name('routines.pause');
    Route::post('routines/{task}/resume', [TasksRoutineController::class, 'resume'])->middleware('api.permission')->name('routines.resume');
    Route::post('routines/{task}/finish', [TasksRoutineController::class, 'finish'])->middleware('api.permission')->name('routines.finish');
    Route::post('routines/{task}/archive', [TasksRoutineController::class, 'archive'])->middleware('api.permission')->name('routines.archive');
    Route::post('routines/{task}/duplicate', [TasksRoutineController::class, 'duplicate'])->middleware('api.permission')->name('routines.duplicate');
    Route::post('routines/{task}/steps/{step}/complete', [TasksRoutineController::class, 'completeStep'])->middleware('api.permission:households.tasks.executions.complete')->name('routines.steps.complete');

    Route::get('maintenance', [TasksMaintenanceController::class, 'index'])->middleware('api.permission')->name('maintenance.index');
    Route::get('family', [TasksFamilyController::class, 'index'])->middleware('api.permission')->name('family.index');
    Route::get('history', [TasksHistoryController::class, 'index'])->middleware('api.permission')->name('history.index');
    Route::get('history/{occurrence}', [TasksHistoryController::class, 'show'])->middleware('api.permission')->name('history.show');

    Route::get('templates', [TasksTemplateController::class, 'index'])->middleware('api.permission')->name('templates.index');
    Route::post('templates', [TasksTemplateController::class, 'store'])->middleware('api.permission')->name('templates.store');
    Route::get('templates/{template}', [TasksTemplateController::class, 'show'])->middleware('api.permission')->name('templates.show');
    Route::match(['put', 'patch'], 'templates/{template}', [TasksTemplateController::class, 'update'])->middleware('api.permission')->name('templates.update');
    Route::delete('templates/{template}', [TasksTemplateController::class, 'destroy'])->middleware('api.permission')->name('templates.destroy');
    Route::get('templates/{template}/preview', [TasksTemplateController::class, 'preview'])->middleware('api.permission')->name('templates.preview');
    Route::post('templates/{template}/use', [TasksTemplateController::class, 'use'])->middleware('api.permission')->name('templates.use');

    Route::get('executions/{task}', [TasksExecutionController::class, 'show'])->middleware('api.permission')->name('executions.show');
    Route::post('executions/{task}/start', [TasksExecutionController::class, 'start'])->middleware('api.permission')->name('executions.start');
    Route::post('executions/{task}/pause', [TasksExecutionController::class, 'pause'])->middleware('api.permission')->name('executions.pause');
    Route::post('executions/{task}/resume', [TasksExecutionController::class, 'resume'])->middleware('api.permission')->name('executions.resume');
    Route::post('executions/{task}/complete', [TasksExecutionController::class, 'complete'])->middleware('api.permission')->name('executions.complete');
    Route::post('executions/{task}/progress', [TasksExecutionController::class, 'updateProgress'])->middleware('api.permission:households.tasks.executions.complete')->name('executions.progress');
    Route::post('executions/{task}/steps/{step}', [TasksExecutionController::class, 'updateStep'])->middleware('api.permission:households.tasks.executions.complete')->name('executions.steps.update');
    Route::post('executions/{task}/photos', [TasksExecutionController::class, 'uploadPhoto'])->middleware('api.permission:households.tasks.executions.complete')->name('executions.photos.store');
    Route::delete('executions/{task}/photos/{photo}', [TasksExecutionController::class, 'destroyPhoto'])->middleware('api.permission:households.tasks.executions.complete')->name('executions.photos.destroy');
    Route::get('executions/{task}/photos/{photo}', [TasksExecutionController::class, 'photo'])->middleware('api.permission:households.tasks.executions.show')->name('executions.photos.file');
    Route::get('executions/{task}/finalize', [TasksExecutionController::class, 'finalizeShow'])->middleware('api.permission:households.tasks.executions.finalize')->name('executions.finalize.show');
    Route::post('executions/{task}/finalize', [TasksExecutionController::class, 'finalize'])->middleware('api.permission')->name('executions.finalize');

    Route::get('incidents', [TasksIncidentController::class, 'index'])->middleware('api.permission')->name('incidents.index');
    Route::post('incidents', [TasksIncidentController::class, 'store'])->middleware('api.permission')->name('incidents.store');
    Route::get('incidents/{incident}', [TasksIncidentController::class, 'show'])->middleware('api.permission')->name('incidents.show');
    Route::match(['put', 'patch'], 'incidents/{incident}', [TasksIncidentController::class, 'update'])->middleware('api.permission')->name('incidents.update');
    Route::post('incidents/{incident}/resolve', [TasksIncidentController::class, 'resolve'])->middleware('api.permission')->name('incidents.resolve');
    Route::delete('incidents/{incident}', [TasksIncidentController::class, 'destroy'])->middleware('api.permission')->name('incidents.destroy');
    Route::post('incidents/{incident}/comments', [TasksCommentController::class, 'storeForIncident'])->middleware('api.permission:households.tasks.comments.store')->name('incidents.comments.store');
    Route::post('incidents/{incident}/photos', [TasksIncidentController::class, 'storePhoto'])->middleware('api.permission:households.tasks.incidents.update')->name('incidents.photos.store');
    Route::delete('incidents/{incident}/photos/{photo}', [TasksIncidentController::class, 'destroyPhoto'])->middleware('api.permission:households.tasks.incidents.update')->name('incidents.photos.destroy');
    Route::get('incidents/{incident}/photos/{photo}', [TasksIncidentController::class, 'photo'])->middleware('api.permission:households.tasks.incidents.show')->name('incidents.photos.file');
    Route::post('incidents/{incident}/tasks', [TasksIncidentController::class, 'linkTask'])->middleware('api.permission:households.tasks.incidents.update')->name('incidents.tasks.store');
    Route::delete('incidents/{incident}/tasks/{task}', [TasksIncidentController::class, 'unlinkTask'])->middleware('api.permission:households.tasks.incidents.update')->name('incidents.tasks.destroy');

    Route::get('documents/{document}', [TasksTaskController::class, 'document'])->middleware('api.permission:households.tasks.show')->name('documents.file');

    Route::get('{task}', [TasksTaskController::class, 'show'])->middleware('api.permission')->name('show');
    Route::match(['put', 'patch'], '{task}', [TasksTaskController::class, 'update'])->middleware('api.permission')->name('update');
    Route::delete('{task}', [TasksTaskController::class, 'destroy'])->middleware('api.permission')->name('destroy');
    Route::post('{task}/complete', [TasksTaskController::class, 'complete'])->middleware('api.permission')->name('complete');
    Route::post('{task}/start', [TasksTaskController::class, 'start'])->middleware('api.permission')->name('start');
    Route::post('{task}/pause', [TasksTaskController::class, 'pause'])->middleware('api.permission')->name('pause');
    Route::post('{task}/resume', [TasksTaskController::class, 'resume'])->middleware('api.permission')->name('resume');
    Route::post('{task}/archive', [TasksTaskController::class, 'archive'])->middleware('api.permission')->name('archive');
    Route::post('{task}/duplicate', [TasksTaskController::class, 'duplicate'])->middleware('api.permission')->name('duplicate');
    Route::post('{task}/reschedule', [TasksTaskController::class, 'reschedule'])->middleware('api.permission')->name('reschedule');
    Route::post('{task}/reassign', [TasksTaskController::class, 'reassign'])->middleware('api.permission')->name('reassign');
    Route::put('{task}/rotation', [TasksTaskController::class, 'updateRotation'])->middleware('api.permission')->name('rotations.update');
    Route::post('{task}/comments', [TasksCommentController::class, 'storeForTask'])->middleware('api.permission')->name('comments.store');
});

// === Job Monitoring (workers de cola) ===
// Los nombres api.v1.jobs-monitor.* resuelven los permisos web jobs-monitor.*
// (directamente o vía los alias de ApiPermissionsMiddleware).
Route::prefix('v1/jobs-monitor')->as('api.v1.jobs-monitor.')->middleware(['auth:sanctum', 'locale', 'api.permission'])->group(function () {
    Route::get('/', [JobMonitoringController::class, 'index'])->name('index');
    Route::get('jobs', [JobMonitoringController::class, 'index'])->name('jobs');
    Route::get('jobs/{id}', [JobMonitoringController::class, 'show'])->name('show');
    Route::post('jobs/{id}/retry', [JobMonitoringController::class, 'retry'])->name('retry');
    Route::get('statistics', [JobMonitoringController::class, 'statistics'])->name('statistics');
    Route::get('queue-depth', [JobMonitoringController::class, 'queueDepth'])->name('queue-depth');
    Route::get('failed', [JobMonitoringController::class, 'failedJobs'])->name('failed');
    Route::get('tags/{tag}', [JobMonitoringController::class, 'jobsByTag'])->name('jobs-by-tag');
});
