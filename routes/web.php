<?php

use App\Enums\RegistrationChannel;
use App\Http\Controllers\Admin\AdminAiProviderController;
use App\Http\Controllers\Admin\AdminCategoryController;
use App\Http\Controllers\Admin\AdminPersonalProductController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\AdminTranslationController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\GoogleApprovalController;
use App\Http\Controllers\Admin\RegistrationController;
use App\Http\Controllers\Admin\RegistrationSettingsController;
use App\Http\Controllers\HouseholdMemberPermissionController;
use App\Http\Controllers\HouseholdOwnershipController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InviteLinkController;
use App\Http\Controllers\ProductSearchController;
use App\Http\Controllers\Web\Admin\InventoryCategoryController as AdminInventoryCategoryController;
use App\Http\Controllers\Web\AiProviderController;
use App\Http\Controllers\Web\AiUsageController;
use App\Http\Controllers\Web\AssistantController;
use App\Http\Controllers\Web\CatalogController;
use App\Http\Controllers\Web\CategoryController;
use App\Http\Controllers\Web\ContactController;
use App\Http\Controllers\Web\ContactDuplicateController;
use App\Http\Controllers\Web\ContactLabelController;
use App\Http\Controllers\Web\ContactSourceController;
use App\Http\Controllers\Web\EconomicAccountController;
use App\Http\Controllers\Web\EconomicDocumentController;
use App\Http\Controllers\Web\EconomicImportController;
use App\Http\Controllers\Web\EconomicTransactionAttachmentController;
use App\Http\Controllers\Web\EconomicTransactionController;
use App\Http\Controllers\Web\ForkRecipeController;
use App\Http\Controllers\Web\GoogleContactsOAuthCallbackController;
use App\Http\Controllers\Web\GoogleContactSourceController;
use App\Http\Controllers\Web\HouseholdController;
use App\Http\Controllers\Web\HouseholdEconomicAccountController;
use App\Http\Controllers\Web\HouseholdJoinController;
use App\Http\Controllers\Web\HouseholdRecipeController;
use App\Http\Controllers\Web\ImageController;
use App\Http\Controllers\Web\Inventory\DocumentController as InventoryDocumentController;
use App\Http\Controllers\Web\Inventory\InventoryController;
use App\Http\Controllers\Web\Inventory\ItemController as InventoryItemController;
use App\Http\Controllers\Web\Inventory\LoanController as InventoryLoanController;
use App\Http\Controllers\Web\Inventory\LocationController as InventoryLocationController;
use App\Http\Controllers\Web\Inventory\PhotoController as InventoryPhotoController;
use App\Http\Controllers\Web\Inventory\QrController as InventoryQrController;
use App\Http\Controllers\Web\Inventory\RelationController as InventoryRelationController;
use App\Http\Controllers\Web\Inventory\RestockRuleController as InventoryRestockRuleController;
use App\Http\Controllers\Web\Inventory\WarrantyController as InventoryWarrantyController;
use App\Http\Controllers\Web\JobMonitoringController;
use App\Http\Controllers\Web\ListItemController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\PaymentMethodController;
use App\Http\Controllers\Web\PersonalEconomyOverviewController;
use App\Http\Controllers\Web\PersonalProductController;
use App\Http\Controllers\Web\PersonalShoppingListController;
use App\Http\Controllers\Web\ProductController;
use App\Http\Controllers\Web\ProductSearchController as WebProductSearchController;
use App\Http\Controllers\Web\RecipeAiController;
use App\Http\Controllers\Web\RecipeCollectionController;
use App\Http\Controllers\Web\RecipeController;
use App\Http\Controllers\Web\RecipeExportController;
use App\Http\Controllers\Web\RecipeImportController;
use App\Http\Controllers\Web\RecipeShoppingListController;
use App\Http\Controllers\Web\SettlementController;
use App\Http\Controllers\Web\ShoppingListController;
use App\Http\Controllers\Web\Tasks\CommentController as TasksCommentController;
use App\Http\Controllers\Web\Tasks\ExecutionController as TasksExecutionController;
use App\Http\Controllers\Web\Tasks\FamilyController as TasksFamilyController;
use App\Http\Controllers\Web\Tasks\HistoryController as TasksHistoryController;
use App\Http\Controllers\Web\Tasks\IncidentController as TasksIncidentController;
use App\Http\Controllers\Web\Tasks\MaintenanceController as TasksMaintenanceController;
use App\Http\Controllers\Web\Tasks\RoutineController as TasksRoutineController;
use App\Http\Controllers\Web\Tasks\TaskController as TasksTaskController;
use App\Http\Controllers\Web\Tasks\TemplateController as TasksTemplateController;
use App\Http\Middleware\EnsureRegistrationInvitationsEnabled;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    /**
     * Redirect the user to the dashboard.
     */
    return redirect()->route('dashboard');
})->name('home');

// === Enlaces de invitación públicos (registro vía enlace reutilizable) ===
//
// Contrato del enlace permanente: la página pide SÓLO el correo, el correo
// enviado prueba la dirección y la página firmada de confirmación es la que
// recoge nombre y contraseña. Ningún enlace de email abre sesión: nace al
// confirmar el OTP, o cuando vuelve Google. La política de invitaciones
// (`InvitationPolicy::Disabled` → 404) cubre las seis rutas por igual.
Route::middleware(EnsureRegistrationInvitationsEnabled::class.':'.RegistrationChannel::HouseholdInvitation->value)->group(function (): void {
    Route::get('invite/{token}', [InviteLinkController::class, 'show'])->name('invite-links.show');
    Route::post('invite/{token}', [InviteLinkController::class, 'store'])->middleware('throttle:registration')->name('invite-links.store');
    // The mailed confirmation. The signature (validated by the form request, so
    // the refusal carries the flow's own message) binds the link AND the
    // address, and it never creates a session.
    Route::get('invite/{token}/confirm', [InviteLinkController::class, 'showConfirmation'])->middleware('guest')->name('invite-links.confirm.show');
    Route::post('invite/{token}/confirm', [InviteLinkController::class, 'confirm'])->middleware(['guest', 'throttle:registration'])->name('invite-links.confirm.store');
    // Google branch: the start route records the pending link in the session,
    // because Google's redirect carries no signature of its own.
    Route::get('invite/{token}/google', [InviteLinkController::class, 'googleRedirect'])->middleware(['guest', 'throttle:10,1'])->name('invite-links.google.redirect');
    Route::get('invite/{token}/google/callback', [InviteLinkController::class, 'googleCallback'])->middleware('guest')->name('invite-links.google.callback');
});

// Google Contacts OAuth callback for the mobile handshake (stateless: the
// one-time state in cache carries the user, there is no web session).
Route::get('oauth/google/contacts/callback', [GoogleContactsOAuthCallbackController::class, 'callback'])
    ->middleware(['throttle:10,1'])
    ->name('contacts.google.oauth.callback');

