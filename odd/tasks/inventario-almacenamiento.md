# inventario-almacenamiento

New household-only **Inventario y almacenamiento** module: inventory of objects/assets/consumables, hierarchical storage
locations with QR codes, loans and returns, stock/restock rules tied to household shopping lists, warranties,
maintenance, incidents, documents/photos, economy links, web notifications + email alerts. Web is 100% Inertia
(Precognition validation, no API calls); API v1 mirrors the module for mobile. Branch
`feat/inventario-almacenamiento` stacked on `develop`.

## Design sources (downloaded 2026-12-24 from Stitch project 2764483313725490732)

Under `/home/developer/new-branding-web/inventario_*` (copies in `/home/developer/stitch-reference/designs/inventario/`):
- `inventario_ubicaciones_web(_oscuro)` — main “Inventario y ubicaciones”: KPIs, filters (category, estado/garantías),
  cards/table toggle, location tree, selected location panel, object list/cards, multi-select bar, modals: QR scanner
  (`#qr-scan-modal`), archive (`#web-archive-modal`), move object (`#move-location-modal`).
- `inventario_add_edit_web(_oscuro)` — add/edit item (basic + optional blocks + modals: warranty, maintenance task,
  restock rule, create & link item, choose location, create and link).
- `inventario_detalle_web(_oscuro)` — item detail (tabs General/Ubicaciones/Info técnica/Mantenimiento/Economía/
  Garantías/Documentación/Componentes/Consumibles/Historial; actions move, add info, life cycle: individualize units,
  register incident, restock config, archive; modals `#move-location-modal`, `#individualize-modal`, `#incident-modal`,
  `#restock-modal`, `#retire-modal`, `#asset-modal`, `#doc-preview-modal`).
- `inventario_prestamos_web(_oscuro)` — loans & returns (`#wl-quick-contact-modal`).
- `inventario_ubicacion_edit_web(_oscuro)` — create/edit location form.
- `inventario_ubicacion_show_web(_oscuro)` — location detail (`#assign-modal`).
- `inventario_ubicacion_move_web(_oscuro)` — move location (`#move-confirm-modal`).
- `inventario_mover_objeto_mobile` — mobile move object reference (quantity to move, notes).

## Specs

- S1 (original request, verbatim): "Hay que implementar un nuevo modulo este modulo solo se usara dentro de los hogares es un modulo de inventario y almacenamiento tienes las vistas ya creadas en stitch para generar el resto de las cosas, tiene que tener DTO, RequestForm, API, precognition, la web tiene que funcionar todo con inertia no se llama a la API. Hay muchas cosas que se hacen mediante modales, bajate las plantillas de stitch analizalas, pregunta lo que necesitas y muestrame que base de datos vas a realizar y flujos."
- S2 (user decisions, verbatim): "1 - dos entradas, 2 - si, 3 - personalizable, faltara una vista donde mantenerlas mismo diseño que la lista de usuarios y tiene que ser a nivel del hogar, cuando se crea un hogar se propaga el seed inicial para el hogar. 4 tu propuesta. 5 unificamos archivar/retirar 6. Acción manual si se llega al umbral se agrega a una lista del hogar que este configurada para ese elemento del inventario. 7 los dos y la propuesta. 8 lo que propones. 9 Prestamos desde la agenda, si no lo tienes en la agenda hay una creación rapida desde el sistema de prestamos diseñado. 10 Ambos tiene que ser notificación en la web y notificación por email. 11 en php ya esta bacon/bacon-qr-code para el OTP si no recuerdo mal. La camara la manera nativa o entrada manual, no hay fallback a JS que se actualice la gente el navegador. 12 tu propuesta 13 como propones. 14 si. 15 si. 16 Tambien intervalo personalizable. 17 lo que dicen los diseños."
  Consolidated decisions: (1) two sidebar entries: **Inventario** and **Almacenamiento**; (2) item quantities split in
  location lots + optional individualized unit records with own QR/serial; (3) per-household customisable categories
  with a maintenance page using the users-list design, initial seed propagated on household creation and backfilled for
  existing households; (4) fixed i18n unit enum + decimal quantities; (5) single unified archive/retire action;
  (6) stock is adjusted manually, and when the threshold is reached the item is added to the household shopping list
  configured on that inventory item; (7) costs stored + optional link to existing economy expense AND “new expense”
  creates a linked transaction; (8) own inventory documents with “link existing” support; (9) loans use personal agenda
  contacts with quick contact creation from the loans modal; (10) alerts notify both in-app (database + web UI) and
  email; (11) QR generated server-side (bacon/bacon-qr-code — not currently installed; add it) and web scanning uses
  native BarcodeDetector or manual code input only, no JS scanning library; (12) module enabled by default, profiles:
  Admin/Member write, Buyer/Reader read; owner is metadata visible to all members with access; (13) auto-created
  “Vivienda” root location, occupancy = number of distinct objects/lots in the location; (14) incidents with
  impact/status/resolution/cost and out-of-service impact affecting item effective state; (15) QR formats: item
  `HS-INV-0001` sequential per household, location `LOC-...`, `homeside://` URLs and printable labels; (16) maintenance
  frequencies fixed + custom interval; (17) totals/costs as designs show (cumulative cost, no extra inventory value KPI).
