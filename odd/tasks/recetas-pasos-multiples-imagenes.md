# recetas-pasos-multiples-imagenes

Each recipe step can carry one or MORE images. Starts from the `recipe-formats` package change (already done: Step has an `images` list and the JSON-LD extractor collects `image`/`imageObject`) and lands the app support end to end. Branch `feat/recetas-pasos-multiples-imagenes` stacked on `feat/recetas-rediseno`.

## Specs

S1 — Schema: new `recipe_step_images` table (uuid id, `recipe_step_id` FK cascade, `path` string, `order` unsigned int default 0, timestamps, index on step) ; backfill every existing `recipe_steps.image_path` value as the first image row and drop `recipe_steps.image_path` (reversible `down()` re-adds the column).

S2 — Model & payloads: `App\Models\RecipeStepImage`; `RecipeStep::images()` hasMany ordered by `order`; step payload exposes `images: [{id, image_url, order}]` plus keeps `image_url` = first image URL (BC); `RecipeStepResource` (API) and viewer/cook/editor payloads follow the same shape; image serving route works per image (`ImageController` new type served by the image id).

S3 — Endpoints: web and API add/delete for step images accepting MULTIPLE per step: POST adds one (existing POST `recipes/{recipe}/steps/{step}/image` may keep adding an image) and DELETE removes a specific image (add `.../images/{image}` web + API variants); uploads use the same `Image::fromUpload` pipeline and delete the stored file when the row is removed; deleting a step/recipe deletes all its images (DB cascade + files).

S4 — Create/Update/Fork/Import: steps payload accepts `images` (existing stored paths/urls). `RecipeDraftMapper` maps the draft step `images` URLs into the draft payload; the import preview exposes `steps[].images[]`; confirming an import stores those URLs as step images (same rule the imported cover uses: remote URL stored as the path when no local file exists). `CreateRecipe`/`UpdateRecipe` persist the images list; `ForkRecipe` copies the image rows. Keep `RecipeData` step shape in sync.

S5 — Frontend: editor step card shows all photos of a step as thumbnails with individual remove + an "Añadir foto" that accepts multiple files (persisted steps upload immediately through the new endpoint; unsaved steps queue files and upload after save like today). Import preview shows the step photos (thumbnails). Viewer and cook mode render one or more step images (first as the main photo, the rest as thumbnails/gallery).

S6 — Tests: recipe-formats change is already covered upstream; app tests cover migration backfill + rollback, multiple images per step (add/remove/order/file deletion), payload shapes (web viewer/cook/editor + API), import preview `steps[].images` and confirm storing them, fork copying images; existing recipe/import/collection tests stay green.

S7 — Verification: recipe test filters, types:check, prettier/eslint, Pint, PHPStan (TMPDIR), migration up/rollback; parent runs the single build and browser captures.

## Tasks

- T1 (S1-S4, S6 backend) migration + model + endpoints + payloads + import/fork + tests — route: worker + parent (remote URL serving + RecipeImage strategy) — commit: ba4069e
- T2 (S5 frontend) editor multiple photos + import preview photos + viewer/cook gallery — route: worker — commit: ba4069e

## Log

L1 (user, verbatim): "Si el recipe-formats tiene que tener en cada paso posibilidad de una o varias imagenes."
L2 (done, parent): `recipe-formats` repo `/home/developer/recipe-formats` branch `feat/step-images` commit cd3db48 — `Step.images` list, JSON-LD extractor collects `image`/`imageObject` (string, ImageObject, lists), `RecipeDraft` round-trip, tests 53/53 + pint + phpstan clean. The three changed src files were copied into homeside's `vendor/homeside/recipe-formats/src` so the app sees the new API until the package branch is merged/pushed.
L3 (verification so far): backend tests per worker (Recipe 158, Import 97, Collection 17), Pint, PHPStan, migration up/rollback; parent fixed two issues found in the first browser capture: remote step/cover URLs imported as paths 404'd through the local serving route (now the payload returns http(s) paths directly) and step labels showed order+1 (reverted). Re-capture running.
L4 (final capture): after the fixes, importing a JSON-LD with per-step `image` (single and list) renders the photos in the import preview and in the viewer per step, with labels Step 1/2/3 (not off by one): `storage/app/screenshots/step-images-import-preview.png` and `step-images-viewer.png`. Checks: Recipe 158 + Import 97 + Collection 17 (worker), Pint, PHPStan, types:check, prettier, eslint, build, migration up/rollback. Pending: push/merge the recipe-formats branch feat/step-images (homeside's vendor copy was synced manually until then); fork copies step image rows sharing the same stored path (deleting one fork's image could remove a file used by the other) — flagged in the worker report; the editor photo upload/removal flow was not exercised in the browser yet.
