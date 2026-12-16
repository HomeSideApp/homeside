# views-migration

Migrate the existing HomeSide web views to the new designs in `/home/developer/new-branding-web`, simplest to most complex, adopting the navigation changes and the approved functionality retirements. Tokens, primitives, `DataTable`, `Heading`, `SearchInput` and `ConfirmDialog` were already migrated on `feat/new-branding-components` (5e788eb..6b6a987).

## Specs

S1 — Designs are the 22 light screens in `/home/developer/new-branding-web/*_web/code.html`; dark variants reuse the existing dark tokens. Migration order is simplest → most complex as laid out in `## Tasks`.

S2 — Navigation: "Todo como en el diseño". `admin/Categories` (`categor_as_de_cat_logo_web/code.html:413` `#category-modal`), `admin/Products` (`productos_de_cat_logo_web/code.html:402`) and `lists/Index` (`mis_listas_web/code.html:411` `#new-list-modal`) create/edit live in modals inside their Index pages; the Create/Edit pages and their routes are removed (`routes/web.php:228-233` categories, `:249` products, `:359,427` lists create). `settings/Profile` absorbs password change (`perfil_y_configuraci_n_web/code.html:501,750`) and AI providers (`:530` `#ai-modal`); `settings/Security` and `settings/AiProviders` pages/routes are removed. `crear_usuario`, `crear_rol`, `a_adir_gasto`, `editar_gasto`, `editor_de_receta` stay standalone pages. Deletes use `ConfirmDialog`.

S3 — Views without a design stay intact ("Dejarlas intactas por ahora"): auth (15), contacts (5) + `households/contacts/Index`, assistant (3), jobs-monitor (3), economy Accounts/PaymentMethods/imports/Show, recipes Import/collections, admin Translations/AiUsage/PersonalProducts/registrations/AiProviders, catalog/SearchModels, households Create/Select/Show/Wizard/settings/AiProviders. Exception: the settings pages removed per S2.

S4 — 2FA: "Conservar 2FA en la pestaña Seguridad" — the redesigned Perfil Seguridad tab keeps 2FA/OTP setup and recovery codes (`TwoFactorStatus`, `auth/OtpSetup`, `auth/OtpRecoveryCodes` routes/flows) alongside the design's linked accounts, password modal and delete account.

S5 — Recipes: "Conservar IA, portada y WYSIWYG" — the redesigned editor keeps the AI generator, cover image upload, Cooklang WYSIWYG editor and sub-recipe references. Retired: public flag, collections select, per-step images, Import/Collections links in the index, index filters + pagination, duplicate/share/export Cooklang in the viewer.

S6 — Rest of retirements: "Aprobar todos los retiros listados". Economy index loses stats cards, search/filters, delete + detail view with attachments and import entries; transaction form loses `destination`, free `currency`, scope, recurrence weekdays/end and linked contact in edit; dashboard loses `HouseholdComparisonCard`, `DashboardAccountsCard`, `DashboardAnalytics`, `DashboardAlerts`; roles lose edit/delete actions (keeps "Ver permisos"); users lose the approval dialog with mandatory role, unsuspend/unblock, delete-and-block with reason and the block-reason dialog; products lose the category filter; shopping lists lose scope/household filters and item `store`/`addedBy`/separate unit; `admin/registrations` stays intact without the link from users.

S7 — Design-only: "Placeholder UI + checklist derivado". "Planes" admin nav item + empty placeholder page (no backend); "Liquidar mes" rendered disabled/coming soon; empty-dashboard onboarding checklist derived from real data ("Añade tu primer producto", "Guarda o crea una receta", "Invita a quien convive contigo", counter "0 de 3 completados"). Existing flags reused for the Perfil toggles: `households_enabled` ("Usar hogares"), `shares_personal_products` ("Compartir productos personales"), `allow_cloud_ai` + `ai_receipt_consent_at` ("Analizar tickets con IA fuera de este servidor"), `AiProviderModule::ImageGeneration` pill ("Generación de imágenes").

S8 — Design additions to implement: recipe viewer "Añadir a la compra"; cook mode "Pantalla activa" keep-awake badge; shopping list grid/list toggle and delete item inside the item modal; households index "Unirse con código"; roles table "Tipo" column; household settings member role select + remove, invite-code regeneration, email invite and danger zone; dashboard recipe of the day.

S9 — Verification: `npm run build`, `types:check`, prettier on touched files, eslint (root in container if the storage EACCES reappears), affected PHPUnit tests and Pint for PHP changes. No test asserts Tailwind classes.