- S3 — Module & access: `HouseholdModule::Inventory = 'inventory'`; `config/household_modules.php` adds module
  (label/description/icon, features, optional info dependencies on `shopping_lists`/`economy`); enabled by default;
  `HouseholdAccessProfile::permissions()` and member access UI add `inventory` (`write` for Admin/Member, `read` for
  Buyer/Reader); `HouseholdAccess::routeDecision` routes `households.inventory.*` through `allows(..., 'inventory', $write)`;
  `households.inventory.*` route names registered in `RolesAndPermissionsSeeder` (+ admin role as per existing economy
  pattern) and labels in `lang/en-US/permissions.php` / `lang/es-ES/permissions.php`; sidebar gets two entries
  **Inventario** (`/households/{h}/inventory`) and **Almacenamiento** (`/households/{h}/inventory/storage`) gated by
  module + permission.
- S4 — Database (new tables; see actions contract in tasks):
  - `inventory_categories`: household_id FK cascade, name, slug (unique per household), icon, color, kind
    (`object|asset|consumable|spare|accessory`), sort_order, timestamps; unique(household_id, name). Default seed
    list propagated when a household is created (`CreateHousehold`) and backfilled for existing households (migration):
    Herramientas, Electrodomésticos, Electrónica, Instalaciones, Menaje, Consumibles y limpieza, Ocio, Accesorios,
    Recambios (i18n-resolved names, kind mapping, icons/colors).
  - `inventory_locations`: household_id, parent_id nullable self FK, name, type (`home|floor|room|cupboard|shelf|tray|
    drawer|box|garage|storage|custom`) + custom_type nullable, path materialised ancestry, depth, description,
    capacity_slots nullable, photo_path nullable, qr_code unique, sort_order, last_reviewed_at nullable, created_by
    nullable, timestamps. One root `home` location per household (named after the household, “Vivienda” fallback, auto-created at household creation /
    backfill; non-deletable and non-movable); duplicate name forbidden among siblings; deleting a location requires it
    to be empty (no children, no lots, no individualized units); moving a location updates `path`/`depth` of its whole
    subtree and rejects moving into itself or a descendant.
  - `inventory_items`: household_id, category_id FK, name, description, code (`HS-INV-0001` sequential per household,
    unique), barcode nullable, quantity decimal(10,2) (bulk quantity in lots; total stock also counts individualized
    units), unit string (`unit|box|liter|kilogram|gram|pack|set|meter`), condition (`new|good|fair|needs_repair|
    out_of_service`), lifecycle_status (`active|archived`), archived_at/archive_reason/replaced_by_item_id nullable,
    owner_type (`household|member`), owner_member_id nullable FK household_members, tags JSON array, manufacturer,
    model, serial_number, manufacturer_ref, manufactured_at nullable, manufacturer_url nullable, specs JSON nullable,
    acquired_at nullable, purchase_price_minor nullable, currency nullable, supplier nullable, acquisition_method
    (`purchase|gift|donation|inheritance|other`) nullable, condition_at_acquisition (`new|used|refurbished`) nullable,
    economic_transaction_id nullable FK, installed_at/commissioned_at/installer_name/installation_cost_minor/
    installation_economic_transaction_id nullable, notes nullable, last_reviewed_at nullable, created_by nullable,
    timestamps.
  - `inventory_item_locations`: inventory_item_id, location_id, quantity decimal(10,2), notes nullable, timestamps;
    unique(item, location) — quantity lots for item movement/repartition.
  - `inventory_item_units`: inventory_item_id, location_id nullable, qr_code unique, serial_number nullable,
    condition nullable, notes nullable, timestamps — individualized units.
  - `inventory_item_relations`: inventory_item_id, related_item_id, type (`part_of|accessory|installed_with|consumable|
    spare`), quantity nullable, replacement_interval_days nullable, notes nullable, timestamps (no self relation).
  - `inventory_warranties`: inventory_item_id, name, provider nullable, starts_at nullable, expires_at nullable,
    coverage_terms nullable, reminder_days_before default 30, is_active default true, document_id nullable FK, timestamps.
  - `inventory_maintenance_tasks`: inventory_item_id, name, frequency (`monthly|quarterly|semiannual|annual|one_time|
    custom`), interval_value nullable, interval_unit nullable (`day|week|month|year`), next_due_at nullable,
    responsible_member_id nullable (null = household shared), reminder_days_before default 7, notes nullable,
    is_active default true, last_completed_at nullable, timestamps.
  - `inventory_maintenance_logs`: inventory_item_id, maintenance_task_id nullable, completed_at, completed_by nullable,
    cost_minor nullable, currency nullable, notes nullable, economic_transaction_id nullable, timestamps.
  - `inventory_incidents`: inventory_item_id, title, occurred_at, impact (`out_of_service|limited|preventive`),
    description nullable, status (`open|resolved`) default open, resolved_at nullable, resolution_notes nullable,
    cost_minor nullable, currency nullable, economic_transaction_id nullable, reported_by nullable, timestamps.
  - `inventory_loans`: inventory_item_id, quantity decimal(10,2), contact_id nullable FK contacts nullOnDelete,
    borrower_name, loaned_at, expected_return_at nullable, returned_quantity decimal(10,2) default 0, returned_at
    nullable, notes nullable, created_by nullable, timestamps.
  - `inventory_restock_rules`: inventory_item_id unique, min_quantity, target_quantity nullable, warning_threshold
    nullable, default_shopping_list_id nullable FK shopping_lists nullOnDelete, alerts_enabled default true,
    auto_add_to_shopping_list default true, last_alerted_at nullable, timestamps.
  - `inventory_documents`: inventory_item_id, kind (`invoice|manual|certificate|warranty|photo|other`), title nullable,
    disk, path, mime nullable, size nullable, uploaded_by nullable, linked_document_type/linked_document_id nullable
    (morph to existing EconomicDocument/EconomicTransactionAttachment), timestamps.
  - `inventory_item_photos`: inventory_item_id, disk, path, sort_order, is_primary default false, uploaded_by nullable,
    timestamps.
  - `inventory_activity_log`: household_id, subject_type/subject_id nullable morph (item/location), actor_id nullable,
    type, description nullable, meta JSON nullable, created_at.
  - `inventory_alert_dispatches`: household_id, alert_key unique, dispatched_at — dedupe for scheduled/immediate alerts.
  - `list_items` adds nullable `inventory_item_id` FK inventory_items nullOnDelete (restock traceability).
