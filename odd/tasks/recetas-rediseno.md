# recetas-rediseno

Implement the new Stitch recipe designs: recipe list ("Recetas del hogar", same design for the personal Mi Cookbook), viewer, add-to-products-to-shopping modal, single create/edit editor (AI modal + subrecipe modal + step photos + Clasificación y origen), cook mode with linked recipes, and the recipe import screen. Branch `feat/recetas-rediseno` stacked on `feat/recetas-colecciones`.

## Decisions (from the user)

- The new list design serves BOTH "Recetas del hogar" (`households.recipes.index`) and "Mi Cookbook" (personal `recipes.index`): same view, scope differs (caption without household for personal).
- Import screen (`Recetas — Importar receta (Web)`) is included in this batch.
- Add-to-shopping modal "Producto nuevo · Se creará" = create a PERSONAL product of the user (`products.is_personal`) with that name and add it to the list.
- Cook mode linked recipes: entering a linked recipe shows its steps with its own progress and a "Receta vinculada · Cocinando" banner; finishing or "Volver" returns to the same main step without losing progress.

## Design sources

`/tmp/vistas3/{recetas,visor,editor,cocina,importar}-claro.html` and the dark twins (`recetas-oscuro`, `visor-oscuro`, `editor-oscuro`, `cocina-oscuro`); rendered previews in `/tmp/stitch-generated/`: `recetas.png`, `visor.png`, `visor-add-modal.png`, `editor.png`, `editor-ai-modal.png`, `editor-subrecipe-modal.png`, `cocina.png`, `importar.png`.

## Specs

S1 — Recipe list (household + personal). Payload per card: `id, name, description, cover_image_url, difficulty, total_time_seconds, products_count` (the design footer shows time + "N productos" = recipe ingredients count incl. subrecipe lines — reuse the count already used by collections Show). Filters: existing `search` broadened to match name, description, ingredient name/product name and cookware name; new `difficulty` filter (`easy|medium|hard`, nullable); keep existing tag/collection filters. Both `ListHouseholdRecipes`/`ListRecipes`, their requests and controllers accept them. Header caption: household `{n} recetas en {hogar} · Cooklang`, personal `{n} recetas · Cooklang`.

S2 — Viewer. `GetRecipe` + `RecipeController@show` must supply everything the design needs: header meta (household name when shared / "Personal", difficulty, total time, servings), description, cover image, sections with their steps (cooklang description, timer seconds, step image URL), cookware list, and the **products panel**: recipe ingredients plus, per `recipe_references` (linked subrecipes), a grouped block "De: {subrecipe name} {qty} {unit}" with that subrecipe's scaled ingredient lines; a flag "Incluye subreceta" when references exist; total products count includes subrecipe lines. Steps' linked-recipe chips must expose referenced recipe id + name + scaled quantity/unit so the UI can link/enter them. Keep `can{}` flags and the existing `availableShoppingLists` (or replace with S3 preview).

S3 — Add-to-shopping modal backend. New web endpoints (personal + household scope as the existing add-to-list route): a PREVIEW endpoint returning (a) destination lists for the user in that scope — household lists of the active household (module on, write access) plus the user's personal lists — each with `id, name, scope_label, items_count`, and (b) for the selected `list_id`, one resolution row per recipe product (incl. subrecipe lines) with: product identity (`product_id` nullable, `custom_name` fallback, name), recipe quantity+unit, and status: `in_list` (list already has an item of the same product/unit → existing quantity), `unit_mismatch` (product in list with a different unit → existing quantity/unit + recipe quantity/unit), `not_in_list`, `new_product` (no catalog product); scaled by `target_servings` (default recipe servings). A CONFIRM endpoint receiving `list_id` plus the selected rows (`product_id|custom_name`, `final_quantity`, `unit`, include flag) that writes the list items: for `new_product` rows create a PERSONAL product of the user (`is_personal`) first and reuse it; for in-list rows either add to the existing pending item (sum) or create per the chosen final quantity/unit consistently with the modal semantics; keep existing `AddToShoppingList`/API route behaviour untouched for the API. Tests cover preview statuses (incl. unit mismatch and subrecipe lines) and confirm (creates personal products, applies final quantities, skips unselected rows).

