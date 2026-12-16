# ui-kit-package

Add the missing reusable components from the user's HomeSide component package (light + dark HTML, delivered in chat) and align the existing primitives with the kit where the user decided the kit wins. Branch `feat/ui-kit-package` off `feat/views-migration`.

## Specs

S1 — Source: the light/dark "Paquete de Componentes (Web)" HTML the user pasted (tokens match `resources/css/app.css`). Missing components to create in `resources/js/components/ui/`: date picker, quantity stepper, progress bar, step flow, status badge, color swatch picker.

S2 — Table/pagination: user "Densidad compacta del kit + paginación compacta". Kit table: `thead tr` `border-b border-border bg-secondary/50 font-caption text-caption text-muted-foreground`; `th` `px-4 py-2.5 font-label`; `td` `px-4 py-2.5` body `font-body text-body-sm`; rows `divide-y divide-border`; links `text-primary font-label text-caption hover:underline`. Pagination inside the table card: footer `px-4 py-2.5 border-t border-border bg-background flex items-center justify-between font-caption text-caption text-muted-foreground`, count "Mostrando X–Y de Z", rows-per-page select `h-8` `font-caption text-caption`, page buttons `h-7 px-2.5 rounded-md border border-border bg-card text-foreground hover:bg-secondary` with current `bg-primary text-primary-foreground`, labels Anterior / numbers / Siguiente.

S3 — Controls: user "Adoptar el kit en los tres controles". Checkbox `size-4 rounded border-input text-primary`; switch track `h-6 w-10 rounded-full p-0.5` with thumb `size-5 bg-card shadow-sm`, dark thumb `dark:bg-background`, checked travel 16px (`translate-x-[16px]`), unchecked `translate-x-0`; input, textarea and select trigger background `bg-background` (not `bg-card`), select trigger hover `hover:bg-secondary/40`.

S4 — ConfirmDialog / AlertDialog: user "Adoptar la versión compacta del kit". Panel `rounded-lg border p-4 shadow-xl gap-3 sm:max-w-md`; ConfirmDialog header `flex items-start gap-3`, icon circle `w-9 h-9 rounded-full bg-destructive/15 text-destructive` with `AlertTriangle w-4 h-4`, title `font-title text-title-md`, description `font-caption text-caption text-muted-foreground`, footer `gap-2`, Cancelar `bg-secondary text-secondary-foreground hover:bg-muted` and Eliminar `bg-destructive text-destructive-foreground hover:opacity-90`, both `h-9 px-3.5 rounded-md font-label text-label-md`.

S5 — Buttons: add size `xs`: `h-7 px-2.5 font-caption text-caption` and size `icon-round`: `size-10 rounded-full shadow-sm` (FAB, `bg-primary` with `plus w-5 h-5`), keeping all existing variants/sizes. Link buttons in tables use `variant="link" size="xs"`.

S6 — Badge/StatusBadge: Badge gains `accent` (`bg-accent text-accent-foreground`) and `warning` (`bg-warning/20 text-warning-foreground`) variants. New `StatusBadge` chip `inline-flex items-center gap-1 px-2.5 py-1 rounded-full font-caption text-caption` with tones: `success` (`bg-accent text-accent-foreground` + `Check w-3 h-3`), `pending` (light `bg-warning/20 text-warning-foreground`, dark `dark:bg-secondary dark:text-foreground dark:border dark:border-border` + dot `w-2 h-2 rounded-full bg-warning`), `urgent` (`bg-destructive text-destructive-foreground`), `neutral` (`bg-secondary text-secondary-foreground` + dot `w-2 h-2 rounded-full bg-primary`).

S7 — Empty: keep current tinted variant as default; add `variant="dashed"` (`rounded-lg border border-dashed border-border bg-card p-4` centered, gap-2) and `EmptyMedia` variant `icon-sm` (`w-10 h-10 rounded-full bg-secondary text-primary`) per the kit empty card.