- S5 — Web pages/routes (Inertia only; every write FormRequest with Precognition, DTOs `app/Data/Inventory`,
  Actions `app/Actions/Inventory`, Resources `app/Http/Resources/Inventory`):
  - `GET households/{h}/inventory` (`households.inventory.index`) → `inventory/Index.vue` (main “Inventario y
    ubicaciones” design): KPIs, filters, view toggle, location tree + selected location panel, object cards/table,
    multi-select bar, modals QR scanner, archive, move object; quick buttons nueva ubicación / añadir objeto / escanear QR.
  - `GET households/{h}/inventory/storage` (`households.inventory.storage.index`) → `inventory/Storage.vue`
    (Almacenamiento entry: location tree + location workspace reusing components, nuevas ubicaciones / mover / abrir detalle).
  - `GET households/{h}/inventory/locations/{location}` (`households.inventory.locations.show`) → `inventory/Locations/
    Show.vue` (location detail design: header/breadcrumb/QR/print/edit/move, tabs Resumen/Contenido/Sububicaciones/
    Historial, add existing items modal multi-select, create sublocation).
  - Locations create/edit/delete/move via modals → `POST/PUT/DELETE households/{h}/inventory/locations`,
    `POST .../locations/{location}/move`, bulk assign `POST .../inventory/move` (move items/lots to a location).
  - `GET .../inventory/items/create` and `.../items/{item}/edit` → shared `inventory/Items/Form.vue` (all blocks/modals
    per design); `POST .../items`, `PUT .../items/{item}`.
  - `GET .../inventory/items/{item}` (`households.inventory.items.show`) → `inventory/Items/Show.vue` (detail design,
    tabs, actions); `POST .../items/{item}/archive` (unified archive/retire with reason + optional replacement item +
    notes), `POST .../items/{item}/move` (quantity/unit moves with lots), `POST .../items/{item}/individualize`,
    warranty CRUD endpoints, maintenance task CRUD + complete endpoint, incident store/update/resolve, restock rule
    upsert, relations store/delete, documents upload/store/delete, photos upload/delete/primary.
  - `GET .../inventory/loans` (`households.inventory.loans.index`) → `inventory/Loans.vue`; `POST .../loans` (contact_id
    or free-text borrower_name or new_contact name+phone/email creating a personal agenda contact), `POST .../loans/
    {loan}/return` (partial/full quantity).
  - `GET .../inventory/categories` (`households.inventory.categories.index`) → `inventory/Categories/Index.vue` (same
    table pattern as Users list: search, footer, columns name/icon/color/kind/items count/actions, create/edit modal,
    delete confirm); POST/PUT/DELETE categories (household admins manage; members with inventory access read).
  - QR: `GET .../inventory/scan?code=` resolves item/location and redirects (or back with error); QR SVG routes
    `.../inventory/items/{item}/qr` and `.../locations/{location}/qr`; printable label modal (window.print) for item and
    location (design formats `HS-INV-0001`, `LOC-...`, `homeside://...`).
  - Stock: manual quantity adjustment endpoint `POST .../items/{item}/stock` (delta/set + reason/notes); when the
    resulting total stock reaches the rule's min/threshold (<= min_quantity or <= warning_threshold), if the rule has a
    configured household shopping list and auto_add_to_shopping_list, add a pending `list_items` row linked by
    `inventory_item_id` (skip if a pending row for the item already exists; quantity = target_quantity ?? 1, unit text,
    custom_name = item name); low-stock alert/notification; history log entry.
  - Economy: acquisition/installation/maintenance completion/incident forms accept stored cost (minor/currency) and
    optional linked existing transaction OR "new expense" payload creating an `EconomicTransaction` (household shared
    by default, category optional) and linking it; item detail exposes cumulative cost and “open expense”.
