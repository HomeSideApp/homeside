# web-views-redesign

Align the HomeSide web views one by one to their Stitch screens (light + dark). Branch `feat/web-views-redesign` stacked on `feat/permissions-i18n-slug` (the DataTable search/footer work it builds on is there). First view: Categorías de Catálogo.

## Specs

S1 — Design sources: Stitch project `projects/2764483313725490732`, view "Categorías de Catálogo" light `node_16040345807865653284` and dark `node_8721415921864567602`; local HTML exports `/home/developer/new-branding-web/categor_as_de_cat_logo_web/code.html` and `categor_as_de_cat_logo_web_oscuro/code.html`; rendered previews `/tmp/stitch-generated/claro.png`, `/tmp/stitch-generated/oscuro.png`. Kit dark values map to the project `.dark` class tokens.

S2 — Page header band (same as the Gestión de Roles redesign): `<header class="flex flex-col gap-3 border-b border-border bg-background px-4 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8">` with `<h1 class="font-headline text-headline-lg text-foreground">` = `admin.categories.heading` ("Catálogo de listas"), a `Badge variant="secondary"` count chip (`shrink-0 py-0.5 tabular-nums`, `admin.categories.count` with the paginated total), a `font-body text-body-sm text-pretty text-muted-foreground` subtitle (`admin.categories.description`), and the primary "Nueva categoría" button on the right (visible when `can('admin.categories')`). Content sits in `<main class="mx-auto flex w-full max-w-content-max flex-col gap-5 px-4 py-6 sm:px-8">`.

S3 — Toolbar order and search. Designs for Categorías, Usuarios and Productos put the segmented tabs on the LEFT and the search field on the RIGHT (`w-80`, kit input on `bg-card`); Roles has no tabs and keeps the search on the LEFT. In `resources/js/components/DataTable.vue`: when the `#filters` slot is provided, render it first (left) and push the search right (`ml-auto`); when there is no `#filters` slot keep the search at the left (`mr-auto`). Search input `input-class` becomes `w-full sm:w-80 bg-card`. The search stays always-open when `searchPlaceholder` is set (already implemented).

S4 — Catalog tabs with counts. Labels come from new locale keys in both locales: `admin.categories.productsTab` = `Productos ({count})` / `Products ({count})` and `admin.categories.categoriesTab` = `Categorías ({count})` / `Categories ({count})`. The products tab links to `productsIndex.url()` and shows the total products count; the categories tab links to `categoriesIndex.url()` (current page, `aria-current="page"`) and shows the paginated categories total. `AdminCategoryController::index` passes a new `productsCount` prop (`Product::count()`); the page `Categories/Index.vue` declares it in its props. Keep the existing tab classes (`rounded-md bg-secondary p-1 gap-1`, links `rounded-sm px-3.5 py-1.5 font-caption text-caption`, current `bg-card text-foreground shadow-sm`).

S5 — Keep unchanged: the kit table primitives and sort buttons (Nombre, Productos), the kit footer pattern decided earlier (header page-size select `N / pág`, footer captions + text Anterior/números/Siguiente), the color swatch + hex cell, the Estado badge (accent when active), the three row actions (ver productos / editar / eliminar), the create/edit dialog (nombre, color swatch picker with named colors, categoría activa, cancelar/crear) and the delete confirm dialog.

S6 — Verification: `vendor/bin/sail npm run types:check`, `vendor/bin/sail npx prettier --write` on touched files, `vendor/bin/sail npx eslint` on touched files, `vendor/bin/sail bin pint --test` and PHPStan (`docker exec -e TMPDIR=/tmp/sail-phpstan homeside-laravel.test-1 sh -lc 'cd /var/www/html && php vendor/bin/phpstan analyse --no-progress'`) for the controller change, the admin category tests, and the parent runs the single `npm run build` plus a browser screenshot check.

## Tasks

- T1 (S1-S6) Categorías de Catálogo header band, DataTable toolbar order/search width, catalog tabs with counts, productsCount prop, locale keys — route: worker — commit: 9c0f3d6

## Log

L1 (user, verbatim): "que vista actualizatias ahora?" then chose "Categorías de Catálogo".
L2 (evidence): the page already matches most of the design (columns Nombre/Color/Productos/Estado/Acciones with the three icon actions, tabs block in the `#filters` slot, ColorSwatchPicker dialog, ConfirmDialog). Remaining gaps: header uses `Heading variant="small"` (title-md, no border-b band); DataTable renders the search before the `#filters` slot (design has tabs left, search right at w-80); tab labels lack the counts format (`Productos` / `12 categorías` instead of `Productos (93)` / `Categorías (12)`); the view design also uses a solid `bg-secondary` thead with `py-3` and no sort arrows plus the footer pager with square chevrons — those stay under the kit-table and kit-footer decisions taken for Roles (user chose "Mantener el patrón del kit (cabecera)").

L3 (verification): `types:check`, prettier, eslint, Pint, PHPStan green; `artisan test --filter=Category` 10 passed / 43 assertions; build 7.33s; browser capture in light + dark against the isolated e2e DB (temporary spec, deleted): `storage/app/screenshots/categories-index-{light,dark}.png`. The e2e global setup hung ~20 min behind a stuck scheduled `ai-agents:models-dev:sync` process holding the reset; killing that scheduled sync (pid) let `e2e:reset` finish — no repo change involved. Observed pre-existing quirk in the empty table: the footer reads "Showing to of 0 results" when `from`/`to` are null (DataTable translation with missing placeholders), left untouched.