S8 — New components:
- `date-picker`: popover `w-72 rounded-xl border border-border bg-card shadow-lg p-3.5` with month navigation (`w-9 h-9 rounded-md border border-border bg-background hover:bg-secondary`), month/year toggle, 7-column day grid (selected `bg-primary text-primary-foreground font-label`, today `bg-secondary text-primary ring-1 ring-primary/40 font-label`), scrollable month/year lists (`max-h-48 overflow-y-auto rounded-lg border border-border bg-background p-1`), footer quick buttons Hoy/Ayer (`h-8 px-2.5 rounded-md bg-secondary font-caption text-caption`) and Listo (`h-8 px-3 rounded-md bg-primary ... font-caption hover:bg-primary-hover`); two-way `modelValue` (ISO `YYYY-MM-DD` string or empty), `min`/`max` optional, i18n labels in both locales, keyboard/Escape/click-outside close.
- `quantity-stepper`: `inline-flex items-center rounded-md border border-border bg-background`, minus/plus buttons `w-9 h-9 hover:bg-secondary`, value `w-9 text-center font-label text-label-md tabular-nums`; `modelValue` number, `min` default 1, `step` default 1, `aria-label`s.
- `progress`: track `w-full h-2 rounded-full bg-secondary overflow-hidden`, fill `h-full rounded-full bg-primary`, `role="progressbar"` with `aria-valuenow/min/max`.
- `step-flow`: `grid gap-1.5` pills `h-8 px-1 rounded-md flex items-center justify-center font-caption text-caption whitespace-nowrap`, current `bg-primary text-primary-foreground`, others `bg-secondary text-secondary-foreground`; props `steps` (string[]) and `current` index.
- `status-badge`: per S6.
- `color-swatch-picker`: swatches `w-7 h-7 rounded-md` with active `ring-2 ring-ring ring-offset-2 ring-offset-card`, props `modelValue`/`options`, accessible color labels, emits update.

S9 — Toast (Sonner): kit toast is `rounded-lg border border-border bg-card shadow-md p-3`, icon circle `w-8 h-8 rounded-full bg-accent text-accent-foreground`, title `font-label text-label-md`, description `font-caption text-caption text-muted-foreground`, close button `text-muted-foreground hover:text-foreground`; align `ui/sonner/Sonner.vue` styling to it without changing the Toaster usage contract.

S10 — Inline adoption: user "Crear y usar donde ya haya patrón inline" — replace inline color swatches in `resources/js/pages/admin/Categories/Index.vue` with `color-swatch-picker`, the quantity stepper in `resources/js/components/lists/ProductDetailModal.vue` with `quantity-stepper`, and the date input in `resources/js/components/economy/TransactionForm.vue` with `date-picker`. Keep behaviour/payloads unchanged.

S11 — Verification: `npm run build`, `npm run types:check`, eslint and prettier on touched files; no test asserts Tailwind classes.

## Tasks

- T1 (S5,S6,S7,S8) new primitives + Badge/Empty/Button/controls kit alignment + locales (date picker/stepper) — route: worker — commit: d18555b
- T2 (S2,S4,S9) Table density + DataTable compact pagination + AlertDialog/ConfirmDialog compact + Sonner toast — route: worker — commit: 05de0f2
- T3 (S10) inline adoption in Categories, ProductDetailModal, TransactionForm — route: worker — commit: 2bfa66d

## Log

L1: Te he creado un paquete de componentes en formato claro <!DOCTYPE html>… y en oscuro <!DOCTYPE html>… para que puedas revisar los componentes creados y añadas los que veas que faltan (light + dark HomeSide component kit HTML pasted in chat, sections: tokens/typography, buttons, form controls + custom date picker, tabs/chips/flow, cards, data table + pagination, alerts + modal).
L2: Decisiones: tabla = "Densidad compacta del kit + paginación compacta"; controles = "Adoptar el kit en los tres controles"; ConfirmDialog = "Adoptar la versión compacta del kit"; adopción = "Crear y usar donde ya haya patrón inline".
L3: Evidence — kit files are not on disk under `/home/developer/new-branding-web`; specs above come from the pasted HTML. App already had: tokens/tipografía, Button primary/secondary/outline/destructive/icon, Input/Textarea/Select, Tabs, Card, Badge base, AlertDialog/ConfirmDialog, Table/DataTable, Sonner, HouseholdSwitcher, Field/error.
L4: Implementation notes — `QuantityStepper` gained an opt-in `editable` prop (typed decimals, comma/dot parsing, clamp/round to step) because `ProductDetailModal` previously allowed typing fractional quantities; `editable` defaults false. T2/T3 needed no locale changes (existing `common.pagination.previous/next` keys reused). Repo eslint/prettier ignore `resources/js/components/ui/*`, so those files are validated by build + types:check only. Checks: build and types:check passed after each task; eslint/prettier clean on non-ui changed files. Database `households/join` backend lives on `feat/views-migration` commit 5b53932 (7 tests / 43 assertions).