- S6 — API v1 parity: `/api/v1/households/{household}/inventory/...` endpoints mirroring all web resources/actions
  (index/tree, items CRUD/archive/move/individualize/stock, lots, units, relations, warranties, maintenance tasks/logs,
  incidents, loans/return, restock rule, documents/photos, locations CRUD/move/scan, categories CRUD, scan lookup JSON,
  QR code/url JSON) with DTOs/Requests/Actions shared with web, resources under `Api/V1`, tests.
- S7 — Alerts/notifications: Laravel notifications with `database` + `mail` channels for: warranty expiring soon/expired
  (reminder_days_before), maintenance due soon/overdue (reminder_days_before), low stock (restock rule alerts_enabled),
  overdue loans. Recipients: household members with inventory access (plus responsible member first for maintenance);
  dedupe via `inventory_alert_dispatches`; scheduler command daily (`inventory:notify-due`) plus immediate dispatch on
  relevant stock/loan changes; web UI notification bell/dropdown in the app shell (Inertia shared unread count/list,
  mark read / mark all read web routes, clicking opens the inventory item) and email notifications (MailMessage).
- S8 — QR/scanning: server QR generation using `bacon/bacon-qr-code` (install dependency), SVG output; web scanner modal
  uses native `BarcodeDetector` when available with camera + always manual code input (no JS QR library/fallback);
  unknown codes return a validation error message.
- S9 — Tests/gates/verification: DTO/action unit tests, web feature tests (precognition validation, policies/module
  access, CRUD/modals, archive, moves, individualize, stock+shopping list integration, loans/returns, incidents,
  warranties/maintenance, economy links, notifications database+mail+scheduler, categories seeding/backfill, QR/scan),
  API v1 tests, i18n en-US/es-ES, sidebar/nav updates, existing tests updated for new module/access changes, Pint,
  PHPStan, JS lint/format/types/build, browser verification of the main flows (light/dark captures).

## Tasks

- T1 (S3,S4 core) backend foundation: composer dep bacon/bacon-qr-code + QR service; migrations for all inventory
  tables + list_items column; models/enums/factories; module config/enum/access profile/routeDecision/seeders
  permissions+labels; default categories + root location seeding on CreateHousehold + backfill migration; DTOs/requests/
  resources (precognition-ready); tests — route: worker — commit: 0b2515d
- T2 (S4,S5 actions + web backend) backend actions & web controllers/routes/props for inventory index/storage/items/
  locations/categories/loans/scan/QR/stock/uploads/relations/warranties/maintenance/incidents/economy links + category
  & location modals endpoints; feature tests — route: worker — commit: 0b2515d
- T3 (S5 notifications/alerts backend) notification classes (database+mail), dispatch service, daily command, web
  notifications UI routes + Inertia shared props/bell backend, mark read; tests — route: worker — commit: 0b2515d
- T4 (S6) API v1 parity controllers/routes/resources + tests — route: worker — commit: e0105c4
- T5 (S5,S8 frontend A) sidebar two entries + main Inventario y ubicaciones page + Storage page + shared tree/location
  panel + QR scanner modal + archive/move object modals + location detail page + location create/edit/move/assign
  modals + categories management page — route: worker — commit: 9afa8d4
