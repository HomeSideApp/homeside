# recetas-colecciones

Implement the new Stitch designs "Recetas — Colecciones (Web)" (light + dark): index of collections, new collection detail page, create/edit modal with optional cover photo and icon, nesting with parent change, delete with confirm + background detach job. Branch `feat/recetas-colecciones` stacked on `feat/listas-permisos-y-orden`.

## Decisions (from the user)

- Collections are personal only (owner_id), as today.
- A recipe belongs to ONE collection; assignment happens only from the recipe editor ("Carpeta / colección" select of the editor design, inside "Clasificación y origen").
- Editing a collection may change its parent (move) with path recomputation for the whole subtree and cycle protection.
- Deleting a collection: ConfirmDialog, cascades to subcollections, and the recipes that were in any deleted collection end up with **no collection** (`collection_id = null`); that detach is done by a **background job** so the HTTP request stays fast.

## Specs

S1 — Schema: migration adding nullable `icon` (string) and `cover_image` (string) to `recipe_collections`; `RecipeCollection` fillable + PHPDoc for both (+ a `cover_image_url` accessor/payload field like shopping lists do, pointing at route `recipes.collections.cover`).

S2 — Icon allowlist (design modal): `folder`, `cake-slice`, `flame`, `calendar`, `soup`, `utensils`; default rendered when null is `folder`. Validate with `Rule::in` in `StoreRecipeCollectionRequest`/`UpdateRecipeCollectionRequest` (nullable) — same pattern as the role icon allowlist.

S3 — Cover photo: `cover_image` upload accepted on store/update (same `Image::fromUpload` WebP treatment the shopping lists use, reusing their size rules if any), `remove_cover` boolean clears it and deletes the stored file; new route `GET recipes/collections/{recipeCollection}/cover` named `recipes.collections.cover` (inside the personal recipes group, auth + owner check via the existing collection authorization, 404 when missing) returning the file like `PersonalShoppingListController@cover`. Payloads expose `cover_image_url` (null when absent).

S4 — Move + rename: `UpdateRecipeCollectionRequest` accepts `parent_id` (nullable, exists owned by same user). `ManageRecipeCollections` gains a move/update path: reject self-parent and any parent that is a descendant of the collection (ValidationException), recompute the collection's `path` and rewrite every descendant's `path` prefix (same mechanism the current rename uses: old path → new path, `where('path','like',$old.'/%')`), enforce path availability, all inside a transaction. Create keeps accepting `parent_id`, `icon`, cover.

S5 — Delete + background job: `ManageRecipeCollections::delete` keeps deleting the collection (DB cascades subcollections) but first collects every collection id in the deleted subtree and, after commit, dispatches a new queued job `App\Jobs\DetachRecipesFromDeletedCollections` with those ids; the job (idempotent) sets `recipes.collection_id = null` for any recipe still pointing at those ids and then reconciles references (keep the existing `ReconcileRecipeReferences` dispatch working as today or let the new job call it). Update `DeleteRecipeCollectionRequest` rules if needed; the controller `destroy` returns to `recipes.collections.index`.

S6 — Controllers/routes payloads: `RecipeCollectionController@index` sends every collection with `id, name, path, parent_id, icon, cover_image_url, recipes_count, children_count` (add `children_count` via `withCount('children')`). New `show` action + route `GET recipes/collections/{recipeCollection}` named `recipes.collections.show` rendering `recipes/collections/Show` with: the collection (`id, name, path, parent_id, icon, cover_image_url`), `breadcrumbs` (ancestor chain excluding the collection itself: `[{id, name}]` root→parent), its direct `subcollections` (same card payload), and its direct `recipes` (`id, name, description, cover_image_url` or the existing image/cover field the recipe cards use, `difficulty`, `total_time_seconds`, `ingredients_count`). Check the Recipe model/actions for the fields the design card needs and reuse existing resources/translations rather than inventing new ones. Also `RecipeController@create`/`@edit` collections prop must include `path` (the recipe editor select posts `collection_path`; confirm CreateRecipe/UpdateRecipe already resolve the collection by path and fix if not).

