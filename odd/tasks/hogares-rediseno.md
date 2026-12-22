# hogares-rediseno

Align the household web screens — list (`households/Index`), creation (`households/Create`) and
settings/edit (`households/settings/Edit`) — with the Stitch designs, including their modals.
Branch `feat/hogares-rediseno` stacked on `develop` (`54f4a55`).

## Design sources

- Hogares (list): `/home/developer/new-branding-web/hogares_web/code.html` (light) and
  `/home/developer/new-branding-web/hogares_web_oscuro/code.html` (dark).
- Ajustes del hogar (edit): `/home/developer/new-branding-web/ajustes_del_hogar_web/code.html` (light) and
  `/home/developer/new-branding-web/ajustes_del_hogar_web_oscuro/code.html` (dark). The design contains a
  delete confirmation alertdialog (`#delete-modal-web`); there are no other modal dialogs in the design.
- Ajustes del hogar — Miembro (read-only): `/home/developer/new-branding-web/ajustes_hogar_miembro_web/code.html`
  (light; dark via tokens).
- Crear hogar (round 2): `/home/developer/new-branding-web/hogares_crear_web/code.html` (light) and
  `/home/developer/new-branding-web/hogares_crear_web_oscuro/code.html` (dark); also saved under
  `/home/developer/stitch-reference/designs/hogares/`.
- Updated round-2 designs (re-downloaded 2026-12-22): `hogares_web`, `ajustes_del_hogar_web`,
  `ajustes_del_hogar_web_oscuro` (same path under `new-branding-web/`).
- Kit classes/tokens: existing `resources/js/components/ui/*` primitives and the app's `bg-card`/`text-foreground`/
  `border-border`/`bg-primary` tokens (`dark:` handled by tokens; do not hardcode hexes except the household
  swatch palette).

## Specs

- S1 (user request, verbatim): "vanos con las vistas de loa hogares, su creacion y edicion revisa bien por si hay modals para alguna accion"
- S2 — `households/Index` matches `hogares_web` light+dark: header band with h1 "Tus hogares"/"My households" (i18n
  `households.index.title`), count chip "{n} hogares vinculados"/"{n} linked households", primary link/button
  "Nuevo hogar" (`v-can="'households.create'"`). Two-column grid of household cards: cover tile (image or letter
  fallback), "Activo" badge only on the active household, colored dot + name + description + "{n} miembros",
  household tag chips, a 3-stat box (Compra / Recetas / Gastos), and footer actions: "Invitar" (opens the existing
  `InviteDialog` modal when `can_manage`), "Ajustes" link to `households.settings.edit` when `can_manage` (else
  "Detalles" link to `households.show`), and "Activar hogar" button for non-active households (`households.switch`).
  Below the grid the "Unirse con código" card with description, uppercase code input (placeholder "Ej. HOME-4821")
  and "Unirse" button posting `households.join` with the current client validation. No hardcoded strings.
- S3 — Backend contract for S2/S4/S5: add nullable `households.icon` (migration) in the allowlist
  `home, tent-tree, building-2, mountain, trees, sparkles` (design icons: Casa, Escapada, Piso, Montaña, Campo,
  Evento), validated on create and settings update (`Rule::in`), persisted on create and update, exposed as `icon`
  in `HouseholdResource` (API + web). `households/Index` payload also exposes per household: `tags` (list of
  `{id,name,slug}` from the household's tags) and `stats` `{shopping_items:int, recipes:int, expenses_total:float}`
  where shopping_items = unchecked items in the household's shopping lists, recipes = recipes in the household,
  expenses_total = sum of the household's expense transactions (inspect the actual models/columns; if a listed
  source differs, use the nearest real relation and record it in the Log). All counts for every household in one
  query set (no per-household N+1). Tests pin the new validation, persistence, payload keys and counts.