## Tasks

- T1 (S1,S2,S3,S6) `admin/Categories`: Index per `categor_as_de_cat_logo_web`, create/edit modal with color swatch, delete via `ConfirmDialog`, remove Create/Edit pages + routes — route: worker — commit: —
- T2 (S1,S2,S6) `admin/Products`: Index per `productos_de_cat_logo_web` (no category filter), create/edit modal with icon grid, remove Create/Edit pages + routes — route: pending — commit: —
- T3 (S1,S2,S6) `lists/Index` per `mis_listas_web`: new-list modal, remove `lists/Create` page + both routes, drop scope/household filters — route: pending — commit: —
- T4 (S1,S6) `economy/Create` + `Edit` per `a_adir_gasto_web`/`editar_gasto_web` with S6 field removals — route: pending — commit: —
- T5 (S1,S2) `admin/Users/Create` per `crear_usuario_web`; `admin/Roles/Create` per `crear_rol_web` — route: pending — commit: —
- T6 (S1,S5) `recipes/Create` + `Edit` per `editor_de_receta_web` keeping AI/cover/WYSIWYG/sub-recipes; `recipes/Index` + `HouseholdIndex` per `recetas_web` without filters/pagination/Import/Collections links — route: pending — commit: —
- T7 (S1,S2,S4,S7) `settings/Profile` Perfil tabs General / Privacidad e IA / Seguridad: merged password modal, AI providers modal, 2FA/OTP kept, toggles wired, delete account; remove Security/AiProviders routes — route: pending — commit: —
- T8 (S1,S2,S6,S8) `admin/Users/Index`, `admin/Roles/Index`, `households/Index`, `households/settings/Edit` — route: pending — commit: —
- T9 (S1,S6,S7,S8) `households/Dashboard` (dashboard + empty + checklist + recipe of day), `economy/Index` + `PersonalIndex` (gastos, Liquidar mes disabled) — route: pending — commit: —
- T10 (S1,S6,S8) `lists/Show` + item modals (`lista_de_la_compra`, `editar_producto_compra`) — route: pending — commit: —
- T11 (S1,S5,S8) `recipes/Show` (visualizador), `recipes/Cook` (modo cocina) — route: pending — commit: —
- T12 (S7,S8) design-only leftovers: Planes placeholder page/nav, cook keep-awake, households join-by-code, roles "Tipo" — route: pending — commit: —

## Log

L1: vale vamos a preparar un plan de actualizacion de las vistas que existen, haz un analisia de todas las que hay y vamos ir actualizandolas, de mas sencillas a mas complejas, hay algunas que se han cambiado tambien la navegacion por ejemplo la creacion de categorias de productos ya no tiene una vista solo para crear si no que es un modal, asi quw analiza todos esos cambios y si falta alguna funcionalidad implementada actualmente dimelo por si hay que retirarla o actualizar la vista nueva.
L2: Decisiones: navegación = "Todo como en el diseño"; vistas sin diseño = "Dejarlas intactas por ahora"; funcionalidad ausente en diseños = "Retirar lo que el diseño no muestre"; design-only = "Implementar todo".
L3: Ajustes a L2: 2FA = "Conservar 2FA en la pestaña Seguridad"; recetas = "Conservar IA, portada y WYSIWYG"; resto de retiros = "Aprobar todos los retiros listados"; design-only = "Placeholder UI + checklist derivado".
L4: Evidence — 8 designs contain dialogs: `categor_as_de_cat_logo_web` (`#category-modal`), `productos_de_cat_logo_web`, `mis_listas_web` (`#new-list-modal`), `lista_de_la_compra_web` + `editar_producto_compra_web` (`#item-edit-modal`), `perfil_y_configuraci_n_web` (`#ai-modal` + password modal), `ajustes_del_hogar_web` (`#delete-modal-web`), `modal_de_confirmaci_n_web`.
L5: Evidence — dead renders: `app/Http/Controllers/Web/ProductController.php:28` renders missing `products/Index`; `app/Http/Controllers/Admin/AdminProductController.php:106` renders missing `admin/Products/Pending`.
L6: Start point — branch `feat/views-migration` created from `feat/new-branding-components`; Categories controller `app/Http/Controllers/Admin/AdminCategoryController.php` renders Create (`:55`) and Edit (`:83`); no tests reference `categories.create`/`categories.edit` today.