S7 — Frontend (separate task after the backend + build): index page redesign, new detail page `resources/js/pages/recipes/collections/Show.vue`, shared create/edit modal (title "Nueva colección" / "Nueva subcolección" / "Editar colección", photo band with Subir foto/Quitar, Nombre, 6 icons, Colección padre select excluding self+descendants in edit, Cancelar/Guardar), cards with cover or centered icon + small icon badge top-left, counts "N subcolecciones · M recetas", footer "Abrir colección →" + pencil + trash (ConfirmDialog), empty/no-results states, and the visible "Carpeta / colección" select in `RecipeForm.vue` ("Sin carpeta" + collections by `path`). Locales es-ES/en-US.

S8 — Tests: collection CRUD with icon/cover/move (path rewrite of descendants, cycle rejection, self-parent rejection, path uniqueness on move), cover serve authorization + 404, show detail payload (breadcrumbs, subcollections, recipes), delete cascade + job dispatch (Queue::fake assert) + job behaviour detaching recipes, existing recipe dependency/cooklang/AI reference tests stay green.

S9 — Verification: `vendor/bin/sail artisan test --filter=Recipe` (and the collection/dependency tests), `vendor/bin/sail npm run types:check`, prettier/eslint on touched frontend, Pint, PHPStan (TMPDIR workaround), migrations up/rollback. Parent runs the single build and browser captures.

## Tasks

- T1 (S1-S6,S8 backend) migration + model + allowlist/validation + cover + move + delete job + show/index payloads + routes + tests — route: worker + parent (API controller + show collections payload) — commit: 11af178
- T2 (S7 frontend) index redesign + detail page + shared modal + RecipeForm collection select + locales — route: worker — commit: 11af178

## Log

L1 (user, verbatim): "Las colecciones ya estan diseñadas Recetas — Colecciones en claro y oscuro, ha cambiado bastante el diseño y las caracteristicas ahora las colecciones se crean en modal, tienen imagen e icono, la anidación ahora va en pagina nueva en la visualización y se ven los titulos de las recetas con su imagen y todo, pregunta cualquier duda antes de implementarlas."
L2 (design sources): Stitch screens "Recetas — Colecciones (Web)" `node_3856243749495769733` and "(Web Oscuro)" `node_7954871322375185951`; local HTML `/tmp/vistas2/colecciones-claro.html`, `colecciones-oscuro.html`; rendered previews `/tmp/stitch-generated/claro-{index,detail,modal}.png`, `oscuro-{index,detail,modal}.png`. Also new screen "Recetas — Importar receta (Web)" `node_7214325566637113399` (out of scope here).
L3 (user decisions): recipe assignment only from the recipe editor; edit modal may change parent (move); delete with ConfirmDialog + cascade, and recipes of deleted collections end up with no collection via a background job. User chose "Sin colección (solo desvincular)" for the re-link target.
L4 (result so far): backend + frontend implemented (worker T1/T2), parent added the API collection controller persistence of icon/cover/parent (it was still calling rename/3-arg create) and the full `collections` option list in the show payload so the detail modal parent select is complete (worker had flagged it partial). Also fixed a root-owned `storage/app/private/collection-covers` test artifact dir (chowned chain to developer) that made repo-root ESLint fail with EACCES. Backend checks per worker: `--filter=Recipe` 132/132, `--filter=Collection` 16/16, pint, phpstan clean; parent: types:check, build 7.37s. Browser flow (Playwright, temp spec): created root collections via modal (icon + bread cover), created a subcollection from the detail page, seeded two recipes into Postres via tinker factory, captured index/empty/modal/detail light+dark in `storage/app/screenshots/col-*.png`. Note: the collection cards order/selection in the first run put the subcollection under Cocina rápida (first card); a follow-up capture targets Postres detail with its two recipe cards.