- S4 — `households/Create` aligned to the same design language as Ajustes del hogar + prompt 27: header band with
  breadcrumb "Hogares / Crear hogar", h1 "Crear hogar" and the 2-step indicator (1 Configuración, 2 IA) kept;
  a "Nuevo hogar" card with Nombre, then the shared identity fields (Descripción, Color del hogar swatches,
  Icono del hogar picker, Imagen del hogar with preview/remove), Módulos activos as switch rows with an active
  count chip, Tags chips + add input, and submit button "Crear hogar y continuar" posting `households.store`
  with the same payload as today plus `icon`.
- S5 — `households/settings/Edit` matches `ajustes_del_hogar_web` light+dark: header band with back arrow to
  `households.index`, breadcrumb "Hogares / {name}", h1 "Ajustes del hogar", Cancelar link and primary
  "Guardar cambios" (submits `#household-settings-form`). Two-column 12-grid: left (5) cards
  "Información básica" ("Hogar activo" chip, Nombre, Descripción, Color del hogar = 6 named swatches from the
  design — Verde Salvia (Por defecto), Terracota Cálido, Índigo Pizarra, Ámbar Miel, Ciruela Suave, Azul Océano —
  with the selected name caption, Icono del hogar = 6 icon radios, Imagen del hogar box with "Cambiar imagen" and
  remove), "Módulos activos" (count chip + switches), "Tags", "Economía" (default split type select only when
  economy module enabled); right (7) "Miembros del hogar" (count chip + existing `MemberList` and
  `MemberPermissionsDialog` modal), "Invitaciones y acceso" (invite code box + Copiar + regenerate, trigger for the
  existing `InviteDialog` modal, pending invitations list with Revocar), "Enlaces de invitación" (create form with
  `HouseholdAccessForm`, caduca date, máx. reg. number, hint and "Crear enlace"; list with Copiar/Revocar and the
  existing empty text) and "Zona de peligro" (owner only, destructive "Eliminar hogar"). All existing behaviours
  (validation, regenerate code, link create/revoke, copy, warnings alerts, save toast) stay working.
- S6 — Modals: keep the existing `InviteDialog`, `ConfirmDialog` (delete household) and `MemberPermissionsDialog`
  flows; restyle the delete confirmation dialog to the design copy ("¿Eliminar el hogar {name}?", irreversible
  warning, Cancelar / "Sí, eliminar") through the shared `ConfirmDialog`/dialog primitives without breaking their
  other consumers. No new modals for actions that are inline forms in the design.
- S7 — i18n (en-US + es-ES, no hardcoded copy) for every new key, escaping any `@`/`{`/`}` per vue-i18n rules;
  update the e2e page objects (`tests/e2e/pages/HouseholdIndexPage.ts`, `HouseholdCreatePage.ts`,
  `HouseholdSettingsPage.ts`) so existing specs (`e2e-06-household-invitation`, `e2e-15-16-18-rejection-persistence`)
  keep working with the new markup.

- S8 — `households/Create` matches the new `Crear Hogar (Web)` / `(Web Oscuro)` designs: header with breadcrumb
  "Hogares / Nuevo hogar", h1 "Crear hogar", "Cancelar" link and primary "Crear hogar" submit (creation still goes to
  the AI wizard step); left column: "Información básica" (Nombre del hogar + hint, Descripción (opcional), Color del
  hogar swatches + caption, Icono del hogar + caption, Imagen de portada (opcional) subir/quitar, Etiquetas (opcional)
  with add input, "Invitar miembros (opcional)" with email input + Añadir building a removable email list) and a
  "Vista previa" card ("Así se verá en Tus hogares" showing live title/description/icon/color/tags and
  "1 miembro · Tú (Admin)"); right column: "Módulos activos" (switch rows with descriptions + active count chip) and
  "Economía por defecto" with "Tipo de reparto" select (existing `SplitType` options only; the design's fourth
  "Fijo por usuario + resto variable" option has no backend support and is omitted). Create submits `invites`
  (emails) and `default_split_type` in addition to today's payload; the backend validates them, persists the default
  split type and sends one invitation per email after creating the household (default Member profile), adding a
  warning/skip for emails that cannot be invited.
