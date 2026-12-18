# new-branding-components

Adapt HomeSide's reusable web UI components to the new light/dark Stitch designs in `/home/developer/new-branding-web`: design tokens (radius, warning/info, named typography scale), shadcn-vue primitives, table, delete confirmation modal and reusable body components. Sidebar/shell and pages stay untouched in this pass.

## Specs

S1 — Color tokens from the new designs (`/home/developer/new-branding-web/dashboard_web/code.html:12-50`): `'primary-hover': '#185851'`, `'primary-active': '#124A45'`, `'brand-seaglass': '#2FA090'`, `'brand-sage': '#7CCBA2'`, `'brand-moss': '#D9E8B6'`, `'brand-sand': '#F4F1E8'`, `'brand-mist': '#E6ECEF'`, `'brand-slate': '#5B6770'`, `'warning': '#7B7460'`, `'warning-foreground': '#654A00'`, `'info': '#71757B'`, `'info-foreground': '#184E88'`. User decision: "Usar los hex de los diseños" and "Hex del diseño tal cual"; `components/dashboard/DashboardAlerts.vue` is adjusted only if it becomes illegible. All other light/dark palette values stay as they are.

S2 — Global radius scale (`dashboard_web/code.html:66-73`): `'xs': '4px'`, `'sm': '6px'`, `'md': '8px'`, `'lg': '12px'`, `'xl': '16px'`, `'2xl': '24px'`, `'full': '9999px'`, applied globally in `resources/css/app.css` ("Escala global en app.css").

S3 — Named typography scale and font aliases (`dashboard_web/code.html:87-109`):
`'display-lg': ['48px', { lineHeight: '1.1', letterSpacing: '-0.02em', fontWeight: '800' }]`,
`'display-lg-mobile': ['32px', { lineHeight: '1.15', letterSpacing: '-0.015em', fontWeight: '800' }]`,
`'headline-lg': ['36px', { lineHeight: '1.2', letterSpacing: '-0.015em', fontWeight: '800' }]`,
`'headline-lg-mobile': ['28px', { lineHeight: '1.25', letterSpacing: '-0.01em', fontWeight: '800' }]`,
`'headline-md': ['30px', { lineHeight: '1.25', letterSpacing: '-0.01em', fontWeight: '700' }]`,
`'headline-sm': ['24px', { lineHeight: '1.3', fontWeight: '700' }]`,
`'title-md': ['20px', { lineHeight: '1.35', fontWeight: '700' }]`,
`'body-lg': ['18px', { lineHeight: '1.6', fontWeight: '400' }]`,
`'body-md': ['16px', { lineHeight: '1.6', fontWeight: '400' }]`,
`'body-sm': ['14px', { lineHeight: '1.5', fontWeight: '400' }]`,
`'label-md': ['14px', { lineHeight: '1.2', fontWeight: '600' }]`,
`'caption': ['12px', { lineHeight: '1.4', fontWeight: '400' }]`,
`'code': ['13px', { lineHeight: '1.5', fontWeight: '400' }]`;
fonts `'display'/'headline'/'title': '"Nunito Sans"'`, `'body'/'label'/'caption': '"Inter"'`, `'code': '"JetBrains Mono"'`. Scoped to tokens + reusable components: "Solo reutilizables por ahora" (pages keep their current utilities).

S4 — Motion/spacing tokens (`dashboard_web/code.html:74-86,110-130`): `transitionDuration: state-change 150ms, surface-enter 200ms, surface-exit 150ms`; `transitionTimingFunction: state-change ease-out, surface-enter cubic-bezier(0.2, 0, 0, 1), surface-exit cubic-bezier(0.3, 0, 1, 1)`; `page-gutter-mobile 16px, page-gutter-tablet 24px, page-gutter-desktop 32px, content-max 1280px`.

S5 — Buttons (`dashboard_web/code.html:240-246`, `modal_de_confirmaci_n_web/code.html:359-365`): `h-10 px-4 rounded-md font-label text-label-md`; primary `bg-primary hover:bg-primary-hover`; secondary `bg-secondary hover:bg-muted`; outline `border border-border bg-card hover:bg-secondary`; ghost icon `w-8 h-8 rounded-md text-muted-foreground hover:bg-secondary hover:text-destructive`; destructive `bg-destructive hover:opacity-90`.

S6 — Table (`gastos_web/code.html:261-290`): section `rounded-lg border border-border bg-card overflow-hidden`; title bar `px-5 py-4 border-b`; `thead` `border-b border-border bg-secondary`, `th` `px-5 py-3 font-label text-label-md`; `tbody` `divide-y divide-border`; row `hover:bg-secondary`; `td` `px-5 py-3.5`, body cells `font-body text-body-sm text-muted-foreground`, amounts `font-label text-label-md tabular-nums`; row action `w-8 h-8 rounded-md text-muted-foreground hover:bg-secondary hover:text-destructive`.