- T6 (S5,S7,S8 frontend B) item create/edit form with all blocks/modals + item detail page with tabs/actions/modals
  (move, individualize, incident, restock, archive, warranty, maintenance) + loans page/modals + notification bell UI +
  printable QR labels + i18n + e2e page objects — route: worker — commit: 9afa8d4
- T7 (S9) verify: full inventory tests + affected suites, gates, browser captures/flows light/dark — route: worker+inline
  — commit: 5b92b93 (docs)
- T8 (follow-up gaps backend) location tags + photo upload/remove (web+API), extended state filters (warranty/maintenance/incidents), linkable documents candidates + prop, categories server pagination/search, loan stats, lot preservation on item update — route: worker — commit: e987abc
- T9 (follow-up gaps frontend) location tags/photo UI, main filter tokens, link-existing document picker, categories server-paginated table, loans stats, item edit lot-safe payload, i18n — route: worker — commit: 7997bbf

## Log

- L1 (user request, verbatim): "Hay que implementar un nuevo modulo este modulo solo se usara dentro de los hogares es un modulo de inventario y almacenamiento tienes las vistas ya creadas en stitch para generar el resto de las cosas, tiene que tener DTO, RequestForm, API, precognition, la web tiene que funcionar todo con inertia no se llama a la API. Hay muchas cosas que se hacen mediante modales, bajate las plantillas de stitch analizalas, pregunta lo que necesitas y muestrame que base de datos vas a realizar y flujos."
- L2 (user decisions, verbatim): "1 - dos entradas, 2 - si, 3 - personalizable, faltara una vista donde mantenerlas mismo diseño que la lista de usuarios y tiene que ser a nivel del hogar, cuando se crea un hogar se propaga el seed inicial para el hogar. 4 tu propuesta. 5 unificamos archivar/retirar 6. Acción manual si se llega al umbral se agrega a una lista del hogar que este configurada para ese elemento del inventario. 7 los dos y la propuesta. 8 lo que propones. 9 Prestamos desde la agenda, si no lo tienes en la agenda hay una creación rapida desde el sistema de prestamos diseñado. 10 Ambos tiene que ser notificación en la web y notificación por email. 11 en php ya esta bacon/bacon-qr-code para el OTP si no recuerdo mal. La camara la manera nativa o entrada manual, no hay fallback a JS que se actualice la gente el navegador. 12 tu propuesta 13 como propones. 14 si. 15 si. 16 Tambien intervalo personalizable. 17 lo que dicen los diseños."
- L3 (designs): Stitch project 2764483313725490732 now has 154 screens; 19 inventory HTMLs downloaded into `new-branding-web/inventario_*` and `stitch-reference/designs/inventario/`. Existing contacts (`SaveLocalContact`), shopping lists (`AddListItem`), economy transactions, notifications database table and `interactivity/image` available for reuse; `bacon/bacon-qr-code` is NOT in composer.lock yet (must be added).
- L4 (result T1): `bacon/bacon-qr-code` ^3.1 installed; 16 inventory tables + `list_items.inventory_item_id` + `notifications.notifiable_id` UUID migration (2026_12_25_000012); 15 enums; 16 models; QR/code generators (`HS-INV-0001`, `LOC-<TYPE3>-<NN>`); `HouseholdModule::Inventory`, config module, access profile (Admin/Member write, Buyer/Reader read), routeDecision prefix, 32 route permissions + labels; per-household default 9 categories + root `home` location seeded in `CreateHousehold` and backfilled in migration; factories; tests 37 inventory + 94 affected green; PHPStan/Pint clean.
- L5 (result T2): all domain actions/DTOs/FormRequests (precognition-safe)/Resources: categories, locations tree/CRUD/move/assign, items CRUD/archive/move/individualize/stock, relations, warranties, maintenance tasks/logs/complete, incidents, loans/return (contact/free text/new contact), documents/photos, economy link resolver (existing/new expense), scan resolver, activity log, low-stock event + shopping-list injection on manual stock threshold with dedupe. Inventory suite 85 passed / 888 assertions; PHPStan/Pint clean.
- L6 (result T3): web routes/controllers/Inertia props for inventory pages & modals, QR SVG + scan redirect, categories admin-only writes, inventory notifications (database+mail queued, dedupe via inventory_alert_dispatches, daily `inventory:notify-due` scheduled, immediate low-stock listener), Inertia shared `notifications` prop + read/read-all routes. Tests 195 passed / 2700 assertions incl API/focused; PHPStan/Pint clean.
- L7 (result T4): 49 API v1 routes `api.v1.households.inventory.*` (locations, items/subresources, loans, categories, scan/QR) reusing shared actions/resources; 22 new API tests; full Api/V1 suite 364 tests / 2084 assertions green; PHPStan/Pint clean.
- L8 (result T5/T6): frontend sidebar entries Inventario/Almacenamiento gated by module+permission; main Index, Storage, Locations/Show, Categories/Index (DataTable like Users), shared tree/panel/location modals/QR label/assign/QR scanner (native BarcodeDetector + manual, no JS lib), item Create/Edit/Show with all design blocks/modals (warranties, maintenance, incidents, restock, relations/consumables, documents/photos, individualize, move units, stock adjust, archive, item QR label), Loans page + loan/return/quick-contact modals, NotificationBell in shell layouts, types/lib/helpers, full en-US/es-ES copy (750 inventory.* keys audited), household modules/access UI updated with inventory area/icon/warnings. Parent fixes: `UpdateHouseholdMemberPermissionsRequest` allow-list includes inventory; UpdateInventoryItem clears acquisition/installation economy links when explicitly sent null (test added); ItemCard title visibility (wrap/break-words) fixed; `?location_id` prefill for “Nuevo objeto aquí”; e2e-06 profile `module_access` expectations include inventory. lint/format/types/build green.
- L9 (verify): PHP verification batch 209 passed / 2748 assertions (Inventory Feature/Unit + Api/V1/Inventory + HouseholdPermissionsTest + HouseholdModuleServiceTest + UpdateHouseholdSettingsTest + DashboardTest + HouseholdMemberPermissionApiTest); Pint/PHPStan clean; JS gates green. Browser verification (Chromium, testing_e2e, temporary spec deleted): full inventory flow executed end-to-end — sidebar entries, index/KPIs/tree/empty state, categories modal, location create/sublocation/QR label/move with breadcrumb update, item create (tags/price/new-expense economy link), restock rule → manual stock adjust → low-stock + shopping-list auto-add, incident out_of_service chip, warranty + maintenance task, individualize unit QR, move lot, archive, loans quick-contact + full return, filters/cards-table toggle/multi-select bulk move/archive, QR scanner valid/invalid manual codes, notification bell unread/dropdown/mark-all-read after queue flush, settings modules/access. Captures: `inv-{index-empty,index,index-dark,categorias,location,location-qr,mover-ubicacion,item-detalle,item-detalle-dark,item-acciones,prestamos,scanner,notificaciones,ajustes}-*.png`. Remaining known gaps: location tags/photo upload (no schema/endpoint; omitted), warranty/maintenance filter presets map to supported backend filters, procurement link-existing document uses manual source UUID (props lack selectable economic documents), categories page unpaginated (table disables per-page), loans KPIs derive from recent returns list, CreateLinkedItemModal does a web POST fetch (not API) to resolve new item id, manage-block mutations on Edit redirect to Show (unsaved basic edits lost). Alerts are queued (database queue) so bell needs queue worker; production already uses queues.
- L10 (user decisions, verbatim): "1 - si, 2 - si, 3 -si, 4 - si en el back, 5 - si, 6- esperar a pruebas reales, 7 - esperae a pruebas reales, 8 - si, 9 - esperar a pruebas realea"
  Implemented in follow-up: (1) location tags JSON + photo upload/delete/serve endpoints + modal/detail UI; (2) state filters warranty_active/warranty_soon/warranty_expired/maintenance_due/maintenance_overdue/incidents on web+API item lists; (3) selectable linkable documents picker (economic documents + transaction attachments of the household) via `linkable_documents` prop; (4) categories server-side pagination + search on web+API; (5) loan stats prop (active/overdue/returns this week/completed); (8) item update only consolidates/cross-lot reconciles when the primary location actually changes; (6/7/9) deferred until real tests.