- S9 — Invitation system matches the designs: the email invite is an inline form in "Invitaciones y acceso"
  (email input placeholder "Introduce un correo electrónico para invitar..." + "Enviar invitación", admin only) and
  the "Invitar" action on `households/Index` (and `Show`) navigates to the settings invitations section instead of
  opening `InviteDialog`; the modal is retired. "Estado de invitaciones" lists every non-cancelled invitation of the
  household (new `invitations` prop on the settings page: `id, email, status [pending|accepted|expired],
  access_profile, module_access, expires_at, accepted_at, created_at`) with rows: Pendiente → Reenviar + Revocar;
  Caducada → Reenviar + Eliminar; Aceptada → no actions (with "Enviada hace …"/"Aceptada el …" captions). Backend adds
  a resend action/endpoint (web + API) that is admin-only, refuses accepted invitations, renews `expires_at` by 7
  days from now, restores status pending and resends the invitation notification; cancel works for pending and
  expired rows. `HouseholdInvitationResource` adds `accepted_at`. Tests cover resend (web + API), forbidden states
  and the new payload.
- S10 — Member read-only settings view (design `Ajustes del Hogar — Miembro (Web)`): any household member can open
  `households.settings.edit` read-only; only admins keep update/invite/link/member actions. Header shows "Volver"
  (no Cancelar/Guardar cambios), plus the banner "Modo solo lectura (Miembro)" with the design copy and "Rol:
  Miembro"; all cards render their values without editable inputs (Información básica, Módulos activos, Tags,
  Economía, Miembros del hogar with role badges and permission chips only); "Invitaciones y acceso" shows the code
  with Copiar and the read-only invitation status list (no send form/actions); "Enlaces de invitación" shows the
  active/revoked links with their permission summary and Copiar only (no create form/revoke); "Zona de peligro"
  shows only "Abandonar hogar" + leave modal. Server keeps update/invite/links/member endpoints admin-only, and the
  settings payload exposes `can_manage` + `role` and `invite_code` for any member; members can see/copy the code.
- S11 — Permission assignment fixed per design: in admin settings, each member row shows name/email, role selector
  (Miembro/Admin), permission summary chips per module (Listas/Recetas/Economía/Contactos: Colaboración/Solo
  lectura/Sin acceso) and an "Editar permisos" button that expands the inline panel "Permisos por módulo para
  {name}" with "Cerrar" and the four module selects; changes save through the existing
  `households.members.permissions` PATCH endpoint (no modal dialog). `MemberPermissionsDialog` stops being used.
- S12 — Leave household ("Abandonar"): backend action + web route `POST households/{household}/leave` (name
  `households.leave`) and API route `POST api/v1/households/{household}/leave`: any member can leave; the owner is
  refused with the ownership-transfer error; a sole admin with other members is refused (design modal copy
  "Asigna otro administrador antes de salir"); on success the membership is deleted in a transaction, the user's
  `active_household_id` moves to another membership or null, and web redirects to `households.index` with a toast.
  UI in settings danger zone (admin and member views): "Abandonar"/"Abandonar hogar" button + leave confirmation
  modal ("¿Abandonar el hogar {name}?" + design description + Cancelar / "Sí, abandonar"), showing the sole-admin
  warning variant with the confirm button hidden when applicable.
- S13 — API v1 parity: `GET /api/v1/households` items include `icon`, `tags` and `stats`; `PUT /api/v1/households/{h}`
  (and `/settings`) persists `icon`; `POST /api/v1/households` accepts and persists `icon`, `default_split_type` and
  `invites` like the web path; resend and leave endpoints are exposed under `api.v1.households.*` with their web
  semantics and covered by API tests.
- S14 — i18n en-US/es-ES for every new string (escaped `@`/`{}` as needed), updated e2e page objects
  (`HouseholdCreatePage.ts`, `HouseholdSettingsPage.ts`, `HouseholdIndexPage.ts`) so existing specs keep passing,
  and browser verification with light/dark captures of Create, settings admin, settings member read-only, inline
  invite form, invitation statuses, permissions panel and leave modal.

## Tasks