S7 — Delete confirmation modal (`modal_de_confirmaci_n_web/code.html:343-366`): overlay `fixed inset-0 z-50 bg-foreground/40 p-6`; panel `w-full max-w-md rounded-lg border border-border bg-card text-card-foreground p-6 shadow-lg flex flex-col gap-5`; icon `w-10 h-10 rounded-full bg-destructive/10 text-destructive` + `alert-triangle w-5 h-5`; title `font-title text-title-md text-foreground text-balance`; description `font-body text-body-sm text-muted-foreground text-pretty`; footer `flex items-center justify-end gap-3 pt-1`: Cancelar (`h-10 px-4 rounded-md border border-border bg-card text-foreground font-label text-label-md hover:bg-secondary`) first, Eliminar (`h-10 px-4 rounded-md bg-destructive text-destructive-foreground font-label text-label-md hover:opacity-90`) second; no X close control.

S8 — Reusable `ConfirmDialog` built on S7, and DeleteUser simplified: user "ConfirmDialog y simplificar DeleteUser" and "Quitar contraseña en backend y frontend". `DeleteUser.vue` uses the simple confirmation flow without a password field; `ProfileDeleteRequest` stops validating the current password and the PHP tests for account deletion are updated accordingly.

S9 — Cards/stat tiles (`dashboard_web/code.html:251-255`): `rounded-lg border border-border bg-card p-4|p-5|p-6`, no shadow; stat tile label + `w-8 h-8 rounded-md bg-secondary` icon box + `text-headline-sm tabular-nums` + `text-caption`.

S10 — Form controls (`a_adir_gasto_web/code.html:162,209-211,366`): label `font-label text-label-md`; input `h-10 rounded-md border border-input bg-card px-3 font-body text-body-sm`; error `text-caption text-destructive`; textarea `rounded-md px-3 py-2`; select `h-10 pl-3 pr-8`; switch `h-6 w-11 rounded-full bg-primary`; checkbox `w-5 h-5 rounded border-input text-primary`.

S11 — Badges (`gesti_n_de_usuarios_web/code.html:215,274-281`): `inline-flex px-2.5 py-0.5 rounded-full` with `bg-secondary|bg-muted|bg-accent`, `font-caption text-caption`, no border.

S12 — Tabs (`gastos_web/code.html:204-209`): list `inline-flex rounded-md bg-secondary p-1 gap-1`; active `flex-1 h-9 px-3 rounded-sm bg-card border border-border`; inactive `text-muted-foreground hover:text-foreground`.

S13 — Empty state (`dashboard_vac_o_web/code.html:317-345`): `rounded-md bg-secondary px-6 py-8` centered; icon circle `w-12 h-12 rounded-full bg-card border` with `w-5` icon; `text-label-md` title; `text-body-sm` description.

S14 — Dialog/sheet surfaces follow S7 overlay/panel: overlay `bg-foreground/40`, panel `rounded-lg` (12px), `shadow-lg`, `p-6`.

S15 — Scope boundary: "El sidebar nos quedamos con el nuestro, nos interesa los diseños del cuerpo que iremos migrando paulatinamente" and "Solo reutilizables por ahora": `AppSidebar`, `AppHeader`, `NavMain`, `NavMenuItem`, layouts, `pages/**` and page-specific components (`economy/*`, `lists/*`, `recipes/*`, etc.) are not modified in this pass. Existing pagination, responsive behaviour and `sonner` toasts are kept.

S16 — Verification: `npm run lint:check`, `npm run types:check`, `npm run build`, and the PHP settings tests (`tests/Feature/Settings/ProfileUpdateTest.php`) must pass; `DESIGN.md` frontmatter is synced with the chosen warning/info hexes and radius scale.

## Tasks

- T1 (S1-S4) tokens in `resources/css/app.css` + `DESIGN.md` sync — route: inline — commit: 5e788eb
- T2 (S5,S9-S14) shadcn-vue primitives restyle: button, card, input, textarea, select, label, field, switch, checkbox, badge, tabs, empty, dialog, sheet, alert-dialog — route: inline — commit: 772b88d
- T3 (S6) table primitives + `DataTable.vue` — route: inline — commit: 772b88d
- T4 (S7,S8) `ConfirmDialog.vue`, `DeleteUser.vue`, `ProfileDeleteRequest`, PHP tests — route: inline + verify (high risk: security) — commit: bbae06b
- T5 (S9,S5) reusable body components: `Heading.vue`, `SearchInput.vue`, `admin/IconAction.vue`, `dashboard/DashboardStatsGrid.vue`, `ModuleTiles.vue` — route: inline — commit: c95a611
- T6 (S16) checks and docs — route: inline — commit: —