- L11 (gap follow-up verification): PHP suites 226 passed / 3254 assertions (Inventory Feature+Unit+Api/V1 + HouseholdPermissions + HouseholdModuleService + UpdateHouseholdSettings + Dashboard + HouseholdMemberPermissionApi) exit 0; Pint/PHPStan clean; JS lint/format/types/build green. Browser verification (Chromium, testing_e2e, temporary spec deleted): 6/6 gap flows passed — location tags+photo create/render/remove; state filters (warranty_soon includes / warranty_expired excludes); linkable document picker search/select/link; categories server pagination (12 rows, per_page selector, search, page 2); loan stats KPIs matching backend; multi-lot preservation after rename (lots 3 + 2 kept). Captures: `invgap-{location-photo-tags,filtro-garantia,link-document,categorias-paginadas,prestamos-stats,multilote-editado}-light.png`. Gaps 6 (nested create-and-link), 7 (preserveState/back on block modals) and 9 (bulk change state) remain deferred for real testing per user decision L10.

## Round 3 — review fixes (branch feat/inventario-ajustes)

- L12 (user request, verbatim): "En el inventario he visto varias cosas:
- hay dos entradas de menú siendo necesario solo 1 esta inventario y almacenamiento y con el dashboard de inventario tienes toda la información 
En los detalles de un elemento del inventario el breadcumb no funciona
Las categorías de los elementos del inventario salen en ingles no están usando el i18n
Falta una vista donde pueda configurar dichas categorías y que información adicional se tiene que activar si hago click en el botón de sugerencias, esta va al menú del admin.
Cuando creo un elemento nuevo hay información adicional que no puedo guardar hasta que no esta creado y tengo que ir a editar como los documentos, fotos, mantenimiento, Control de existencias y reposición
Al crear un elemento no se esta usando el calendario del sistema de diseños
Al crear un elemento no se esta respetando el diseño del stitch de -> Inventario — Añadir / Editar objeto (Web)
Los menos lateras que salen en stitch ignoradlos