- T1 (S3) backend: households.icon migration/validation/persistence/resource + index tags & stats — route: worker — commit: 53a827f
- T2 (S2,S4,S5,S6,S7) frontend: Index, Create, settings/Edit, shared household forms, modals restyle, i18n, e2e page objects — route: worker — commit: b50f439
- T3 (S2-S7) verify: focused feature tests, Pint, PHPStan, types:check, lint, format, build, browser captures light+dark and modal views — route: worker+inline — commit: docs only
- T4 (S8,S9,S13) backend invitations round 2: create with `invites` + `default_split_type`, resend action + web/API endpoints, `invitations` settings payload with derived statuses + `accepted_at`, create/API store parity — route: worker — commit: 42d9795
- T5 (S10,S12,S13) backend leave + member read-only + API v1 parity: leave action/routes, settings edit readable by members (`can_manage`/`role`, invite code), API index tags/stats + update icon + leave/resend parity — route: worker — commit: 42d9795
- T6 (S8,S9,S10,S11,S12,S14) frontend round 2: new Crear Hogar design, inline invite + invitation statuses, member permission panel, member read-only settings view, leave modal, Index/Show invite entry, i18n, e2e page objects — route: worker — commit: a7b751c
- T7 (S8-S14) verify round 2: focused tests + API tests, gates, browser verification with captures — route: worker+inline — commit: docs

## Log

