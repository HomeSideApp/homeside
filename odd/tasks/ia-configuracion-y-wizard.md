# ia-configuracion-y-wizard

AI configuration round: harden editable prompts/model settings, build the new installation and household
AI-configuration pages from the Stitch designs (plus the "IA del hogar" card in Ajustes del hogar), and remove
the AI wizard step after creating a household.
Branch `feat/ia-configuracion-y-wizard` stacked on `feat/hogares-rediseno`.

## Decisions (from the user)

- Keep the three AI levels (installation, household, user) as decided; no removal of layers.
- Approved hardening: save-time prompt validation (firewall + normalisation + limit), model/capability validation at
  save, `max_tokens` floor for structured agents, installation global `extra_prompt` through the same compositor
  pipeline.
- Global (installation) and household AI configuration get their own redesigned pages; Ajustes del hogar gains the
  "IA del hogar" card; hardening hints/limits/validation apply to every AI configuration surface (installation,
  household, user).
- After creating a household the user goes straight to the household (dashboard); the AI wizard step is removed.

## Design sources

- Installation AI config: `/home/developer/new-branding-web/admin_configuracion_ia_web/code.html`
  (Stitch `Admin — Configuración de IA del Sistema (Web)`).
- Household AI config: `/home/developer/new-branding-web/hogar_configuracion_ia_web/code.html`
  (Stitch `Hogar — Configuración de IA (Web)`).
- Updated Ajustes del hogar (adds "IA del hogar" card between Economía and Miembros):
  `/home/developer/new-branding-web/ajustes_del_hogar_web/code.html`,
  `/home/developer/new-branding-web/ajustes_del_hogar_web_oscuro/code.html`.
- User AI config (already matching): `/home/developer/new-branding-web/perfil_y_configuraci_n_web/code.html`.
- Copies under `/home/developer/stitch-reference/designs/ia/` (light designs; dark via app tokens).

## Specs

- S1 (user request, verbatim): "si y ademas te he dejado ya los diseños para el global y el hogar y actualizado los ajustes de lugar si para estas correcciones dices que hay que tocar algo del diseño ajustalo en todas las configuraciones de la IA. Quita el paso de la creación de IA al acabar de crear el hogar que el usuario vaya al hogar y se lo configure."
- S2 — Package (`homeside/laravel-ai-agents`, repo `/home/developer/laravel-ai-agents`, branch
  `feat/prompt-layers-and-tenant-settings`, synced into `vendor/homeside/laravel-ai-agents`):
  - `ai_global_settings` becomes tenant-aware (nullable tenant key column via tenant config foreign key, unique
    `(tenant, module)` replacing unique `module`), model exposes installation vs tenant rows without changing the
    existing `global()`/`forModule()` installation semantics.
  - `PromptCompositor` layer order: (1) immutable hierarchy rules, (2) installation global extra prompt,
    (3) installation module extra prompt, (4) `ai_agents.platform_prompt`, (5) tenant/household global extra prompt,
    (6) tenant/household module extra prompt, (7) existing `module_ai_configurations` instructions
    (user → tenant scope), (8) domain context, (9) execution context, (10) integrity reminder. Every editable layer is
    normalised + limited to `MAX_LAYER_CHARS` (8000) and firewall-inspected/sanitised/blocked like the existing
    household instructions layer.
  - Prompt categories: `economy` (ticket analysis) → `economy`, recipes → `recipes`, everything else (general,
    assistant, translations, image generation) → `general`.
  - Execution context gets a `useTenantConfiguration` flag (default true): when false (`household_ai_settings.use_own_ai`
    off), `ProviderResolver` skips the tenant provider scope, `AgentConfigurationResolver` skips tenant config rows and
    `PromptCompositor` skips the tenant extra-prompt layers; tenant id stays set for data scoping (runs, conversations).
  - Package unit tests for the new behaviour where runnable (compositor layers, tenant skip) plus the app-level tests.