S4 — Editor (create + edit share one page). Verify/extend the existing store/update recipe requests & actions so the editor can persist everything the design shows: sections, ingredients (name, product_id, quantity, unit, preparation, notes, section_id, optional), cookware, steps (cooklang `description`, `section_id`, timers with name+seconds, step image), general data (name, description, servings, yield_text, prep/cook/total seconds, difficulty, cuisine, cooking_method, recipe_category, notes), collection_path and tags. Add a web step-photo upload/delete route (mirror the API step image endpoints) if web lacks it. Provide the editor payload for the subrecipe modal: searchable catalog of the user's (and active household's shared) recipes with `id, name, path/label, yield/servings, servings/yield option values` to build the "Factor / Raciones / Rendimiento" scaling modes and the `@./ruta{cantidad}` preview (reuse `RecipeReferenceCatalog` / existing reference services; add whatever field is missing to compute a scaled preview).

S5 — AI modal backend. `recipes.ai-generate` response must include everything the modal renders: generated recipe meta (name, servings, prep seconds, cook seconds, restrictions/tags) and the detected ingredients list with quantity, unit, name, and `matched` (product id + name) or null for "Producto nuevo" (`Coincide con producto` / `Producto nuevo`), plus the active provider name/model for the footer line. Extend the existing GenerateRecipeWithAi/RecipeNormalizer response if needed without breaking the current form-fill behaviour.

S6 — Import screen backend. Fix the broken flow: add the missing GET page route (`recipes.import.index` → Inertia page `recipes/Import`), keep/adjust the preview POST endpoints (`recipes.import.json-ld`, `recipes.import.cooklang`) to return the preview payload the design shows (name, description, servings, times, difficulty, ingredients with quantity/unit/name and catalog-match flag `matched`/`new`, cookware list, steps with section grouping, timers) and the confirm endpoint (`recipes.import.review`) that creates the recipe and redirects to its page (or editor). Clean up the old redirect to the non-existent route.

S7 — Cook mode data: the Cook page props must include, besides the recipe's own steps (with images/timers/section), the referenced linked recipes' steps payloads so "entering" a linked recipe is client-side (no extra round trip), plus the main recipe id/name for the banner and return path.

S8 — Frontend (T2/T3/T4): list view for both scopes, viewer + add-to-shopping modal, editor page (two columns, accordions with counters, ingredient 2-row grid, steps toolbar/insert chips/cooklang+preview/subrecipe modal/step photos/timers, Clasificación y origen with collection + tags, cover local preview only as the design states), AI modal, cook mode (full screen, progress, timer card, step photo, needs card, linked-recipe banner/enter/return, wake-lock pill) and import page with tabs, preview and loading/error states. Locales es-ES/en-US.

S9 — Tests: backend coverage for S1-S6 (search/difficulty filters, card payload, show products grouping + subrecipe block, add-to-shopping preview/confirm incl. personal product creation, AI response ingredients matched flag, import preview/confirm flow); keep existing recipe/collection/reference/AI/import tests green.

S10 — Verification: the recipe test filters, types:check, prettier/eslint on touched frontend, Pint, PHPStan (TMPDIR workaround), migrations if any; parent runs the single build and Playwright captures for each view.

## Tasks

- T1 (S1-S7, S9 backend) list filters/payloads + viewer products + add-to-shopping preview/confirm + editor supporting fields/step photo/subrecipe catalog + AI response + import flow fix + cook payloads + tests — route: worker — commit:
- T2 (S8 frontend – listing, viewer, add modal) — route: worker — commit:
- T3 (S8 frontend – editor, AI modal, subrecipe modal) — route: worker — commit:
- T4 (S8 frontend – cook mode + import page) — route: worker — commit:

## Log

L1 (user, verbatim): "Vamos a implementar las nuevas recetas, la mismas vista para de editar la receta es la misma que para crear, alli esta el boton de la IA con su modal y todo lo necesario, mira tambien el listado de recetas nuevas, el nuevo sistema de modo cocina dado que ahora hay hasta enlace entre recetas que se han enlazado en el recetario. Analiza y preguntame cualquier duda antes de comenzar"
L2 (user decisions): same new list design for both Recetas del hogar and Mi Cookbook; include the Importar receta screen; "Producto nuevo · Se creará" creates a personal product of the user; cook-mode linked recipes use their own steps with a banner and return to the same main step.