- L1 (user request, verbatim): "vanos con las vistas de loa hogares, su creacion y edicion revisa bien por si hay modals para alguna accion"
- L2 (evidence): explore map of Index (251 lines), Create (183), settings/Edit (880) and both Stitch designs light+dark (`hogares_web`, `ajustes_del_hogar_web`); design modals: only `#delete-modal-web` in Ajustes; app modals: InviteDialog (Index/Show/Edit), ConfirmDialog (delete, Show/Edit), MemberPermissionsDialog (MemberList); no PHPUnit test asserts `households/Index` or `households/Create`; households has no `icon` column yet.
- L3 (result): backend T1 — migration `2026_12_22_000001_add_icon_to_households_table` (nullable `icon`), allowlist `home,tent-tree,building-2,mountain,trees,sparkles` validated in StoreHouseholdRequest/UpdateHouseholdSettingsRequest and persisted on create/update; `HouseholdResource` exposes `icon` and `tags` (`{id,name,slug}`); `GetHouseholdIndexStats` batched grouped queries: shopping_items = unchecked list_items joined to shopping_lists (soft-deleted excluded), recipes = household_recipes, expenses_total = SUM(economic_transactions.amount_minor)/100 where type=expense. Tests: HouseholdIconAndStatsTest 6/6 (56 assertions), UpdateHouseholdSettingsTest 16/16; parent run across 6 household suites: 87 passed (587 assertions), Pint PASS, PHPStan OK.
- L4 (modal): browser verification (Chromium, isolated testing_e2e): temporary spec 1/1 + e2e-06-household-invitation (4/4) and e2e-15-16-18-rejection-persistence (3/3) green; no console errors or failed responses on the household screens; captures in `storage/app/screenshots/hogares-{index,create,settings}-{light,dark}.png`, `hogares-index-invite-modal-light.png`, `hogares-settings-delete-modal-light.png`. Frontend gates: lint:check, format:check, types:check, build green.
- L5 (notes): API v1 settings update constructs UpdateHouseholdSettingsData without `icon` (API parity left out of scope; API create persists it via CreateHouseholdData::fromArray). Intentional design omissions: Abandonar action (no backend), `mixed` split type (not in SplitType), inline invite form replaced by existing InviteDialog modal per S5/S6, resend/expired invitation actions not backed by endpoints.
- L6 (user request, verbatim): "Acabo de crear la vista de creación del hogar tanto clara como oscuar \"Crear Hogar (Web Claro)\" \"Crear Hogar (Web Oscuro)\" revisa lo que hiciste para actualizarlas. Cambia el sistema de invitación a como estan los diseños, prepara el backend de abandonar la gente tiene que poderse ir de un hogar, en los ajustes del hogar ahora tambien esta la vista de miembro y arreglado la asignación de permisos, el miembro solo es modo lectura. cuando este todo la API/V1 se tiene que actualizar."
- L7 (evidence): Stitch project 2764483313725490732 now has 101 screens; downloaded new/updated HTMLs (`Crear Hogar (Web)` node_11845503989081123473, `Crear Hogar (Web Oscuro)` node_7473652992822045492, `Ajustes del Hogar (Web)` node_5208926204593640013, `Ajustes del Hogar (Web Oscuro)` node_14394442655476293366, `Ajustes del Hogar — Miembro (Web)` node_17313047000875017798, `Hogares (Web)` node_10843310749570956952, `Hogares (Web Oscuro)` node_16238782434235179687) into `new-branding-web/` and `stitch-reference/designs/hogares/`. Designs show: create page with Información básica + Invitar miembros (emails) + Vista previa + Economía por defecto (split select with 4th option "Fijo por usuario + resto variable", unsupported by SplitType); Ajustes admin with inline invite email form, invitation statuses Pendiente/Caducada/Aceptada with Reenviar/Revocar/Eliminar, per-member inline permission panel ("Editar permisos" → panel with module selects, no save button, + role select), danger zone with Abandonar + Eliminar hogar + two alertdialogs; Ajustes Miembro read-only with banner "Modo solo lectura (Miembro)", Volver, copy-only invite code/links, read-only invitation statuses, only Abandonar hogar. App today: InviteDialog modal, pending-only invitations prop, admin-only settings route via HouseholdAccess::routeDecision(manages), no leave flow, no resend, API update without icon, API index without tags/stats.
- L8 (result backend T4/T5): create accepts `invites` (max 10 distinct emails, Member profile default, failures become warnings) and `default_split_type`; `InviteMember` notification extracted to `SendHouseholdInvitationNotification`; `ResendHouseholdInvitation` renews expiry 7d, restores pending, keeps token; settings payload adds `invitations` (non-cancelled, derived pending/expired/accepted, accepted_at) + `can_manage` + `role`, invite_code available to members; `CancelInvitation` allows pending/expired and refuses accepted; leave: `LeaveHousehold` (owner → owner_transfer_required, sole admin with members → cannot_remove_only_admin, moves active_household_id), web `households.leave` + API `api.v1.households.leave`; `HouseholdAccess::routeDecision` allows membership for `households.settings.edit` (GET read-only) and `households.leave`, writes stay admin; shared `GetHouseholdIndex` feeds web + API index with tags/stats; API update persists icon. Tests 101 passed / 626 assertions across 8 suites; Pint PASS; PHPStan OK.
- L9 (result frontend T6): new Crear Hogar per design (Información básica, Invitar miembros emails, Vista previa live, Módulos activos, Economía por defecto with existing split options only), inline invite form + status list with Reenviar/Revocar/Eliminar, inline member permissions panel (chips + expandable module selects PATCHing on change, role select kept), member read-only settings variant (Volver, banner, no editable controls, copy-only code/links, Abandonar only), leave confirm modal with sole-admin variant, Index/Show "Invitar" link to settings#invitations, InviteDialog + MemberPermissionsDialog deleted, locales en-US/es-ES. lint/format/types/build green.
- L10 (modal/verification T7): Chromium against testing_e2e: temporary spec 4/4 (create with invite + preview, admin invitation statuses/inline invite/perms panel, member read-only settings, leave modal + leave flow) and existing specs 7/7 (e2e-06-household-invitation 4, e2e-15-16-18 3). Captures: `hogares-create-r2-{light,dark}.png`, `hogares-settings-r2-{light,dark}.png`, `hogares-settings-perms-panel-light.png`, `hogares-settings-member-{light,dark}.png`, `hogares-leave-modal-light.png`. Found and fixed dark-mode pending status pill contrast (`dark:text-accent-foreground`); after leave as last-household member the browser lands on `/households/select` via EnsureUserHasHousehold (expected). Note: POST leave redirects back with `errors.leave` on refusal; resend refusal surfaces `errors.invitation`.