- S3 — Installation AI configuration page rebuilt to `Admin — Configuración de IA del Sistema (Web)`: priority-order
  card (1 Usuario, 2 Hogar, 3 Instalación), "Analizar tickets con IA fuera de este servidor" toggle (installation
  setting stored in `platform_settings`, default true), provider list cards (name · model, Activo/Respaldo badge,
  modules + privacy, "Configurar"), "Explorar models.dev" + "Nuevo proveedor" opening the provider form (existing
  `AiProvidersForm` fields: connection name, driver, model + catalog search, URL, API key, temperature, context,
  output limit, capability switches + reasoning effort, privacy, fallback policy, module checkboxes, test connection),
  models.dev explorer dialog, and "Prompts Extra Globales de la instalación" card with global prompt +
  Economía (análisis de tickets) / Recetas / Uso general module prompts. Single "Guardar cambios" saves flags +
  prompts. Provider creation/update keeps per-provider endpoints.
- S4 — Household AI configuration page (new route `GET /households/{household}/settings/ai`, name
  `households.ai-settings.edit`; update `PUT /households/{household}/ai-settings`, name
  `households.ai-settings.update`): header breadcrumb Hogares / {name} / Configuración de IA, h1 "IA del hogar",
  Cancelar + Guardar cambios; "Usar IA propia para este hogar" switch with "Personalizada"/"Heredada" badge and the
  inheritance copy (with the installation provider summary when off, `household_ai_settings.use_own_ai`); ticket
  cloud toggle (`household_ai_settings.allow_cloud_tickets`, default true); "Proveedores de IA del hogar" cards +
  Nuevo proveedor/Configurar/Explorar models.dev/catalog (same provider form as installation, household scope);
  "Prompts Extra del hogar" card (household global + Economía/Recetas/Uso general module prompts stored as tenant
  rows of `ai_global_settings`). Admin-only (households manage policy). The old per-agent "Preferencias" form is no
  longer shown here (legacy `PUT .../module-config` endpoint stays for API compatibility).
- S5 — Ajustes del hogar (admin variant) adds the "IA del hogar" card between Economía and Miembros: title, subtitle
  "Proveedores, privacidad y prompts para {name}", Personalizada/Heredada badge, inheritance description and
  "Configurar IA del hogar" button linking to `households.ai-settings.edit`.
- S6 — Hardening at save: prompt fields (`extra_prompt` installation/household global+module, household
  `additional_instructions` on the legacy endpoint, API variants) are normalised, limited to 8000 chars and inspected
  with the package firewall at save (`InspectsPrompt` contract): blocking findings fail validation with a clear
  message; over-limit/normalised text rejected with validation errors instead of being silently stored. Provider
  save (household, installation, user, web + API) validates that every assigned module's required capabilities are
  declared by the provider (economy → vision + structured/json, recipes → structured/json, assistant → tools,
  translations → structured/json, image generation → its capability); `module-config` save validates the agent's
  required capabilities for the chosen provider/model and enforces a `max_tokens` floor of 512 for structured-output
  agents. Validation errors are visible in the forms. Also fix admin request validation to use the same
  capability/parameter rules as household/user requests.
- S7 — Cloud ticket analysis gating across levels: effective permission = installation `allow_cloud_tickets`
  (default true) AND household `allow_cloud_tickets` (default true) AND user consent (`ai_receipt_consent_at`) when
  the resolved provider is cloud (self_hosted/local providers never need it). `CloudAiConsent`/`TicketAnalyzer`/
  `AnalyzeEconomicDocumentJob` use the layered check and surface a distinct user-visible failure state when blocked
  at installation/household level; user profile page shows/updates its own consent as today.
- S8 — User AI configuration page (`Perfil y Configuración` → Privacidad e IA) keeps its design and gets the same
  hardening affordances/validation messages (limits, capability/module errors) as the other two surfaces.