Haz una revisión profunda del modulo con lo que hay en stitch y lo que hay construido mas lo que te dije y corrige todo lo que veas si tienes dudas avísame"
- L13 (user decision via choice, verbatim): "Solo Admin plataforma (global): Una única vista en Admin (plataforma) que define categorías y bloques sugeridos; todos los hogares usan esa configuración (sin página editable por hogar)."
- Stitch prototype-only artifacts to ignore: preset switcher (Sencillo/Ampliado/Edición), "Simular error", sample prefilled data, placeholder dropdown contents.

### Specs (round 3)
- S15 — Single menu entry: sidebar has only **Inventario** (no separate Almacenamiento); the inventory dashboard has all information (tree, location panel, KPIs, objects, loans access). `/households/{h}/inventory/storage` redirects to the inventory dashboard (or is removed with links updated); loans page reachable from dashboard/item actions; Storage.vue removed/unsued.
- S16 — Working breadcrumbs across inventory pages: use layout breadcrumbs (`setLayoutProps`) and/or consistent in-page links with real hrefs: inventory index, item Create/Edit/Show (Inventario → index; category → index filtered by category; location → location show; item name on edit), location detail (Inventario → index + ancestors linked via route helper), consistent separator; no dead `#`/spans where a link is expected.
- S17 — Inventory categories become **global** (platform-level), managed in a new **Admin** view (`/admin/inventory-categories`, Admin menu entry), no per-household category CRUD page/links:
  - New global `inventory_categories` schema: `id, translation_key nullable, slug unique, name nullable, icon, color, kind, suggested_blocks json nullable, sort_order, timestamps`; default 9 categories seeded with `translation_key` (tools, appliances, electronics, installations, kitchenware, consumables, leisure, accessories, spares) and default `suggested_blocks` mirroring `resources/js/lib/inventory.ts` `INVENTORY_SUGGESTED_BLOCKS` per kind. `name` in resources localized: `translation_key ? __('inventory.default_categories.{key}') : name` so they follow request locale (en/es) in web and API. Admin edits name → clears translation_key and stores custom name; create custom categories plain name; delete blocked when items use it.
  - Migration consolidates existing per-household categories into global rows (rename legacy table, create new, seed defaults, map legacy slugs/custom rows, remap `inventory_items.category_id`, restore FK, drop legacy); `SeedHouseholdInventoryDefaults`/CreateHousehold no longer seeds categories (only root location); old migration 000011 left untouched (new migration normalizes fresh installs too).
  - Admin page `admin/InventoryCategories/Index.vue` using Users-list table design (search, server pagination, rows-per-page, columns Nombre/Tipo/Bloques sugeridos/Uso/Acciones, create/edit modal with name, kind, icon, color, sort_order, suggested_blocks multiselect of block keys, delete confirm); admin routes/permissions (`admin.inventory-categories.index/store/update/destroy`) + labels in lang + vue locales (parity test). API categories read endpoint returns global paginated categories with localized name and suggested_blocks; household category write routes (web+API) removed; update tests.
  - Item form uses `category.suggested_blocks ?? INVENTORY_SUGGESTED_BLOCKS[kind]` and "Activar sugeridos" applies them.