## Log

L1: He dejado nuevos diseños para la app web de homeside en /home/developer/stitch_home_management_mobile_app hay diseños tanto claros como oscuros, lo primero que quiero es que los analices para actualizar los componentes retulizables como tablas, el modal confirmar eliminación o cualquiera de los componentes reutilizables que tiene la app para adaptar el nuevo diseño.
L2: Ante cualquier duda pregunta antes de editar
L3: Continua con el analisis se ha movido a la carpeta /home/developer/new-branding-web y recuerda preguntar cualquier duda antes de implementar
L4: Decisiones de tokens/alcance: warning/info = "Usar los hex de los diseños"; radio = "Escala global en app.css"; tipografía nombrada = "Adoptar la escala nombrada en todo", luego acotada a "Solo reutilizables por ahora"; modal = "ConfirmDialog y simplificar DeleteUser"; backend = "Quitar contraseña en backend y frontend"; contraste warning/info = "Hex del diseño tal cual"; shell = "El sidebar nos quedamos con el nuestro, nos interesa los diseños del cuerpo que iremos migrando paulatinamente".
L5: Evidence — `routes/settings.php:22` → `app/Http/Requests/Settings/ProfileDeleteRequest.php:25` valida `'password' => $this->currentPasswordRules()` (`app/Concerns/PasswordValidationRules.php:30` = `['required', 'string', 'current_password']`); tests en `tests/Feature/Settings/ProfileUpdateTest.php:261-295`; `DeleteUser.vue` se usa en `pages/settings/Profile.vue:287`.
L6: Evidence — tokens actuales: `resources/css/app.css` 258 líneas, `--radius: 0.5rem` en L136, radios derivados L21-23, sin tokens xl/2xl, `.dark` L147-180 sin overrides warning/info; `DESIGN.md` ya declara la escala nombrada y el radio objetivo en frontmatter (L58-119) pero warning #FFF2C7 / info #E9F2FF.
L7: Evidence — inventario tipográfico: 731 líneas `text-*` y 327 `font-*` en 399 archivos; `font-brand` 0 usos; ningún test fija clases Tailwind; sin `.ai/rules` ni `design/`.
L8: T4 delegated to gentle-ai-worker; T5 delegated to gentle-ai-worker (context backstop at 151k). Locale copy `settings.deleteAccount.confirmationDescription` reworded in `en-US.ts`/`es-ES.ts` to drop the password mention.
L9: Implemented dark overrides not present in designs: `--primary-hover: #6db28f`, `--primary-active: #5a9a7b` in `.dark` (designs use `hover:opacity-90` in dark); dark `warning`/`info` inherit the light hexes per "Hex del diseño tal cual".
L10: Checks — `vendor/bin/sail npm run build` exit 0 (twice); `types:check` passed; prettier `--check` passed on changed files; eslint as root in container: 0 errors (36 ignored-file warnings for ignored `ui/**`); `vendor/bin/sail artisan test --compact tests/Feature/Settings/ProfileUpdateTest.php`: 13 passed / 69 assertions; Pint passed. `npm run lint:check` blocked by container-only `EACCES` on root-owned `storage/app/private/households/01a2128c-18fb-72de-a71f-c474aa009111` (unrelated runtime dir).
L11: Slice boundary — 618 authored changed lines across 4 commits on `feat/new-branding-components` (past the ~400-line single-slice guide; delivered as chained work-unit commits, nothing pushed).
L12: Independent verifier (gentle-ai-verify) — S7 pass, S8 pass; static probe + php -l, no regression; only functional change is the requested password removal; advisories cosmetic (overlay p-6, responsive footer). Suggested extra probes (auth-required deletion, password ignored) not added per no-extra-cases rule.
L13: Native RDD review — lineage `review-8e69b16cc9d33f24` (tier medium, 51 files, 622 lines, lenses risk/readability/reliability). After `managed_assets_outdated` sync, group capture failed with `reviewer-empty-output`: model `nan/mimo-v2.6-flash` spent 21840 reasoning tokens (reasoning high, stopReason length) on `review-readability`, no verdict, `mutation_performed: false`. No reviewer routing command available; routing is frozen from the session profile. Human decision: stop native review here, close on implementation + independent verification. Lineage remains `reviewing` (not approved).