- S9 — Wizard removal: `POST /households` (web) redirects to `dashboard` (active household already set by
  `CreateHousehold`); remove wizard routes (`households.wizard`, `households.wizard.complete`,
  `households.wizard.ai-catalog.search`), controller methods, `renderWizard`, `searchProvidersWizard`, the
  `households/Wizard.vue` page, its i18n keys and the step indicator remnants; update tests and e2e page objects.
- S10 — API v1 parity for the new AI configuration: installation AI settings and household AI settings
  (`use_own_ai`, `allow_cloud_tickets`, prompts) readable/updatable through `api.v1.*` (following existing admin and
  household AI route conventions), with the same validation/hardening and tests. Existing API contracts stay intact.
- S11 — i18n en-US/es-ES for every new string (escaped `@`/`{}`), gates green, browser verification with captures
  (installation AI page, household AI page, updated Ajustes card, validation errors, after-create redirect to the
  household dashboard) and preserved existing e2e flows.

## Tasks

- T1 (S2) package: tenant-aware `ai_global_settings`, compositor prompt layers + firewall/normalisation of installation
  prompts, `useTenantConfiguration` flag in resolver/composer, package tests, vendor sync — route: worker — commit: package 1b5a79b (mirrored in /home/developer/laravel-ai-agents branch feat/prompt-layers-and-tenant-settings)
- T2 (S3,S6,S7,S9 backend) app backend: platform + household AI settings storage/actions/routes, prompt save
  validation + hardening, provider capability validation + max_tokens floor, layered cloud-ticket consent, wizard
  removal, tests — route: worker — commit: a4f38e2
- T3 (S3,S4,S5,S6,S7,S8,S10 backend) app backend/API: admin global endpoints + unified settings update, household
  AI settings update + API v1 parity, admin validation fixes, tests — route: worker — commit: a4f38e2
- T4 (S3,S4,S5,S6,S7,S8,S9,S11 frontend) admin global page, household AI page, Ajustes card, hardening hints/errors
  across all three surfaces, wizard removal in Create/i18n/e2e page objects — route: worker — commit: 0557bbb
- T5 (S1-S11) verify: focused tests (package + app + API), gates, browser captures light/dark + validation states +
  create→dashboard flow — route: worker+inline — commit: docs

## Log

