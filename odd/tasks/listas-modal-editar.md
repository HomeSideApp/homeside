# listas-modal-editar

Edit a shopping list from the Mis Listas cards through the same modal used to create (prefilled), with delete inside the modal, and retire the old `lists/Edit.vue` page. Branch `feat/listas-permisos-y-orden`.

## Specs

S1 — Edit button on the Mis Listas cards (`resources/js/pages/lists/Index.vue`): each card footer keeps the primary "Abrir lista" CTA (`flex-1`) and gains a secondary icon button (outline, `Pencil` icon, `aria-label` = `lists.show.edit` — "Editar"/"Edit") that opens the create/edit dialog in edit mode. No frontend permission gate on the button (same as the old Edit button in `ListHeader.vue`; the backend policy/permission still authorizes the request).

S2 — The create dialog becomes a create/edit dialog:
- Create mode: unchanged (empty form, scope select enabled, title `lists.index.modal.title`, submit `lists.index.modal.submit`).
- Edit mode (`openEditDialog(list)`): title `lists.index.modal.editTitle` ("Editar lista" / "Edit list"), fields prefilled from the list (name, description, icon, scope, existing cover preview from `cover_image_url`), submit label `lists.index.modal.editSubmit` ("Guardar cambios" / "Save changes"), and the "Crear en:" select is rendered **disabled** (a list cannot change scope) showing the list's current scope.
- Submit in edit mode: multipart `POST` with `_method: 'put'` (same transform + `forceFormData` pattern the old Edit page used) to the list's update endpoint (`useShoppingListRoutes(list.household?.id ?? null).update(list.id)`); the backend redirects to the list detail as it already does, so no controller change. Create mode keeps its current request.
- Delete in edit mode: the dialog footer shows a destructive "Eliminar lista" button on the left that opens the existing `ConfirmDialog` (title/description from the existing `lists.edit.deleteTitle` / `lists.edit.deleteDescription` keys) and on confirm calls the list's destroy endpoint (`router.delete(listRoutes.destroy(list.id))`), which already redirects back to the lists index. Close the dialog on success.
- Locale keys added in BOTH `resources/js/locales/es-ES.ts` and `en-US.ts` only if missing (`lists.index.modal.editTitle`, `lists.index.modal.editSubmit`); reuse existing keys (delete title/description, edit aria-label) wherever they exist.

S3 — Retire the old edit page: delete `resources/js/pages/lists/Edit.vue`; remove the `lists.edit` route (`routes/web.php` line ~362) and the `households.lists.edit` route (line ~430) with their controller `edit()` actions in `App\Http\Controllers\Web\PersonalShoppingListController` and `App\Http\Controllers\Web\ShoppingListController`; remove the `edit` helpers from `resources/js/composables/useShoppingListRoutes.ts` and the "Editar" link button from `resources/js/components/lists/ListHeader.vue` (the detail header keeps Edit/Back replaced by a single Back button). Keep the update/destroy endpoints untouched.

S4 — Drop the now-dead `households.lists.edit` permission the same way `households.lists.share` was removed: seeder definition block and `user` role list, `admin.permissions.items['households.lists.edit']` in both locale files, `items['households.lists.edit']` in both `lang/*/permissions.php`, and a migration that detaches and deletes the `permissions` row with `route_name = 'households.lists.edit'`.

S5 — Tests: update the list tests that reference the removed edit route/permission (`tests/Feature/Lists/ShoppingListTest.php`, `ListAuthorizationTest.php`, `tests/Feature/ShoppingListDetailsTest.php`, `ListSharePermissionRemovalTest.php` or wherever `households.lists.edit` / `route('*.lists.edit')` appears — remove the edit-route assertions, keep the update authorisation coverage, extend the permission-removal test to cover the edit permission row and assert the edit routes are gone (404)).

S6 — Verification: `vendor/bin/sail artisan test --filter=ShoppingList`, `--filter=ListItem`, `--filter=PrivateShoppingListAccess`, `--filter=ListAuthorization`, `--filter=ListSharePermissionRemoval`; `vendor/bin/sail npm run types:check`; prettier/eslint on touched frontend files; Pint + PHPStan on changed PHP; migrations up/rollback. Parent runs the single build and the browser verification (edit button opens prefilled modal, save, delete confirm).

## Tasks

- T1 (S1-S6) edit via modal on the cards + delete inside + retire Edit page and edit permission — route: worker — commit: 3788d01

## Log

L1 (user, verbatim): "Agrega el boton y que funcione con el modal y remplace el Edit.vue antiguo" — after the user corrected that editing lists reuses the create modal (no separate Editar lista screen design). Add the edit button on the Mis Listas cards opening the prefilled modal, put delete inside the modal, and remove the old Edit.vue page/routes/permission.
L2 (verification): checks green per the worker (ShoppingList 74/74, ListItem 21/21, PrivateShoppingListAccess 9/9, ListAuthorization 7/7, ListSharePermissionRemoval 5/5, types, prettier, eslint, Pint, PHPStan, migration up/rollback/re-apply). Parent built (7.41s) and ran a Playwright flow in the browser (temporary spec, deleted): created a list, the card shows the pencil button, edit opens the modal prefilled (title 'Edit list', name 'Compra semanal', 'Create in:' select disabled = true), renaming to 'Compra del sábado' and saving persists it, and the Delete button opens the ConfirmDialog and removes the list. Captures: `storage/app/screenshots/lists-index-with-edit.png`, `lists-edit-modal.png`, `lists-delete-confirm.png`. Notes: the delete button uses the existing `common.actions.delete` label ('Eliminar'/'Delete') rather than 'Eliminar lista'; saving an edit redirects to the list detail because the update endpoint redirects to show (unchanged); the create modal in edit mode keeps the disabled scope select labelled 'Crear en:'.
