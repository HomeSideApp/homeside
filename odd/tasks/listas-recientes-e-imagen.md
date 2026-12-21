# listas-recientes-e-imagen

Recents semantics (last 10 bought), item modal photo controls placement, product photo lightbox and visual verification of the item modal tabs. Branch `feat/listas-permisos-y-orden`.

## Specs

S1 — Recentes = last 10 bought. In `app/Actions/ShoppingLists/GetShoppingList.php` the `recentProducts` list must derive from the list's checked (bought) items instead of `ProductUsage`: distinct `product_id` from `list_items` where `list_id = $list->id`, `is_checked = true` and `product_id` not null (soft-deleted rows excluded by the model scope), excluding any product that currently has a pending item in the same list, ordered by the most recent `checked_at` (fall back to `updated_at` when `checked_at` is null) descending, limit 10. Keep the same ProductResource payload shape and the per-list icon overrides. Do not touch `AddListItem` (its dedupe only matches pending items and it already inherits the previous image, so clicking a recent product creates a new pending item and it drops out of recents through the pending exclusion), nor `GetRecentProducts` / `ProductUsage` used by the API. Tests: cover a bought item appearing in recents, the 10-item cap, a re-added pending product disappearing from recents, ordering by checked_at, custom-name rows ignored and other lists' bought items not leaking.

S2 — Item modal photo controls placement. In `resources/js/components/lists/ProductDetailModal.vue` the photo band controls (Subir foto label + Quitar button) sit vertically centered (`absolute top-1/2 right-4 -translate-y-1/2`), which reads too high; the design places them at the bottom-right of the band: `absolute right-3 bottom-3 flex items-center gap-2`, upload label `h-9 px-3 rounded-md border border-border bg-card text-foreground font-caption text-caption hover:bg-muted shadow-sm` with the camera icon `text-primary`, and the remove button `h-9 px-3` matching the design.

S3 — Product photo lightbox and fit. When the item has a photo, the band keeps showing it fitted (`size-full object-cover`) and clicking it opens a lightbox dialog over the item modal showing the image at full size (`max-h-[80vh] w-auto max-w-full object-contain`), with a close control and closing on backdrop click and Escape; the lightbox must not close the underlying item modal. Without a photo the band keeps the placeholder and the click does nothing. Reuse the existing Dialog primitives and `common.actions.close` for the aria-label.

S4 — Verification: the Configuración tab of the item modal (category/icon) renders as designed — capture it to confirm nothing regressed. Verify the full recent flow in a real browser: add a product, mark it as bought (tile click toggles checked), see it appear in "Usados recientemente", click it and see the item added back as pending and disappear from recents. Upload the real photo `storage/app/tmp-pan.png` (downloaded from the URL the user provided) into an item and capture the modal with the photo.

S5 — Checks: `vendor/bin/sail artisan test --filter=ShoppingList`, `--filter=ListItem`, `--filter=PrivateShoppingListAccess`; `vendor/bin/sail npm run types:check`; prettier/eslint on touched frontend files; Pint + PHPStan on the changed PHP. Parent runs the single build and the browser captures.

## Tasks

- T1 (S1,S2,S3,S5) recents from bought items + modal photo controls + lightbox — route: worker — commit:

## Log

L1 (user, verbatim): "varias cosas: no has probado a añador un prosucto y marcarlo como comprado y que aparwzca en recientes, la lista de recientes tienen que ser los ultimos 10 compradoa, si el elemento de recientes se vuelve a comprar se añade a la lista y desaparece de recientes. no he visto el modal de configuracion de un item del icono, el boton de subir imagen de un elemento no esta en su sitio esta mas arriba de lo quw debe, sube una foto para ver como queda por ejwmplo el pan https://panamarbakery.com/public/Image/2025/8/_0006_130524pan_pueblo_660_Galeria.png, en la imagen de un producto al hacer click se tiene que ampliar de alguna manera saliendo otro modal o la imagen se tiene que ajustar al espacio que tenemos en el diseño no se cual seria la mwjor opcion"
L2 (evidence): current recents come from `ProductUsage` per user+list ordered by `last_used_at` (limit 20) excluding pending products; `AddListItem` only dedupes pending items and inherits the previous image, so re-adding a bought product creates a new pending row. `list_items.checked_at` exists and is set/cleared on the check toggle. Design modal photo band places the upload/remove controls at `absolute bottom-3 right-3`. The user photo was downloaded to `storage/app/tmp-pan.png` (1275x1275 PNG).