- L1 (user request, verbatim): "si y ademas te he dejado ya los diseños para el global y el hogar y actualizado los ajustes de lugar si para estas correcciones dices que hay que tocar algo del diseño ajustalo en todas las configuraciones de la IA. Quita el paso de la creación de IA al acabar de crear el hogar que el usuario vaya al hogar y se lo configure."
- L2 (evidence): Stitch project 2764483313725490732 (103 screens) new/updated designs downloaded: `Admin — Configuración de IA del Sistema (Web)` node_12312247314756246059, `Hogar — Configuración de IA (Web)` node_955712901588667650, updated `Ajustes del Hogar (Web)` node_5208926204593640013; saved to `new-branding-web/{admin_configuracion_ia_web,hogar_configuracion_ia_web}` and `stitch-reference/designs/ia/`. Current code: no household/installation AI settings (`use_own_ai`, cloud ticket toggle), module `extra_prompt` rows unused by `PromptCompositor`, global `extra_prompt` raw/uninspected, no save-time firewall, admin provider requests skip capability validation, `module-config` accepts `max_tokens` without floor, creation returns `households/Wizard` (`renderWizard`), package repo `/home/developer/laravel-ai-agents` develop @ 0ce258c while vendor lock pins ee4f1a42.
- L3 (result T1 package): `ai_global_settings` gains tenant key `household_id` (package tenant migration 2026_01_01_100006, unique `(household_id, module)`, installation rows null), model helpers `forTenantGlobal/forTenantModule` keeping `global()/forModule()` installation-scoped; `PromptCompositor` now composes 10 layers with installation global/module and tenant global/module extra prompts normalised (8000 cap) + firewall-inspected as subordinate blocks; category mapping economy|recipes|general; `AiExecutionContextData::$useTenantConfiguration` (default true) skips tenant provider scope, tenant module config and tenant prompt layers; context flag wired through `AiAgentManager`/`ImageExecutor`/resolvers. App unit tests 33 passed / 126 assertions (PromptCompositorTest, AiGlobalSettingTest, ProviderResolverTenantConfigurationTest, AgentConfigurationResolverTest, stale getHouseholdInstructions test replaced). Package files mirrored to `/home/developer/laravel-ai-agents` branch `feat/prompt-layers-and-tenant-settings` (not pushed).
- L4 (result T2/T3 backend): migrations `household_ai_settings` (unique household, `use_own_ai` default false, `allow_cloud_tickets` default true) + `household_id` on `ai_global_settings` applied to dev DB; `PlatformSetting::getBool/setBool` for installation `ai.allow_cloud_tickets`; `AiPromptService` (canonical categories, normalise, 8000 limit, firewall rejection, tenant-null/tenant persistence), `InstallationAiSettings`/`HouseholdAiSettings`, `AiProviderCapabilityValidator` (module capability map + agent capabilities + 512 `max_tokens` floor), `CloudAiConsent` layered (installation AND household AND user consent; local/self-hosted exempt) with `CloudAiDisabledException` → job codes `ai_disabled_by_installation`/`ai_disabled_by_household`; `useTenantConfiguration` wired at recipe generation, tickets, assistant, translations, image generation; unified routes `PUT /admin/ai-settings` (`admin.ai-settings.update`), `GET /households/{h}/settings/ai` + `PUT /households/{h}/ai-settings` (`households.ai-settings.edit/update`), `api.v1.admin.ai-settings.update` and `api.v1.households.ai-settings.show|update`; legacy prompt/module-config endpoints hardened; `editSettings` adds `ai_settings.use_own_ai`; wizard routes/methods removed and `store` redirects to `dashboard`. Tests: 173 passed / 807 assertions (18 affected/new files) + 28 passed / 203 assertions in new `tests/Feature/Ai/*`; Pint PASS; PHPStan OK.
- L5 (result T4 frontend): admin page rebuilt (`admin/AiProviders/Index.vue`), new `households/settings/AiConfig.vue`, `AiPromptsSection.vue`, `PromptField.vue` (8000 hint + counter + inline errors), `Edit.vue` IA del hogar card, provider form surfaces capability/module errors, Profile keeps layout with hardening hints, wizard i18n keys + page removed, e2e `HouseholdCreatePage` expects dashboard. lint/format/types/build green.
- L6 (verification T5 + fixes): Chromium `testing_e2e`: temp spec 5/5 (installation page light/dark + firewall rejection not persisted; household page light/dark + own-AI toggle persisted + rejection; Ajustes card Personalizada/Heredada; Profile AI tab; create-household lands on `/dashboard` without wizard) and existing `e2e-06` (4) + `e2e-15-16-18` (3) 7/7 green. Captures: `ia-instalacion-{light,dark,error-light}.png`, `ia-hogar-{light,dark,error-light}.png`, `ia-ajustes-hogar-card-{light,inherited-light}.png`, `ia-perfil-light.png`. Fixed after verification: missing `CheckCircle2` imports in `Index.vue`/`AiConfig.vue` (saved icon) and Prettier formatting. Accepted as-is: duplicate top-layout + header breadcrumb on AiConfig (same pattern as Edit.vue/settings) and provider cards' extra controls (Global badge/URL/default/test/delete) beyond the design; `/households/{h}/settings/ai-providers` legacy URL kept alongside new `/settings/ai`; Show/AppSidebar links updated to `/settings/ai`; obsolete `households/settings/AiProviders.vue` removed by parent; `Wizard.vue` removed.
- L7 (notes): package branch `feat/prompt-layers-and-tenant-settings` in `/home/developer/laravel-ai-agents` is local-only (composer.lock in homeside still pins the published ref; vendor synced manually) — needs push/tag + composer update when publishing. `household_ai_settings.use_own_ai` defaults false, so existing households ignore their household providers/prompts until the toggle is enabled.