- S18 — Create item saves all additional information in the same request: nested `warranties[]`, `maintenance_tasks[]`, `restock_rule`, `relations[]` (existing items), `linked_documents[]`, uploaded `photos[]` (first primary) and `documents[]` + `document_meta[]` (kind/title) accepted by `StoreInventoryItemRequest`, created transactionally in `CreateInventoryItem` (shared with API v1 store), with file processing/activity/validation errors; Create UI keeps draft blocks in form state (modals operate locally) and submits multipart once; no "save first" placeholders on Create (relations create-and-link new item and other deferred gaps remain on Edit/Show).
- S19 — Date fields use the kit `DatePicker` (system calendar) in inventory forms/modals: item form manufactured_at/acquired_at/installed_at/commissioned_at, WarrantyModal starts/expires, MaintenanceTaskModal next_due_at, IncidentModal occurred_at, ResolveIncidentModal resolved_at, CompleteMaintenanceModal completed_at, EconomicLinkPicker new_expense.occurred_at, LoanCreateModal loaned_at/expected_return_at; ISO `YYYY-MM-DD` preserved, labels/errors intact.
- S20 — Item Create/Edit page matches Stitch `Inventario — Añadir / Editar objeto (Web)` layout (ignoring prototype artifacts): max-width page; header with Cancel at the left beside title/subtitle; 12-col grid with left col-span-8 content and right col-span-4 aside containing Fotografías block + primary Save/Cancel buttons (remove duplicate bottom buttons); Datos básicos header with right caption, design field order/grouping (name, description, category/condition, qty/unit, location, owner/tags, barcode block with separator + Escanear button using native BarcodeDetector/manual input to fill barcode + QR hint); Información adicional header with active count + suggestion banner + Activar sugeridos button; each active block rendered as full-width accordion article with icon tile, title, Configurado/active badge, description, Ocultar toggle and inline body; remove simultaneous empty+save-first double message in relations; i18n en/es for all copy.

### Tasks (round 3)
- R1 (S17,S18 backend) global categories + admin CRUD/routes/permissions/migration/seed/localization/API changes + nested create item support/tests — route: worker — commit: 63102b4
- R2 (S15,S16,S17 frontend A) single menu entry, remove Storage page/entry, dashboard loans link, breadcrumbs fixes, Admin inventory categories page + Admin menu entry, remove household categories page/routes usage, types/i18n A — route: worker — commit: 693bae9
- R3 (S18,S19,S20 frontend B) Create/Edit design redesign (layout, accordions, aside, header, scan button), DatePicker conversions, create draft nested blocks + multipart submit, suggested_blocks use, i18n B — route: worker — commit: 693bae9
- R4 verify tests, gates, browser captures/flows — route: worker+inline — commit: doc follow-up (fix `ConfirmDialog.vue` destructive action no longer auto-closes before confirm handler; included in 693bae9)

### Slice boundary note
R2+R3 frontend were committed together in 693bae9 (shared Vue pages/types/locales surfaces); R1 backend in 63102b4. Total ~9.4k authored lines (new module screens + admin CRUD + nested create + i18n), well above the ~400-line review slice: intended as one feature branch merge; publish as chained PRs only if human asks to split.

- L14 (round 3 verification): PHP suites `tests/Feature/Inventory tests/Unit/Inventory tests/Feature/Api/V1/Inventory` + permissions/module/settings/dashboard/API permission + `PermissionLocaleParityTest`: 242 passed / 3929 assertions (exit 0). Gates: Pint/PHPStan clean; JS lint:check, format:check, types:check, build green. Browser (Chromium, testing_e2e, temp spec deleted): 5/6 flows passed — single Inventario menu + `/inventory/storage` redirect + dashboard Préstamos link; breadcrumbs (index, category-filtered index, location, location detail root, edit item-name crumb); admin categories CRUD/search/pagination + ES localized default names ("Herramientas", "Categorías de inventario", etc.); one-shot item create layout checks + kit DatePickers + nested warranty/maintenance/restock/relation/document/photo persisted in single submit (DB proof) + validation error summary; LoanCreateModal kit DatePickers. Found defect: admin category delete sent no DELETE request because `ConfirmDialog.vue` used Reka `AlertDialogAction` (DialogClose) which auto-closed and cleared the deletion target before the confirm handler ran (also affected other ConfirmDialog consumers clearing state on `update:open`). Fixed in `ConfirmDialog.vue` by using destructive `Button` emitting `confirm` without auto-close; consumers close on success/finish. Pre-existing auth page error (`FormData` TypeError from Inertia Form on login/2FA) logged separately, not inventory. Captures: `inv3-{menu-unico,breadcrumbs,categorias-admin,categoria-modal,item-create-light,item-create-dark,item-saved,datepicker,loan-datepicker,validation}.png`.
- L15 (ConfirmDialog fix verification): JS gates green (lint/format/types/build). Chromium temp spec passed: deleting unused custom category sent DELETE (303), closed dialog on success and removed row (absent after reload); deleting category referenced by an item kept dialog open showing server validation error and preserved row; Cancel closed without delete. Captures: `inv3del-admin-delete-success.png`, `inv3del-admin-delete-error.png`.
