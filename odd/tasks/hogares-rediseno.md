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
- Crear hogar (no Stitch design yet): prompt 27 in `/home/developer/stitch-reference/prompts-web-faltantes.md`;
  reuse the design language of Ajustes del hogar.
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

## Tasks

- T1 (S3) backend: households.icon migration/validation/persistence/resource + index tags & stats — route: worker — commit: 53a827f
- T2 (S2,S4,S5,S6,S7) frontend: Index, Create, settings/Edit, shared household forms, modals restyle, i18n, e2e page objects — route: worker — commit: b50f439
- T3 (S2-S7) verify: focused feature tests, Pint, PHPStan, types:check, lint, format, build, browser captures light+dark and modal views — route: worker+inline — commit: docs only

## Log

- L1 (user request, verbatim): "vanos con las vistas de loa hogares, su creacion y edicion revisa bien por si hay modals para alguna accion"
- L2 (evidence): explore map of Index (251 lines), Create (183), settings/Edit (880) and both Stitch designs light+dark (`hogares_web`, `ajustes_del_hogar_web`); design modals: only `#delete-modal-web` in Ajustes; app modals: InviteDialog (Index/Show/Edit), ConfirmDialog (delete, Show/Edit), MemberPermissionsDialog (MemberList); no PHPUnit test asserts `households/Index` or `households/Create`; households has no `icon` column yet.
- L3 (result): backend T1 — migration `2026_12_22_000001_add_icon_to_households_table` (nullable `icon`), allowlist `home,tent-tree,building-2,mountain,trees,sparkles` validated in StoreHouseholdRequest/UpdateHouseholdSettingsRequest and persisted on create/update; `HouseholdResource` exposes `icon` and `tags` (`{id,name,slug}`); `GetHouseholdIndexStats` batched grouped queries: shopping_items = unchecked list_items joined to shopping_lists (soft-deleted excluded), recipes = household_recipes, expenses_total = SUM(economic_transactions.amount_minor)/100 where type=expense. Tests: HouseholdIconAndStatsTest 6/6 (56 assertions), UpdateHouseholdSettingsTest 16/16; parent run across 6 household suites: 87 passed (587 assertions), Pint PASS, PHPStan OK.
- L4 (modal): browser verification (Chromium, isolated testing_e2e): temporary spec 1/1 + e2e-06-household-invitation (4/4) and e2e-15-16-18-rejection-persistence (3/3) green; no console errors or failed responses on the household screens; captures in `storage/app/screenshots/hogares-{index,create,settings}-{light,dark}.png`, `hogares-index-invite-modal-light.png`, `hogares-settings-delete-modal-light.png`. Frontend gates: lint:check, format:check, types:check, build green.
- L5 (notes): API v1 settings update constructs UpdateHouseholdSettingsData without `icon` (API parity left out of scope; API create persists it via CreateHouseholdData::fromArray). Intentional design omissions: Abandonar action (no backend), `mixed` split type (not in SplitType), inline invite form replaced by existing InviteDialog modal per S5/S6, resend/expired invitation actions not backed by endpoints.