Route::middleware(['auth', 'verified', 'account.active'])->group(function () {

    Route::prefix('contacts')->name('contacts.')->group(function () {
        Route::get('/', [ContactController::class, 'index'])->middleware('permission:contacts.view')->name('index');
        Route::post('/', [ContactController::class, 'store'])->middleware('permission:contacts.create')->name('store');
        Route::get('duplicates', [ContactDuplicateController::class, 'index'])->middleware('permission:contacts.view')->name('duplicates.index');
        Route::post('duplicates', [ContactDuplicateController::class, 'store'])->middleware('permission:contacts.update')->name('duplicates.store');
        Route::prefix('sources')->name('sources.')->group(function () {
            Route::get('/', [ContactSourceController::class, 'index'])->middleware('permission:contacts.sources.view')->name('index');
            Route::get('google/connect', [GoogleContactSourceController::class, 'redirect'])->middleware(['permission:contacts.sources.create', 'throttle:6,1'])->name('google.connect');
            Route::get('google/callback', [GoogleContactSourceController::class, 'callback'])->middleware('throttle:6,1')->name('google.callback');
            Route::post('google', [GoogleContactSourceController::class, 'store'])->middleware('permission:contacts.sources.create')->name('google.store');
            Route::put('google/{source}', [GoogleContactSourceController::class, 'update'])->middleware('permission:contacts.sources.update')->name('google.update');
            Route::get('google/{source}/reconnect', [GoogleContactSourceController::class, 'reconnect'])->middleware(['permission:contacts.sources.update', 'throttle:6,1'])->name('google.reconnect');
            // Draft connection probe: verifies the typed credentials without persisting anything.
            Route::post('test-connection', [ContactSourceController::class, 'testConnection'])->middleware('permission:contacts.sources.create')->name('test-connection');
            Route::post('discover-server', [ContactSourceController::class, 'discoverServer'])->middleware(['permission:contacts.sources.create', 'throttle:6,1'])->name('discover-server');
            Route::post('preview', [ContactSourceController::class, 'preview'])->middleware('throttle:6,1')->name('preview');
            Route::post('/', [ContactSourceController::class, 'store'])->middleware('permission:contacts.sources.create')->name('store');
            Route::put('{source}', [ContactSourceController::class, 'update'])->middleware('permission:contacts.sources.update')->name('update');
            Route::delete('{source}', [ContactSourceController::class, 'destroy'])->middleware('permission:contacts.sources.delete')->name('destroy');
            Route::post('{source}/test', [ContactSourceController::class, 'test'])->middleware('permission:contacts.sources.sync')->name('test');
            Route::post('{source}/discover', [ContactSourceController::class, 'discover'])->middleware('permission:contacts.sources.sync')->name('discover');
            Route::post('{source}/sync', [ContactSourceController::class, 'sync'])->middleware('permission:contacts.sources.sync')->name('sync');
        });
        Route::put('collections/{collection}', [ContactSourceController::class, 'updateCollection'])->middleware('permission:contacts.sources.update')->name('collections.update');
        Route::post('collections/{collection}/sync', [ContactSourceController::class, 'syncCollection'])->middleware('permission:contacts.sources.sync')->name('collections.sync');
        Route::post('labels', [ContactLabelController::class, 'store'])->middleware('permission:contacts.create')->name('labels.store');
        Route::delete('labels/{label}', [ContactLabelController::class, 'destroy'])->middleware('permission:contacts.create')->name('labels.destroy');
        Route::put('{contact}/labels', [ContactController::class, 'updateLabels'])->middleware('permission:contacts.update')->name('labels.update');
        Route::get('lookup', [ContactController::class, 'lookup'])->middleware('permission:contacts.view')->name('lookup');
        Route::get('{contact}/avatar', [ContactController::class, 'avatar'])->middleware('permission:contacts.view')->name('avatar');
        Route::get('{contact}/edit', [ContactController::class, 'edit'])->middleware('permission:contacts.update')->name('edit');
        Route::put('{contact}/remote-fields', [ContactController::class, 'useRemoteFields'])->middleware('permission:contacts.update')->name('remote-fields.update');
        Route::get('{contact}', [ContactController::class, 'show'])->middleware('permission:contacts.view')->name('show');
        // POST, not PUT: PHP parses multipart bodies only on POST, and the
        // photo has to reach parity with the fields precognition validates.
        Route::post('{contact}', [ContactController::class, 'update'])->middleware('permission:contacts.update')->name('update');
        Route::delete('{contact}', [ContactController::class, 'destroy'])->middleware('permission:contacts.delete')->name('destroy');
    });

    // === Rutas exentas del gate de hogar ===
    Route::get('households/select', [HouseholdController::class, 'select'])->name('households.select');
    Route::get('households/create', [HouseholdController::class, 'create'])->middleware('permission:households.create')->name('households.create');

    // Unified image serving
    Route::get('images/{type}/{uuid}/{step?}', [ImageController::class, 'show'])->name('images.show');
    Route::post('households', [HouseholdController::class, 'store'])->middleware('permission:households.store')->name('households.store');
    Route::post('households/switch/{household}', [HouseholdController::class, 'switchActive'])->middleware('permission:households.switch')->name('households.switch');
    Route::get('households/accept/{token}', [HouseholdController::class, 'acceptInvitation'])->name('households.accept');
    Route::post('households/join', [HouseholdJoinController::class, 'store'])->middleware('throttle:10,1')->name('households.join');
    Route::post('households/invitations/{invitation}/accept', [HouseholdController::class, 'acceptFromList'])->name('households.invitations.accept');
    Route::delete('households/invitations/{invitation}', [HouseholdController::class, 'cancelInvitation'])->name('households.invitations.cancel');

    // Dashboard personal o redirección al dashboard del hogar activo
    Route::get('dashboard', [HouseholdController::class, 'redirectToActive'])->name('dashboard');

    // API: Búsqueda y categorías (no necesitan household)
    Route::get('api/products/search', [ProductSearchController::class, 'search'])->name('api.products.search');
    Route::get('api/products/recent', [ProductSearchController::class, 'recent'])->name('api.products.recent');
    Route::get('api/categories', [CategoryController::class, 'index'])->name('api.categories');

    // Catálogo models.dev (búsqueda standalone — funciona desde cualquier página)
    Route::get('catalog/search-models', [CatalogController::class, 'searchModelsStandalone'])->name('catalog.search-models');

    // Admin: Usuarios (no necesitan household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('users', [AdminUserController::class, 'index'])->middleware('permission:admin.users')->name('users');
        Route::get('users/create', [AdminUserController::class, 'create'])->middleware('permission:admin.users.create')->name('users.create');
        Route::post('users', [AdminUserController::class, 'store'])->middleware('permission:admin.users.store')->name('users.store');
        Route::get('users/{user}/edit', [AdminUserController::class, 'edit'])->middleware('permission:admin.users.edit')->name('users.edit');
        Route::put('users/{user}', [AdminUserController::class, 'update'])->middleware('permission:admin.users.update')->name('users.update');
        Route::delete('users/{user}', [AdminUserController::class, 'destroy'])->middleware('permission:admin.users.destroy')->name('users.destroy');
        Route::post('users/{user}/approve', [GoogleApprovalController::class, 'approve'])->middleware('permission:admin.users.update')->name('users.approve');
        Route::post('users/{user}/reject', [GoogleApprovalController::class, 'reject'])->middleware('permission:admin.users.update')->name('users.reject');
    });

    // Admin: Políticas de registro (no necesita household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('registrations/settings', [RegistrationSettingsController::class, 'edit'])
            ->middleware(['permission:admin.registrations.manage-settings', 'can:registration-settings.view'])
            ->name('registrations.settings');
        Route::put('registrations/settings', [RegistrationSettingsController::class, 'update'])
            ->middleware(['permission:admin.registrations.manage-settings', 'can:registration-settings.update'])
            ->name('registrations.settings.update');
    });

    // Admin: Registro y acceso (aprobación, rechazo y ciclo de vida de cuentas).
    // Every mutation is protected by BOTH the permission middleware and the
    // policy: the middleware stops a caller missing the permission, the policy
    // adds the domain rules (last-administrator safeguard, effective access).
    Route::prefix('admin')->name('admin.')->group(function (): void {
        Route::get('registrations', [RegistrationController::class, 'index'])
            ->middleware(['permission:admin.registrations.view', 'can:registrations.view'])
            ->name('registrations.index');
        Route::post('registrations/{user}/approve', [RegistrationController::class, 'approve'])
            ->middleware(['permission:admin.registrations.approve', 'can:registrations.approve,user'])
            ->name('registrations.approve');
        Route::post('registrations/{user}/reject', [RegistrationController::class, 'reject'])
            ->middleware(['permission:admin.registrations.reject', 'can:registrations.reject,user'])
            ->name('registrations.reject');
        Route::post('registrations/{user}/release-rejection', [RegistrationController::class, 'releaseRejection'])
            ->middleware(['permission:admin.registrations.release-rejection', 'can:registrations.release-rejection,user'])
            ->name('registrations.release-rejection');
        Route::post('registration-blocks/{block}/release', [RegistrationController::class, 'releaseBlock'])
            ->middleware(['permission:admin.registration-blocks.release', 'can:registration-blocks.release,block'])
            ->name('registration-blocks.release');

        Route::post('users/{user}/suspend', [RegistrationController::class, 'suspend'])
            ->middleware(['permission:admin.users.suspend', 'can:suspend,user'])
            ->name('users.suspend');
        Route::post('users/{user}/unsuspend', [RegistrationController::class, 'unsuspend'])
            ->middleware(['permission:admin.users.suspend', 'can:unsuspend,user'])
            ->name('users.unsuspend');
        Route::post('users/{user}/block', [RegistrationController::class, 'block'])
            ->middleware(['permission:admin.users.block', 'can:block,user'])
            ->name('users.block');
        Route::post('users/{user}/unblock', [RegistrationController::class, 'unblock'])
            ->middleware(['permission:admin.users.unblock', 'can:unblock,user'])
            ->name('users.unblock');

        // Deleting alone and deleting with a block are different authorities;
        // the flag cannot be used to bypass the stronger one.
        Route::delete('users/{user}/delete', [RegistrationController::class, 'destroy'])
            ->middleware(['permission:admin.users.delete', 'can:delete,user'])
            ->name('users.delete');
        Route::delete('users/{user}/delete-and-block', [RegistrationController::class, 'destroy'])
            ->middleware(['permission:admin.users.delete-and-block', 'can:delete-and-block,user'])
            ->name('users.delete-and-block');
    });

    // Admin: Roles (no necesitan household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('roles', [AdminRoleController::class, 'index'])->middleware('permission:admin.roles')->name('roles');
        Route::get('roles/create', [AdminRoleController::class, 'create'])->middleware('permission:admin.roles.create')->name('roles.create');
        Route::post('roles', [AdminRoleController::class, 'store'])->middleware('permission:admin.roles.store')->name('roles.store');
        Route::get('roles/{role}', [AdminRoleController::class, 'show'])->middleware('permission:admin.roles')->name('roles.show');
        Route::get('roles/{role}/edit', [AdminRoleController::class, 'edit'])->middleware('permission:admin.roles.edit')->name('roles.edit');
        Route::put('roles/{role}', [AdminRoleController::class, 'update'])->middleware('permission:admin.roles.update')->name('roles.update');
        Route::delete('roles/{role}', [AdminRoleController::class, 'destroy'])->middleware('permission:admin.roles.destroy')->name('roles.destroy');
    });

    // Admin: Categorías (no necesitan household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('categories', [AdminCategoryController::class, 'index'])->middleware('permission:admin.categories')->name('categories');
        Route::post('categories', [AdminCategoryController::class, 'store'])->middleware('permission:admin.categories.store')->name('categories.store');
        Route::put('categories/{category}', [AdminCategoryController::class, 'update'])->middleware('permission:admin.categories.update')->name('categories.update');
        Route::delete('categories/{category}', [AdminCategoryController::class, 'destroy'])->middleware('permission:admin.categories.destroy')->name('categories.destroy');
    });

    // Admin: Categorías globales de inventario (no necesitan household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('inventory-categories', [AdminInventoryCategoryController::class, 'index'])->middleware('permission:admin.inventory-categories.index')->name('inventory-categories.index');
        Route::post('inventory-categories', [AdminInventoryCategoryController::class, 'store'])->middleware('permission:admin.inventory-categories.store')->name('inventory-categories.store');
        Route::match(['put', 'patch'], 'inventory-categories/{category}', [AdminInventoryCategoryController::class, 'update'])->middleware('permission:admin.inventory-categories.update')->name('inventory-categories.update');
        Route::delete('inventory-categories/{category}', [AdminInventoryCategoryController::class, 'destroy'])->middleware('permission:admin.inventory-categories.destroy')->name('inventory-categories.destroy');
    });

    // Admin: Traducciones (no necesitan household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('translations', [AdminTranslationController::class, 'index'])->middleware('permission:admin.translations')->name('translations');
        Route::post('translations', [AdminTranslationController::class, 'store'])->middleware('permission:admin.translations.store')->name('translations.store');
        Route::post('translations/publish', [AdminTranslationController::class, 'publish'])->middleware('permission:admin.translations.publish')->name('translations.publish');
        Route::post('translations/publish-bulk', [AdminTranslationController::class, 'publishBulk'])->middleware('permission:admin.translations.publish')->name('translations.publish-bulk');
        Route::post('translations/generate', [AdminTranslationController::class, 'generate'])->middleware('permission:admin.translations.generate')->name('translations.generate');
        Route::put('translations/{translation}', [AdminTranslationController::class, 'update'])->middleware('permission:admin.translations.update')->name('translations.update');
        Route::delete('translations/{translation}', [AdminTranslationController::class, 'destroy'])->middleware('permission:admin.translations.destroy')->name('translations.destroy');
    });

    // Admin: Productos (no necesitan household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('products', [AdminProductController::class, 'index'])->middleware('permission:admin.products')->name('products');
        Route::post('products', [AdminProductController::class, 'store'])->middleware('permission:admin.products.store')->name('products.store');
        Route::put('products/{product}', [AdminProductController::class, 'update'])->middleware('permission:admin.products.update')->name('products.update');
        Route::delete('products/{product}', [AdminProductController::class, 'destroy'])->middleware('permission:admin.products.destroy')->name('products.destroy');
        Route::post('products/{product}/generate-images', [AdminProductController::class, 'generateImages'])->middleware('permission:admin.products.generate-images')->name('products.generate-images');
        Route::post('images/{image}/approve', [AdminProductController::class, 'approveImage'])->middleware('permission:admin.images.approve')->name('images.approve');
        Route::get('personal-products', [AdminPersonalProductController::class, 'index'])->middleware('permission:admin.personal-products.index')->name('personal-products');
        Route::get('personal-products/{product}', [AdminPersonalProductController::class, 'show'])->middleware('permission:admin.personal-products.show')->name('personal-products.show');
        Route::post('personal-products/{product}/promote', [AdminPersonalProductController::class, 'promote'])->middleware('permission:admin.personal-products.promote')->name('personal-products.promote');
        Route::post('personal-products/generate-icon', [AdminPersonalProductController::class, 'generateIcon'])->middleware('permission:admin.personal-products.generate-icon')->name('personal-products.generate-icon');
    });

    // Admin: IA Global (no necesitan household)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('ai-providers', [AdminAiProviderController::class, 'index'])->middleware('permission:admin.ai-providers')->name('ai-providers');
        Route::post('ai-providers', [AdminAiProviderController::class, 'store'])->middleware('permission:admin.ai-providers.store')->name('ai-providers.store');
        Route::post('ai-providers/test-config', [AdminAiProviderController::class, 'testConfig'])->middleware('permission:admin.ai-providers.test-config')->name('ai-providers.test-config');
        Route::put('ai-providers/{provider}', [AdminAiProviderController::class, 'update'])->middleware('permission:admin.ai-providers.update')->name('ai-providers.update');
        Route::delete('ai-providers/{provider}', [AdminAiProviderController::class, 'destroy'])->middleware('permission:admin.ai-providers.destroy')->name('ai-providers.destroy');
        Route::post('ai-providers/{provider}/test', [AdminAiProviderController::class, 'test'])->middleware('permission:admin.ai-providers.test')->name('ai-providers.test');
        Route::post('ai-providers/{provider}/default', [AdminAiProviderController::class, 'markDefault'])->middleware('permission:admin.ai-providers.update')->name('ai-providers.default');
        Route::put('ai-settings', [AdminAiProviderController::class, 'updateSettings'])->middleware('permission:admin.ai-settings.global-prompt')->name('ai-settings.update');
        Route::put('ai-settings/global-prompt', [AdminAiProviderController::class, 'updateGlobalPrompt'])->middleware('permission:admin.ai-settings.update')->name('ai-settings.global-prompt');
        Route::put('ai-settings/module-prompt', [AdminAiProviderController::class, 'updateModulePrompt'])->middleware('permission:admin.ai-settings.update')->name('ai-settings.module-prompt');
        Route::get('ai-usage', [AiUsageController::class, 'index'])->middleware('permission:admin.ai-providers')->name('ai-usage');

        // Catálogo models.dev (búsqueda parcial via Inertia)
        Route::get('ai-providers/catalog/search', [CatalogController::class, 'searchProvidersAdmin'])->middleware('permission:admin.ai-providers')->name('ai-providers.catalog.search');
    });

    // Admin: Planes (placeholder de diseño, sin backend de facturación)
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('planes', fn () => Inertia::render('admin/Planes/Index'))
            ->middleware('permission:admin.users')
            ->name('planes');
    });

    // === Cookbook personal (fuera de household context) ===
    Route::prefix('recipes')->name('recipes.')->middleware('entitlement:recipes')->group(function () {
        Route::get('/', [RecipeController::class, 'index'])->name('index');
        Route::get('create', [RecipeController::class, 'create'])->name('create');
        Route::post('/', [RecipeController::class, 'store'])->name('store');

        Route::get('collections', [RecipeCollectionController::class, 'index'])->name('collections.index');
        Route::post('collections', [RecipeCollectionController::class, 'store'])->name('collections.store');
        Route::get('collections/{recipeCollection}/cover', [RecipeCollectionController::class, 'cover'])->name('collections.cover');
        Route::get('collections/{recipeCollection}', [RecipeCollectionController::class, 'show'])->name('collections.show');
        Route::put('collections/{recipeCollection}', [RecipeCollectionController::class, 'update'])->name('collections.update');
        Route::delete('collections/{recipeCollection}', [RecipeCollectionController::class, 'destroy'])->name('collections.destroy');

        // Importación (ANTES de {recipe} para evitar conflicto con wildcard)
        Route::get('import', [RecipeImportController::class, 'index'])->name('import.index');
        Route::post('import/json-ld', [RecipeImportController::class, 'previewJsonLd'])->name('import.json-ld');
        Route::post('import/cooklang', [RecipeImportController::class, 'previewCooklang'])->name('import.cooklang');
        Route::post('import/review', [RecipeImportController::class, 'review'])->name('import.review');

        // Generación con IA (ANTES de {recipe} para evitar conflicto con wildcard)
        Route::post('ai-generate', [RecipeAiController::class, 'generate'])->name('ai-generate');

        // Rutas con {recipe} (DESPUÉS de rutas fijas)
        Route::match(['get', 'post'], '{recipe}/add-to-shopping/preview', [RecipeShoppingListController::class, 'preview'])->name('add-to-shopping.preview');
        Route::post('{recipe}/add-to-shopping/confirm', [RecipeShoppingListController::class, 'confirm'])->name('add-to-shopping.confirm');
        Route::post('{recipe}/steps/{step}/image', [RecipeController::class, 'storeStepImage'])->name('steps.image.store');
        Route::delete('{recipe}/steps/{step}/image', [RecipeController::class, 'destroyStepImage'])->name('steps.image.destroy');
        Route::delete('{recipe}/steps/{step}/images/{image}', [RecipeController::class, 'destroyStepImageItem'])->name('steps.images.destroy');
        Route::get('{recipe}', [RecipeController::class, 'show'])->name('show');
        Route::get('{recipe}/edit', [RecipeController::class, 'edit'])->name('edit');
        Route::put('{recipe}', [RecipeController::class, 'update'])->name('update');
        Route::delete('{recipe}', [RecipeController::class, 'destroy'])->name('destroy');
        Route::post('{recipe}/fork', [ForkRecipeController::class, 'store'])->name('fork');
        Route::get('{recipe}/export/cooklang', [RecipeExportController::class, 'cooklang'])->name('export.cooklang');
        Route::get('{recipe}/cook', [RecipeController::class, 'cook'])->name('cook');
    });

    // === Economía: cuenta privada del usuario (fuera del gate household/module) ===
    Route::prefix('economy/me')->name('economy.me.')->group(function () {
        Route::get('/', [PersonalEconomyOverviewController::class, 'index'])->middleware('permission:economy.me.index')->name('index');

        // Cuentas y métodos de pago (ANTES del comodín {transaction} para evitar shadowing)
        Route::get('accounts', [EconomicAccountController::class, 'index'])->middleware('permission:economy.me.accounts.index')->name('accounts.index');
        Route::get('accounts/create', [EconomicAccountController::class, 'create'])->middleware('permission:economy.me.accounts.create')->name('accounts.create');
        Route::post('accounts', [EconomicAccountController::class, 'store'])->middleware('permission:economy.me.accounts.store')->name('accounts.store');
        Route::get('accounts/{account}', [EconomicAccountController::class, 'show'])->middleware('permission:economy.me.accounts.show')->name('accounts.show');
        Route::get('accounts/{account}/edit', [EconomicAccountController::class, 'edit'])->middleware('permission:economy.me.accounts.edit')->name('accounts.edit');
        Route::put('accounts/{account}', [EconomicAccountController::class, 'update'])->middleware('permission:economy.me.accounts.update')->name('accounts.update');
        Route::post('accounts/{account}/archive', [EconomicAccountController::class, 'archive'])->middleware('permission:economy.me.accounts.archive')->name('accounts.archive');
        Route::delete('accounts/{account}', [EconomicAccountController::class, 'destroy'])->middleware('permission:economy.me.accounts.destroy')->name('accounts.destroy');

        Route::get('payment-methods', [PaymentMethodController::class, 'index'])->middleware('permission:economy.me.payment-methods.index')->name('payment-methods.index');
        Route::post('payment-methods', [PaymentMethodController::class, 'store'])->middleware('permission:economy.me.payment-methods.store')->name('payment-methods.store');
        Route::put('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->middleware('permission:economy.me.payment-methods.update')->name('payment-methods.update');
        Route::delete('payment-methods/{paymentMethod}', [PaymentMethodController::class, 'destroy'])->middleware('permission:economy.me.payment-methods.destroy')->name('payment-methods.destroy');

        Route::post('reimbursements/{transaction}/paid', [SettlementController::class, 'markPersonalReimbursementPaid'])->middleware('permission:economy.me.reimbursements.paid')->name('reimbursements.paid');

        Route::get('create', [EconomicTransactionController::class, 'create'])->middleware('permission:economy.me.create')->name('create');
        Route::post('/', [EconomicTransactionController::class, 'store'])->middleware('permission:economy.me.store')->name('store');
        Route::get('{transaction}', [EconomicTransactionController::class, 'show'])->middleware('permission:economy.me.show')->name('show');
        Route::post('{transaction}/attachments', [EconomicTransactionAttachmentController::class, 'store'])->middleware('permission:economy.me.update')->name('attachments.store');
        Route::delete('{transaction}/attachments/{attachment}', [EconomicTransactionAttachmentController::class, 'destroy'])->middleware('permission:economy.me.update')->name('attachments.destroy');
        Route::get('{transaction}/attachments/{attachment}/file', [EconomicTransactionAttachmentController::class, 'file'])->middleware('permission:economy.me.show')->name('attachments.file');
        Route::get('{transaction}/edit', [EconomicTransactionController::class, 'edit'])->middleware('permission:economy.me.edit')->name('edit');
        Route::put('{transaction}', [EconomicTransactionController::class, 'update'])->middleware('permission:economy.me.update')->name('update');
        Route::delete('{transaction}', [EconomicTransactionController::class, 'destroy'])->middleware('permission:economy.me.destroy')->name('destroy');

        Route::post('documents', [EconomicDocumentController::class, 'store'])->middleware('permission:economy.me.create')->name('documents.store');
        Route::delete('documents/{document}', [EconomicDocumentController::class, 'destroy'])->middleware('permission:economy.me.destroy')->name('documents.destroy');
        Route::get('documents/{document}/file', [EconomicDocumentController::class, 'file'])->middleware('permission:economy.me.show')->name('documents.file');

        Route::get('imports/create', [EconomicImportController::class, 'create'])->middleware('permission:economy.me.create')->name('imports.create');
        Route::post('imports', [EconomicImportController::class, 'store'])->middleware('permission:economy.me.imports.store')->name('imports.store');
        Route::get('imports/{import}', [EconomicImportController::class, 'show'])->middleware('permission:economy.me.show')->name('imports.show');
        Route::post('imports/{import}/confirm', [EconomicImportController::class, 'confirm'])->middleware('permission:economy.me.store')->name('imports.confirm');
        Route::post('imports/{import}/retry', [EconomicImportController::class, 'retry'])->middleware('permission:economy.me.create')->name('imports.retry');
        Route::post('imports/{import}/allow-ai', [EconomicImportController::class, 'allowAi'])->middleware('permission:economy.me.create')->name('imports.allow-ai');
        Route::post('imports/{import}/reprocess', [EconomicImportController::class, 'reprocess'])->middleware('permission:economy.me.create')->name('imports.reprocess');
        Route::post('imports/{import}/discard', [EconomicImportController::class, 'discard'])->middleware('permission:economy.me.destroy')->name('imports.discard');
    });

    // === Listas privadas del usuario (fuera del contexto de hogar) ===
    Route::prefix('lists')->name('lists.')->group(function () {
        Route::get('/', [PersonalShoppingListController::class, 'index'])->middleware('permission:households.lists.index')->name('index');
        Route::post('/', [PersonalShoppingListController::class, 'store'])->middleware('permission:households.lists.store')->name('store');
        Route::get('{list}', [PersonalShoppingListController::class, 'show'])->middleware('permission:households.lists.show')->name('show');
        Route::put('{list}', [PersonalShoppingListController::class, 'update'])->middleware('permission:households.lists.update')->name('update');
        Route::delete('{list}', [PersonalShoppingListController::class, 'destroy'])->middleware('permission:households.lists.destroy')->name('destroy');
        Route::post('{list}/items', [ListItemController::class, 'store'])->middleware('permission:households.lists.items.store')->name('items.store');
        // POST, not PUT: the item carries an `image_url` upload, and only a POST
        // body is parsed as multipart.
        Route::post('{list}/items/{item}', [ListItemController::class, 'update'])->middleware('permission:households.lists.items.update')->name('items.update');
        Route::delete('{list}/items/{item}', [ListItemController::class, 'destroy'])->middleware('permission:households.lists.items.destroy')->name('items.destroy');
        Route::get('{list}/items/{item}/image', [ListItemController::class, 'image'])->name('items.image');
        Route::get('{list}/cover', [PersonalShoppingListController::class, 'cover'])->name('cover');
        Route::get('{list}/search-products', [WebProductSearchController::class, 'personalSearch'])->middleware('permission:households.lists.search-products')->name('search-products');
        Route::post('{list}/search-products/quick-create', [WebProductSearchController::class, 'personalQuickCreate'])->middleware('permission:households.lists.search-products.quick-create')->name('search-products.quick-create');
    });

    // === Todas las demás rutas requieren hogar activo ===
    Route::middleware('household')->group(function () {

        // Hogares (CRUD completo)
        Route::get('households', [HouseholdController::class, 'index'])->middleware('permission:households.index')->name('households.index');
        Route::get('households/{household}', [HouseholdController::class, 'show'])->middleware('permission:households.show')->name('households.show');
        Route::delete('households/{household}', [HouseholdController::class, 'destroy'])->middleware('permission:households.destroy')->name('households.destroy');
        Route::post('households/{household}/leave', [HouseholdController::class, 'leave'])->name('households.leave');
        Route::post('households/{household}/invite', [HouseholdController::class, 'invite'])->middleware('permission:households.invite')->name('households.invite');
        Route::post('households/{household}/invitations/{invitation}/resend', [HouseholdController::class, 'resendInvitation'])->middleware('permission:households.edit')->name('households.invitations.resend');
        Route::patch('households/{household}/members/{member}/permissions', HouseholdMemberPermissionController::class)->name('households.members.permissions');
        Route::post('households/{household}/ownership/transfer', HouseholdOwnershipController::class)->name('households.ownership.transfer');
        Route::delete('households/{household}/members/{member}', [HouseholdController::class, 'removeMember'])->middleware('permission:households.remove')->name('households.remove');
        Route::post('households/{household}/members/{member}/link-contact', [HouseholdController::class, 'linkMemberContact'])->name('households.members.link-contact');
        Route::post('households/{household}/invite-links', [HouseholdController::class, 'storeInviteLink'])->middleware('permission:households.edit')->name('households.invite-links.store');
        Route::delete('households/{household}/invite-links/{link}', [HouseholdController::class, 'destroyInviteLink'])->middleware('permission:households.edit')->name('households.invite-links.destroy');

        // Configuración del hogar (imagen, descripción, módulos, tags)
        Route::get('households/{household}/settings/edit', [HouseholdController::class, 'editSettings'])->middleware('permission:households.edit')->name('households.settings.edit');
        // POST, not PUT: the settings form uploads an `image`, and only a POST
        // body is parsed as multipart.
        Route::post('households/{household}/settings', [HouseholdController::class, 'updateSettings'])->middleware('permission:households.update')->name('households.settings.update');
        Route::get('households/{household}/image', [HouseholdController::class, 'image'])->middleware('auth')->name('households.image');

        // Configuración IA del hogar
        Route::prefix('households/{household}/settings')->name('households.ai-providers.')->group(function () {
            Route::get('ai-providers', [AiProviderController::class, 'index'])->middleware('permission:households.ai-providers.index')->name('index');
            Route::post('ai-providers', [AiProviderController::class, 'store'])->middleware('permission:households.ai-providers.store')->name('store');
            Route::post('ai-providers/test-config', [AiProviderController::class, 'testConfig'])->middleware('permission:households.ai-providers.test-config')->name('test-config');
            Route::put('ai-providers/{provider}', [AiProviderController::class, 'update'])->middleware('permission:households.ai-providers.update')->name('update');
            Route::delete('ai-providers/{provider}', [AiProviderController::class, 'destroy'])->middleware('permission:households.ai-providers.destroy')->name('destroy');
            Route::post('ai-providers/{provider}/test', [AiProviderController::class, 'test'])->middleware('permission:households.ai-providers.test')->name('test');
            Route::post('ai-providers/{provider}/default', [AiProviderController::class, 'markDefault'])->middleware('permission:households.ai-providers.update')->name('default');
            Route::put('module-config', [AiProviderController::class, 'updateModuleConfig'])->middleware('permission:households.ai-providers.update')->name('module-config');

            // Catálogo models.dev (búsqueda parcial via Inertia)
            Route::get('ai-providers/catalog/search', [CatalogController::class, 'searchProviders'])->middleware('permission:households.ai-providers.index')->name('catalog.search');
            Route::get('ai-providers/catalog/search-models', [CatalogController::class, 'searchModels'])->middleware('permission:households.ai-providers.index')->name('catalog.search-models');
        });

        Route::get('households/{household}/settings/ai', [AiProviderController::class, 'index'])->middleware('permission:households.ai-providers.index')->name('households.ai-settings.edit');
        Route::put('households/{household}/ai-settings', [AiProviderController::class, 'updateSettings'])->middleware('permission:households.ai-providers.update')->name('households.ai-settings.update');

        // === Recursos anidadas bajo household ===
        Route::prefix('households/{household}')->name('households.')->group(function () {

            // Contactos compartidos del hogar (lista estándar en modo tabla)
            Route::get('contacts', [ContactController::class, 'householdIndex'])->middleware('permission:contacts.view')->name('contacts.index');

            // Listas (requiere módulo shopping_lists activo)
            Route::middleware('module:shopping_lists')->group(function () {
                Route::get('lists', [ShoppingListController::class, 'index'])->middleware('permission:households.lists.index')->name('lists.index');
                Route::post('lists', [ShoppingListController::class, 'store'])->middleware('permission:households.lists.store')->name('lists.store');
                Route::get('lists/{list}', [ShoppingListController::class, 'show'])->middleware('permission:households.lists.show')->scopeBindings()->name('lists.show');
                Route::put('lists/{list}', [ShoppingListController::class, 'update'])->middleware('permission:households.lists.update')->scopeBindings()->name('lists.update');
                Route::delete('lists/{list}', [ShoppingListController::class, 'destroy'])->middleware('permission:households.lists.destroy')->scopeBindings()->name('lists.destroy');
                Route::post('lists/{list}/items', [ListItemController::class, 'store'])->middleware('permission:households.lists.items.store')->name('lists.items.store');
                // POST, not PUT: the item carries an `image_url` upload, and only
                // a POST body is parsed as multipart.
                Route::post('lists/{list}/items/{item}', [ListItemController::class, 'update'])->middleware('permission:households.lists.items.update')->name('lists.items.update');
                Route::delete('lists/{list}/items/{item}', [ListItemController::class, 'destroy'])->middleware('permission:households.lists.items.destroy')->name('lists.items.destroy');
                Route::get('lists/{list}/items/{item}/image', [ListItemController::class, 'image'])->middleware('auth')->name('lists.items.image');
                Route::get('lists/{list}/cover', [ShoppingListController::class, 'cover'])->middleware('auth')->name('lists.cover');

                // Búsqueda de productos (Inertia partials)
                Route::get('lists/{list}/search-products', [WebProductSearchController::class, 'search'])->middleware('permission:households.lists.search-products')->scopeBindings()->name('lists.search-products');
                Route::post('lists/{list}/search-products/quick-create', [WebProductSearchController::class, 'quickCreate'])->middleware('permission:households.lists.search-products.quick-create')->scopeBindings()->name('lists.search-products.quick-create');
            });

            // Recetas compartidas (requiere módulo recipes activo)
            Route::middleware(['module:recipes', 'entitlement:recipes'])->group(function () {
                Route::get('recipes', [HouseholdRecipeController::class, 'index'])->middleware('permission:recipes.index')->name('recipes.index');
                Route::post('recipes/{recipe}/share', [HouseholdRecipeController::class, 'share'])->middleware('permission:recipes.share')->name('recipes.share');
                Route::delete('recipes/{recipe}/share', [HouseholdRecipeController::class, 'unshare'])->middleware('permission:recipes.unshare')->name('recipes.unshare');
                Route::post('recipes/{recipe}/add-to-list/{list}', [RecipeShoppingListController::class, 'store'])->middleware('permission:recipes.add-to-list')->name('recipes.add-to-list');
                Route::match(['get', 'post'], 'recipes/{recipe}/add-to-shopping/preview', [RecipeShoppingListController::class, 'householdPreview'])->middleware('permission:recipes.add-to-list')->name('recipes.add-to-shopping.preview');
                Route::post('recipes/{recipe}/add-to-shopping/confirm', [RecipeShoppingListController::class, 'householdConfirm'])->middleware('permission:recipes.add-to-list')->name('recipes.add-to-shopping.confirm');
            });

            // Economía de casa (requiere módulo economy activo)
            Route::middleware('module:economy')->group(function () {
                // Cuentas (personal propias y comunes del hogar)
                Route::get('economy/accounts', [HouseholdEconomicAccountController::class, 'index'])->middleware('permission:households.economy.accounts.index')->name('economy.accounts.index');
                Route::get('economy/accounts/create', [HouseholdEconomicAccountController::class, 'create'])->middleware('permission:households.economy.accounts.create')->name('economy.accounts.create');
                Route::post('economy/accounts', [HouseholdEconomicAccountController::class, 'store'])->middleware('permission:households.economy.accounts.store')->name('economy.accounts.store');
                Route::get('economy/accounts/{account}', [HouseholdEconomicAccountController::class, 'show'])->middleware('permission:households.economy.accounts.show')->name('economy.accounts.show');
                Route::get('economy/accounts/{account}/edit', [HouseholdEconomicAccountController::class, 'edit'])->middleware('permission:households.economy.accounts.edit')->name('economy.accounts.edit');
                Route::put('economy/accounts/{account}', [HouseholdEconomicAccountController::class, 'update'])->middleware('permission:households.economy.accounts.update')->name('economy.accounts.update');
                Route::post('economy/accounts/{account}/archive', [HouseholdEconomicAccountController::class, 'archive'])->middleware('permission:households.economy.accounts.archive')->name('economy.accounts.archive');
                Route::delete('economy/accounts/{account}', [HouseholdEconomicAccountController::class, 'destroy'])->middleware('permission:households.economy.accounts.destroy')->name('economy.accounts.destroy');

                // Liquidación de cuentas del hogar
                Route::get('economy/settle', [SettlementController::class, 'index'])->middleware('permission:households.economy.settle.index')->name('economy.settle.index');
                Route::post('economy/settle/close', [SettlementController::class, 'close'])->middleware('permission:households.economy.settle.close')->name('economy.settle.close');
                Route::post('economy/settle/payments/{payment}/paid', [SettlementController::class, 'markPaymentPaid'])->middleware('permission:households.economy.settle.payments.paid')->name('economy.settle.payments.paid');
                Route::post('economy/reimbursements/{transaction}/paid', [SettlementController::class, 'markReimbursementPaid'])->middleware('permission:households.economy.reimbursements.paid')->name('economy.reimbursements.paid');

                // Transacciones
                Route::get('economy', [EconomicTransactionController::class, 'index'])->middleware('permission:economy.index')->name('economy.index');

                Route::get('economy/create', [EconomicTransactionController::class, 'create'])->middleware('permission:economy.create')->name('economy.create');
                Route::post('economy', [EconomicTransactionController::class, 'store'])->middleware('permission:economy.store')->name('economy.store');
                Route::get('economy/{transaction}', [EconomicTransactionController::class, 'show'])->middleware('permission:economy.show')->name('economy.show');
                Route::get('economy/{transaction}/edit', [EconomicTransactionController::class, 'edit'])->middleware('permission:economy.edit')->name('economy.edit');
                Route::post('economy/{transaction}/attachments', [EconomicTransactionAttachmentController::class, 'store'])->middleware('permission:economy.update')->name('economy.attachments.store');
                Route::delete('economy/{transaction}/attachments/{attachment}', [EconomicTransactionAttachmentController::class, 'destroy'])->middleware('permission:economy.update')->name('economy.attachments.destroy');
                Route::get('economy/{transaction}/attachments/{attachment}/file', [EconomicTransactionAttachmentController::class, 'file'])->middleware('permission:economy.show')->name('economy.attachments.file');
                Route::put('economy/{transaction}', [EconomicTransactionController::class, 'update'])->middleware('permission:economy.update')->name('economy.update');
                Route::delete('economy/{transaction}', [EconomicTransactionController::class, 'destroy'])->middleware('permission:economy.destroy')->name('economy.destroy');

                // Documentos
                Route::post('economy/documents', [EconomicDocumentController::class, 'store'])->middleware('permission:economy.create')->name('economy.documents.store');
                Route::delete('economy/documents/{document}', [EconomicDocumentController::class, 'destroy'])->middleware('permission:economy.destroy')->name('economy.documents.destroy');
                Route::get('economy/documents/{document}/file', [EconomicDocumentController::class, 'file'])->middleware('permission:economy.show')->name('economy.documents.file');

                // Importaciones
                Route::get('economy/imports/create', [EconomicImportController::class, 'create'])->middleware('permission:economy.create')->name('economy.imports.create');
                Route::post('economy/imports', [EconomicImportController::class, 'store'])->middleware('permission:households.economy.imports.store')->name('economy.imports.store');
                Route::get('economy/imports/{import}', [EconomicImportController::class, 'show'])->middleware('permission:economy.show')->name('economy.imports.show');
                Route::post('economy/imports/{import}/confirm', [EconomicImportController::class, 'confirm'])->middleware('permission:economy.store')->name('economy.imports.confirm');
                Route::post('economy/imports/{import}/retry', [EconomicImportController::class, 'retry'])->middleware('permission:economy.create')->name('economy.imports.retry');
                Route::post('economy/imports/{import}/allow-ai', [EconomicImportController::class, 'allowAi'])->middleware('permission:economy.create')->name('economy.imports.allow-ai');
                Route::post('economy/imports/{import}/reprocess', [EconomicImportController::class, 'reprocess'])->middleware('permission:economy.create')->name('economy.imports.reprocess');
                Route::post('economy/imports/{import}/discard', [EconomicImportController::class, 'discard'])->middleware('permission:economy.destroy')->name('economy.imports.discard');
            });

            // Inventario y almacenamiento (requiere módulo inventory activo)
            Route::middleware('module:inventory')->prefix('inventory')->name('inventory.')->group(function () {
                Route::get('/', [InventoryController::class, 'index'])->middleware('permission:households.inventory.index')->name('index');
                Route::get('storage', [InventoryController::class, 'storage'])->middleware('permission:households.inventory.storage.index')->name('storage.index');
                Route::get('scan', [InventoryController::class, 'scan'])->middleware('permission:households.inventory.scan')->name('scan');
                Route::get('qr', [InventoryQrController::class, 'household'])->middleware('permission:households.inventory.qr')->name('qr');
                Route::post('move', [InventoryController::class, 'assign'])->middleware('permission:households.inventory.move')->name('move');

                // Ubicaciones
                Route::get('locations', [InventoryLocationController::class, 'index'])->middleware('permission:households.inventory.locations.index')->name('locations.index');
                Route::get('locations/create', [InventoryLocationController::class, 'create'])->middleware('permission:households.inventory.locations.create')->name('locations.create');
                Route::post('locations', [InventoryLocationController::class, 'store'])->middleware('permission:households.inventory.locations.store')->name('locations.store');
                Route::get('locations/{location}', [InventoryLocationController::class, 'show'])->middleware('permission:households.inventory.locations.show')->name('locations.show');
                Route::get('locations/{location}/edit', [InventoryLocationController::class, 'edit'])->middleware('permission:households.inventory.locations.edit')->name('locations.edit');
                Route::match(['put', 'patch'], 'locations/{location}', [InventoryLocationController::class, 'update'])->middleware('permission:households.inventory.locations.update')->name('locations.update');
                Route::delete('locations/{location}', [InventoryLocationController::class, 'destroy'])->middleware('permission:households.inventory.locations.destroy')->name('locations.destroy');
                Route::post('locations/{location}/move', [InventoryLocationController::class, 'move'])->middleware('permission:households.inventory.locations.move')->name('locations.move');
                Route::get('locations/{location}/qr', [InventoryQrController::class, 'location'])->middleware('permission:households.inventory.locations.qr')->name('locations.qr');
                Route::post('locations/{location}/photo', [InventoryLocationController::class, 'storePhoto'])->middleware('permission:households.inventory.locations.photo.store')->name('locations.photo.store');
                Route::delete('locations/{location}/photo', [InventoryLocationController::class, 'destroyPhoto'])->middleware('permission:households.inventory.locations.photo.destroy')->name('locations.photo.destroy');
                Route::get('locations/{location}/photo', [InventoryLocationController::class, 'showPhoto'])->middleware('permission:households.inventory.locations.photo.show')->name('locations.photo.show');

                // Objetos
                Route::get('items', [InventoryItemController::class, 'index'])->middleware('permission:households.inventory.items.index')->name('items.index');
                Route::get('items/create', [InventoryItemController::class, 'create'])->middleware('permission:households.inventory.items.create')->name('items.create');
                Route::post('items', [InventoryItemController::class, 'store'])->middleware('permission:households.inventory.items.store')->name('items.store');
                Route::get('items/{item}', [InventoryItemController::class, 'show'])->middleware('permission:households.inventory.items.show')->name('items.show');
                Route::get('items/{item}/edit', [InventoryItemController::class, 'edit'])->middleware('permission:households.inventory.items.edit')->name('items.edit');
                Route::match(['put', 'patch'], 'items/{item}', [InventoryItemController::class, 'update'])->middleware('permission:households.inventory.items.update')->name('items.update');
                Route::post('items/{item}/archive', [InventoryItemController::class, 'archive'])->middleware('permission:households.inventory.items.archive')->name('items.archive');
                Route::post('items/{item}/move', [InventoryItemController::class, 'move'])->middleware('permission:households.inventory.items.move')->name('items.move');
                Route::post('items/{item}/individualize', [InventoryItemController::class, 'individualize'])->middleware('permission:households.inventory.items.individualize')->name('items.individualize');
                Route::post('items/{item}/stock', [InventoryItemController::class, 'stock'])->middleware('permission:households.inventory.items.stock')->name('items.stock');
                Route::get('items/{item}/qr', [InventoryQrController::class, 'item'])->middleware('permission:households.inventory.items.qr')->name('items.qr');

                // Garantías
                Route::post('items/{item}/warranties', [InventoryWarrantyController::class, 'store'])->middleware('permission:households.inventory.items.update')->name('items.warranties.store');
                Route::match(['put', 'patch'], 'items/{item}/warranties/{warranty}', [InventoryWarrantyController::class, 'update'])->middleware('permission:households.inventory.items.update')->name('items.warranties.update');
                Route::delete('items/{item}/warranties/{warranty}', [InventoryWarrantyController::class, 'destroy'])->middleware('permission:households.inventory.items.update')->name('items.warranties.destroy');

                // Regla de reposición
                Route::match(['put', 'post'], 'items/{item}/restock-rule', [InventoryRestockRuleController::class, 'update'])->middleware('permission:households.inventory.items.update')->name('items.restock-rule.update');
                Route::delete('items/{item}/restock-rule', [InventoryRestockRuleController::class, 'destroy'])->middleware('permission:households.inventory.items.update')->name('items.restock-rule.destroy');

                // Relaciones
                Route::post('items/{item}/relations', [InventoryRelationController::class, 'store'])->middleware('permission:households.inventory.items.update')->name('items.relations.store');
                Route::delete('items/{item}/relations/{relation}', [InventoryRelationController::class, 'destroy'])->middleware('permission:households.inventory.items.update')->name('items.relations.destroy');

                // Documentos
                Route::post('items/{item}/documents', [InventoryDocumentController::class, 'store'])->middleware('permission:households.inventory.items.update')->name('items.documents.store');
                Route::post('items/{item}/documents/link', [InventoryDocumentController::class, 'link'])->middleware('permission:households.inventory.items.update')->name('items.documents.link');
                Route::delete('documents/{document}', [InventoryDocumentController::class, 'destroy'])->middleware('permission:households.inventory.items.update')->name('documents.destroy');
                Route::get('documents/{document}/file', [InventoryDocumentController::class, 'file'])->middleware('permission:households.inventory.items.show')->name('documents.file');

                // Fotografías
                Route::post('items/{item}/photos', [InventoryPhotoController::class, 'store'])->middleware('permission:households.inventory.items.update')->name('items.photos.store');
                Route::delete('items/{item}/photos/{photo}', [InventoryPhotoController::class, 'destroy'])->middleware('permission:households.inventory.items.update')->name('items.photos.destroy');
                Route::post('items/{item}/photos/{photo}/primary', [InventoryPhotoController::class, 'primary'])->middleware('permission:households.inventory.items.update')->name('items.photos.primary');
                Route::get('photos/{photo}/file', [InventoryPhotoController::class, 'file'])->middleware('permission:households.inventory.items.show')->name('photos.file');

                // Unidades individualizadas
                Route::get('units/{unit}/qr', [InventoryQrController::class, 'unit'])->middleware('permission:households.inventory.items.qr')->name('units.qr');

                // Préstamos
                Route::get('loans', [InventoryLoanController::class, 'index'])->middleware('permission:households.inventory.loans.index')->name('loans.index');
                Route::post('loans', [InventoryLoanController::class, 'store'])->middleware('permission:households.inventory.loans.store')->name('loans.store');
                Route::post('loans/{loan}/return', [InventoryLoanController::class, 'return'])->middleware('permission:households.inventory.loans.return')->name('loans.return');

            });

            // Tareas de la casa (requiere módulo tasks activo)
            Route::middleware('module:tasks')->prefix('tasks')->name('tasks.')->group(function () {
                Route::get('/', [TasksTaskController::class, 'index'])->middleware('permission:households.tasks.index')->name('index');
                Route::get('calendar', [TasksTaskController::class, 'calendar'])->middleware('permission:households.tasks.calendar')->name('calendar');
                Route::get('create', [TasksTaskController::class, 'create'])->middleware('permission:households.tasks.create')->name('create');
                Route::post('/', [TasksTaskController::class, 'store'])->middleware(['precognitive', 'permission:households.tasks.store'])->name('store');

                // Rutinas
                Route::get('routines', [TasksRoutineController::class, 'index'])->middleware('permission:households.tasks.routines.index')->name('routines.index');
                Route::get('routines/{task}', [TasksRoutineController::class, 'show'])->middleware('permission:households.tasks.routines.show')->name('routines.show');
                Route::post('routines/{task}/start', [TasksRoutineController::class, 'start'])->middleware(['precognitive', 'permission:households.tasks.routines.start'])->name('routines.start');
                Route::post('routines/{task}/pause', [TasksRoutineController::class, 'pause'])->middleware(['precognitive', 'permission:households.tasks.routines.pause'])->name('routines.pause');
                Route::post('routines/{task}/resume', [TasksRoutineController::class, 'resume'])->middleware(['precognitive', 'permission:households.tasks.routines.resume'])->name('routines.resume');
                Route::post('routines/{task}/finish', [TasksRoutineController::class, 'finish'])->middleware(['precognitive', 'permission:households.tasks.routines.finish'])->name('routines.finish');
                Route::post('routines/{task}/archive', [TasksRoutineController::class, 'archive'])->middleware(['precognitive', 'permission:households.tasks.routines.archive'])->name('routines.archive');
                Route::post('routines/{task}/duplicate', [TasksRoutineController::class, 'duplicate'])->middleware(['precognitive', 'permission:households.tasks.routines.duplicate'])->name('routines.duplicate');
                Route::post('routines/{task}/steps/{step}/complete', [TasksRoutineController::class, 'completeStep'])->middleware(['precognitive', 'permission:households.tasks.executions.complete'])->name('routines.steps.complete');

                // Mantenimiento, familia e historial
                Route::get('maintenance', [TasksMaintenanceController::class, 'index'])->middleware('permission:households.tasks.maintenance.index')->name('maintenance.index');
                Route::get('family', [TasksFamilyController::class, 'index'])->middleware('permission:households.tasks.family.index')->name('family.index');
                Route::get('history', [TasksHistoryController::class, 'index'])->middleware('permission:households.tasks.history.index')->name('history.index');
                Route::get('history/{occurrence}', [TasksHistoryController::class, 'show'])->middleware('permission:households.tasks.history.show')->name('history.show');

                // Plantillas
                Route::get('templates', [TasksTemplateController::class, 'index'])->middleware('permission:households.tasks.templates.index')->name('templates.index');
                Route::get('templates/create', [TasksTemplateController::class, 'create'])->middleware('permission:households.tasks.templates.create')->name('templates.create');
                Route::post('templates', [TasksTemplateController::class, 'store'])->middleware(['precognitive', 'permission:households.tasks.templates.store'])->name('templates.store');
                Route::get('templates/{template}', [TasksTemplateController::class, 'show'])->middleware('permission:households.tasks.templates.show')->name('templates.show');
                Route::get('templates/{template}/edit', [TasksTemplateController::class, 'edit'])->middleware('permission:households.tasks.templates.edit')->name('templates.edit');
                Route::match(['put', 'patch'], 'templates/{template}', [TasksTemplateController::class, 'update'])->middleware(['precognitive', 'permission:households.tasks.templates.update'])->name('templates.update');
                Route::delete('templates/{template}', [TasksTemplateController::class, 'destroy'])->middleware(['precognitive', 'permission:households.tasks.templates.destroy'])->name('templates.destroy');
                Route::get('templates/{template}/preview', [TasksTemplateController::class, 'preview'])->middleware('permission:households.tasks.templates.preview')->name('templates.preview');
                Route::post('templates/{template}/use', [TasksTemplateController::class, 'use'])->middleware(['precognitive', 'permission:households.tasks.templates.use'])->name('templates.use');

                // Ejecuciones y finalización
                Route::get('executions/{task}', [TasksExecutionController::class, 'show'])->middleware('permission:households.tasks.executions.show')->name('executions.show');
                Route::post('executions/{task}/start', [TasksExecutionController::class, 'start'])->middleware(['precognitive', 'permission:households.tasks.executions.start'])->name('executions.start');
                Route::post('executions/{task}/pause', [TasksExecutionController::class, 'pause'])->middleware(['precognitive', 'permission:households.tasks.executions.pause'])->name('executions.pause');
                Route::post('executions/{task}/resume', [TasksExecutionController::class, 'resume'])->middleware(['precognitive', 'permission:households.tasks.executions.resume'])->name('executions.resume');
                Route::post('executions/{task}/complete', [TasksExecutionController::class, 'complete'])->middleware(['precognitive', 'permission:households.tasks.executions.complete'])->name('executions.complete');
                Route::post('executions/{task}/progress', [TasksExecutionController::class, 'updateProgress'])->middleware(['precognitive', 'permission:households.tasks.executions.complete'])->name('executions.progress');
                Route::post('executions/{task}/steps/{step}', [TasksExecutionController::class, 'updateStep'])->middleware(['precognitive', 'permission:households.tasks.executions.complete'])->name('executions.steps.update');
                Route::post('executions/{task}/photos', [TasksExecutionController::class, 'uploadPhoto'])->middleware(['precognitive', 'permission:households.tasks.executions.complete'])->name('executions.photos.store');
                Route::delete('executions/{task}/photos/{photo}', [TasksExecutionController::class, 'destroyPhoto'])->middleware(['precognitive', 'permission:households.tasks.executions.complete'])->name('executions.photos.destroy');
                Route::get('executions/{task}/photos/{photo}', [TasksExecutionController::class, 'photo'])->middleware('permission:households.tasks.executions.show')->name('executions.photos.file');
                Route::get('executions/{task}/finalize', [TasksExecutionController::class, 'finalizeShow'])->middleware('permission:households.tasks.executions.finalize')->name('executions.finalize.show');
                Route::post('executions/{task}/finalize', [TasksExecutionController::class, 'finalize'])->middleware(['precognitive', 'permission:households.tasks.executions.finalize'])->name('executions.finalize');

                // Incidencias
                Route::get('incidents', [TasksIncidentController::class, 'index'])->middleware('permission:households.tasks.incidents.index')->name('incidents.index');
                Route::get('incidents/create', [TasksIncidentController::class, 'create'])->middleware('permission:households.tasks.incidents.create')->name('incidents.create');
                Route::post('incidents', [TasksIncidentController::class, 'store'])->middleware(['precognitive', 'permission:households.tasks.incidents.store'])->name('incidents.store');
                Route::get('incidents/{incident}', [TasksIncidentController::class, 'show'])->middleware('permission:households.tasks.incidents.show')->name('incidents.show');
                Route::get('incidents/{incident}/edit', [TasksIncidentController::class, 'edit'])->middleware('permission:households.tasks.incidents.edit')->name('incidents.edit');
                Route::match(['put', 'patch'], 'incidents/{incident}', [TasksIncidentController::class, 'update'])->middleware(['precognitive', 'permission:households.tasks.incidents.update'])->name('incidents.update');
                Route::post('incidents/{incident}/resolve', [TasksIncidentController::class, 'resolve'])->middleware(['precognitive', 'permission:households.tasks.incidents.resolve'])->name('incidents.resolve');
                Route::delete('incidents/{incident}', [TasksIncidentController::class, 'destroy'])->middleware(['precognitive', 'permission:households.tasks.incidents.destroy'])->name('incidents.destroy');
                Route::post('incidents/{incident}/comments', [TasksCommentController::class, 'storeForIncident'])->middleware(['precognitive', 'permission:households.tasks.comments.store'])->name('incidents.comments.store');
                Route::post('incidents/{incident}/photos', [TasksIncidentController::class, 'storePhoto'])->middleware(['precognitive', 'permission:households.tasks.incidents.update'])->name('incidents.photos.store');
                Route::delete('incidents/{incident}/photos/{photo}', [TasksIncidentController::class, 'destroyPhoto'])->middleware(['precognitive', 'permission:households.tasks.incidents.update'])->name('incidents.photos.destroy');
                Route::get('incidents/{incident}/photos/{photo}', [TasksIncidentController::class, 'photo'])->middleware('permission:households.tasks.incidents.show')->name('incidents.photos.file');
                Route::post('incidents/{incident}/tasks', [TasksIncidentController::class, 'linkTask'])->middleware(['precognitive', 'permission:households.tasks.incidents.update'])->name('incidents.tasks.store');
                Route::delete('incidents/{incident}/tasks/{task}', [TasksIncidentController::class, 'unlinkTask'])->middleware(['precognitive', 'permission:households.tasks.incidents.update'])->name('incidents.tasks.destroy');

                // Documentos descargables
                Route::get('documents/{document}', [TasksTaskController::class, 'document'])->middleware('permission:households.tasks.show')->name('documents.file');

                // Tareas (rutas dinámicas al final para no tapar las rutas estáticas)
                Route::get('{task}', [TasksTaskController::class, 'show'])->middleware('permission:households.tasks.show')->name('show');
                Route::get('{task}/edit', [TasksTaskController::class, 'edit'])->middleware('permission:households.tasks.edit')->name('edit');
                Route::match(['put', 'patch'], '{task}', [TasksTaskController::class, 'update'])->middleware(['precognitive', 'permission:households.tasks.update'])->name('update');
                Route::delete('{task}', [TasksTaskController::class, 'destroy'])->middleware(['precognitive', 'permission:households.tasks.destroy'])->name('destroy');
                Route::post('{task}/complete', [TasksTaskController::class, 'complete'])->middleware(['precognitive', 'permission:households.tasks.complete'])->name('complete');
                Route::post('{task}/start', [TasksTaskController::class, 'start'])->middleware(['precognitive', 'permission:households.tasks.start'])->name('start');
                Route::post('{task}/pause', [TasksTaskController::class, 'pause'])->middleware(['precognitive', 'permission:households.tasks.pause'])->name('pause');
                Route::post('{task}/resume', [TasksTaskController::class, 'resume'])->middleware(['precognitive', 'permission:households.tasks.resume'])->name('resume');
                Route::post('{task}/archive', [TasksTaskController::class, 'archive'])->middleware(['precognitive', 'permission:households.tasks.archive'])->name('archive');
                Route::post('{task}/duplicate', [TasksTaskController::class, 'duplicate'])->middleware(['precognitive', 'permission:households.tasks.duplicate'])->name('duplicate');
                Route::post('{task}/reschedule', [TasksTaskController::class, 'reschedule'])->middleware(['precognitive', 'permission:households.tasks.reschedule'])->name('reschedule');
                Route::post('{task}/reassign', [TasksTaskController::class, 'reassign'])->middleware(['precognitive', 'permission:households.tasks.reassign'])->name('reassign');
                Route::put('{task}/rotation', [TasksTaskController::class, 'updateRotation'])->middleware(['precognitive', 'permission:households.tasks.rotations.update'])->name('rotations.update');
                Route::post('{task}/comments', [TasksCommentController::class, 'storeForTask'])->middleware(['precognitive', 'permission:households.tasks.comments.store'])->name('comments.store');
            });

            // Productos
            Route::post('products', [ProductController::class, 'store'])->middleware('permission:products.store')->name('products.store');
            Route::post('products/quick-create', [ProductSearchController::class, 'quickCreate'])->middleware('permission:products.store')->name('products.quick-create');

            // Productos personales
            Route::post('personal-products', [PersonalProductController::class, 'store'])->name('personal-products.store');
        });

        // === Assistant ===
        Route::get('assistant', [AssistantController::class, 'index'])->name('assistant.index');
        Route::post('assistant', [AssistantController::class, 'store'])->name('assistant.store');
        Route::get('assistant/proposals', [AssistantController::class, 'proposals'])->name('assistant.proposals');
        Route::get('assistant/{conversation}', [AssistantController::class, 'show'])->name('assistant.show');
        Route::delete('assistant/{conversation}', [AssistantController::class, 'destroy'])->name('assistant.destroy');
        Route::post('assistant/{conversation}/message', [AssistantController::class, 'sendMessage'])->name('assistant.send-message');
        Route::post('assistant/{conversation}/recipes/{recipeRun}', [AssistantController::class, 'createRecipe'])->name('assistant.create-recipe');
        Route::post('assistant/proposals/{proposal}/accept', [AssistantController::class, 'acceptProposal'])->name('assistant.accept-proposal');
        Route::post('assistant/proposals/{proposal}/reject', [AssistantController::class, 'rejectProposal'])->name('assistant.reject-proposal');
    });

    // === Notificaciones in-app (auth, fuera del gate de hogar) ===
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // === Job Monitoring (workers de cola) ===
    Route::prefix('jobs-monitor')->name('jobs-monitor.')->group(function () {
        Route::get('/', [JobMonitoringController::class, 'index'])->middleware('permission:jobs-monitor.index')->name('index');
        Route::get('jobs', [JobMonitoringController::class, 'jobs'])->middleware('permission:jobs-monitor.jobs')->name('jobs');
        Route::get('jobs/{id}', [JobMonitoringController::class, 'show'])->middleware('permission:jobs-monitor.show')->name('show');
        Route::post('jobs/{id}/retry', [JobMonitoringController::class, 'retry'])->middleware('permission:jobs-monitor.retry')->name('retry');
    });
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';

// Invitación (sin auth, con URL firmada)
Route::middleware([EnsureRegistrationInvitationsEnabled::class.':'.RegistrationChannel::AdminInvitation->value])->group(function (): void {
    Route::get('invitation/{user}', [InvitationController::class, 'show'])->middleware('signed')->name('invitation.show');
    Route::get('invitation/{user}/google', [InvitationController::class, 'googleRedirect'])->middleware(['signed', 'throttle:10,1'])->name('invitation.google.redirect');
    // Google's redirect carries no signature: the callback is authorised by the
    // single-use session marker the signed start route writes instead.
    Route::get('invitation/{user}/google/callback', [InvitationController::class, 'googleCallback'])->name('invitation.google.callback');
    Route::post('invitation', [InvitationController::class, 'store'])->middleware(['signed', 'throttle:registration'])->name('invitation.store');
});
