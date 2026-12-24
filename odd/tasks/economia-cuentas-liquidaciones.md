# economia-cuentas-liquidaciones

Full economy/accounts/liquidations round: implement the new Stitch designs and the product rules decided with the user
(household common accounts, payment method per movement, private contact relation with external reimbursements,
mixed split, settlement cycles with manual open/close, per-currency balances, external participants, auto-close on
member exit, mark-paid flows). Branch `feat/economia-cuentas-liquidaciones` stacked on `develop`.

## Design sources (all downloaded 2026-12-23 from Stitch project 2764483313725490732)

Under `/home/developer/new-branding-web/` (copies in `/home/developer/stitch-reference/designs/economia/`):
- `gastos_web`, `gastos_web_oscuro` — Gastos (Web): tabs Del hogar / Personales, chips, Reembolsos con contactos, by category.
- `a_adir_gasto_web`, `a_adir_gasto_web_oscuro` — Añadir Gasto (Web).
- `editar_gasto_web`, `editar_gasto_web_oscuro` — Editar Gasto (Web).
- `economia_detalle_gasto_web`, `economia_detalle_gasto_web_oscuro` — Detalle de gasto (Web).
- `liquidar_cuentas_web`, `liquidar_cuentas_web_oscuro` — Liquidar cuentas (Web).
- `economia_cuentas_web`, `economia_cuentas_web_oscuro` — Cuentas (Web): table + modal + delete dialog.
- `economia_metodos_pago_web`, `economia_metodos_pago_web_oscuro` — Métodos de pago (Web): table + modal + delete dialog.
- `economia_importar_ticket_web`, `economia_importar_ticket_web_oscuro` — Importar ticket o factura (Web): upload + adjust + extracted preview.
- `ajustes_del_hogar_web(_oscuro)`, `ajustes_hogar_miembro_web(_oscuro)` — auto-close warning in remove/leave modals.

## Specs

- S1 (user request, verbatim): "Ya estan los diseños implementa todo lo que este listo"
- S2 — Product rules agreed (from the previous conversation, verbatim decisions summarised):
  - Settlement cycles are open/manual: a cycle starts at the last close date and closes when an admin presses
    "Cerrar liquidación e iniciar nuevo ciclo" (may cover a month, 15 days or a weekend); it counts every unsettled
    liquidable shared expense.
  - Payment state of a shared expense ("Pagado" / "Pendiente de pago") is editable only by the expense creator or
    household admins. Settlement payments are stored in a new table (no real transactions are created).
  - Liquidations are per currency. External participants of shared expenses enter the cycle balance and payments.
  - When a member leaves or is removed, if there are open accounts to settle the cycle is closed automatically before
    removing them (history records the auto-close reason and member name); the remove/leave modals warn about it.
  - Private external reimbursements (private expense marked Compartido with a contact) are marked paid manually; the
    payable amount is chosen in the form (Mitad / Total / custom amount).
  - Settlement scope: only shared household expenses paid with a personal account or with no account. Excluded:
    private expenses (personal or in household), invitations, expenses paid with a household common account, and
    expenses with payment_status pending.
- S3 — Accounts & payment methods:
  - `economic_accounts` gains nullable `household_id`: accounts are either personal (private, owner-only) or household
    common (visible to all household members, usable only in shared expenses of that household). Balances derive from
    transactions paid with the account.
  - A household member context can manage common accounts (admin only for common; own personal accounts always) and
    sees both own personal and the household common accounts in the Cuentas page; personal economy context shows only
    the user's personal accounts. Creating/editing uses a modal per design (name, ámbito Personal/Común, currency,
    initial balance, payment methods multi-select required ≥1, optional icon/color/last4/crypto kept).
  - Payment methods stay a catalogue of global (system, read-only) + personal methods; per design the page shows
    Nombre, Tipo (kind), Slug, Origen (Global/Personal), Cuentas count, Acciones; personal create/edit modal (name,
    kind; slug auto-generated unique) and delete (blocked while used by accounts); global rows read-only with label
    Sistema. Household common accounts link to visible methods (global + household members'? -> global + the account
    creator's personal methods).
- S4 — Transactions new data & validation:
  - New nullable columns on `economic_transactions`: `category_id` (FK categories, nullOnDelete), `payment_method_id`
    (FK payment_methods, must belong to the selected account's methods; null when no account), `paid_by_member_id`
    (payer membership, default creator's membership for shared expenses without common account; null for common
    account expenses), `payment_status` enum paid|pending default paid, `contact_relation` enum shared|invitation
    nullable, `reimbursable_amount_minor` nullable int, `reimbursement_status` enum pending|paid nullable,
    `settlement_cycle_id` nullable FK settlement_cycles (set when settled at cycle close).
  - Rules: contact_relation/reimbursable/reimbursement only for private expenses (scope personal, household or not)
    with a contact (shared_contact requires amount + pending status by default); shared expenses cannot carry the
    contact relation card; account from a household common account requires scope shared in the same household;
    private expenses cannot use household common accounts; payment_status editable only by creator or household admin;
    expenses belonging to a closed cycle are read-only (no edit/delete/attachment changes); household common account
    expenses must not have paid_by_member_id.
  - Categories (existing `categories` catalogue) selected in transaction form/edit/import review and exposed in lists
    and detail; economy overview adds `by_category` (name/color/percent/amount) for the monthly distribution (keep
    `by_place` for compatibility).
  - Split type gains `mixed` ("Mixto (fijo + resto)"): participants flagged fixed (amount) or variable; variable rows
    split the remainder equally (or by share_count when present); persisted shares come from CalculateTransactionShares;
    UI shows per-participant toggle and footer "Fijo: X · Resto variable: Y / Repartido: A de B"; backend enum,
    validation, calculation, resources, settings default_split_type and API all accept `mixed`.
- S5 — Settlement engine (Liquidar cuentas):
  - New tables: `settlement_cycles` (household_id, opened_at, closed_at nullable, closed_by nullable, close_reason
    manual|member_left, left_member_name nullable) — one open cycle per household; `settlement_payments`
    (settlement_cycle_id, household_id, currency, from_member_id nullable, from_name, from_contact_id nullable,
    from_external bool, to_member_id nullable, to_name, to_contact_id nullable, to_external bool, amount_minor,
    status pending|paid, marked_by nullable, marked_at nullable, description).
  - Close action (household admin): per currency, compute balances over liquidable shared expenses not yet settled
    (scope shared, type expense, payment_status paid, household_id, account not household-common and not settled),
    include household members and external participants, generate greedy debtor→creditor payments per currency,
    persist settlement_payments pending, set closed_at/closed_by/reason, stamp settlement_cycle_id on those
    transactions; open a new cycle (no row until next close or opened_at = closed_at). Pending expenses and excluded
    expenses are not stamped. Idempotent/transactional with row locks.
  - Mark settlement payment paid: allowed for household admins or the debtor member (viewer is the from member);
    sets status paid + marked_by/at. Mark private external reimbursement paid: allowed only for the expense creator
    (visible private expense with contact_relation shared and reimbursement_status pending).
  - Removing a member or leaving: if the open cycle has liquidable unsettled expenses, close it automatically with
    reason member_left + member display name snapshot before removing the membership; preserve participant history
    (household_member FK on participants becomes nullable/nullOnDelete with display snapshot) and keep payments with
    the departed member's snapshot; the settings payload exposes whether there are open accounts to settle
    (`has_open_settlement_expenses`) for the warning copy in the remove/leave modals.
- S6 — Web screens (designs):
  - Gastos (Web) household page: tabs Del hogar / Personales, balance card, Distribución por categoría, Liquidar
    cuentas button enabled linking to the settlement page, transaction rows with type chip (Compartido del hogar /
    Privado en el hogar / Privado), Cuenta común · fuera de liquidación, Pagado / Pendiente de pago, Liquidado · date,
    recurrence badge, Reparto / Contacto column, Ver/Editar per state; Personales tab with unified private expenses
    (Personal + Privado en el hogar) and shared participation, personal total card, contact chips (Compartido ·
    Pendiente/Pagado, Invitación) and Reembolsos con contactos block with Marcar pagado. Personal economy page
    (`/economy/me`) uses the same design for the personal side.
  - Añadir/Editar Gasto: Ámbito labels Compartido / Privado with locked Privado for destination Personal; grouped
    Cuenta selector (Sin cuenta / Mis cuentas / Cuentas del hogar hidden for Privado); dynamic notice for common vs
    personal account; Método de pago selector filtered by the selected account's methods; contact card (Contacto
    vinculado optional, Relación Compartido/Invitación + help, Importe a reembolsar with Mitad / Total quick chips +
    amount); Estado del gasto compartido Pagado / Pendiente de pago (note only creator/admin); split mode includes
    Mixto (fijo + resto); Categoría field.
  - Detalle de gasto: full redesign with header (back, title, amount, Editar/Eliminar), closed-cycle banner read-only
    state, chips (type, Cuenta común · fuera de liquidación, Pagado/Pendiente, Liquidado · date), fields grid (Tipo,
    Categoría, Destino, Ámbito, Fecha, Lugar, Cuenta, Método de pago, Quién lo pagó, Notas), contact block with
    reembolso amount/status + Marcar pagado, tickets gallery, recurrence card, participants reparto breakdown with
    modo mixto and per-participant state, items and taxes tables, delete confirmation dialog copy.
  - Liquidar cuentas page (new, from Gastos): header with Ciclo abierto · Desde date + button Cerrar liquidación e
    iniciar nuevo ciclo + notice copy; currency tabs; open cycle summary (total + liquidables count, pending notice,
    Payados con cuenta común list); Balance del hogar section per currency with members + external participants
    (Pagó / Su parte / net sign); Pagos para cerrar cuentas with Marcar pagado (admins y deudor) + hint copy;
    Liquidaciones anteriores history with ranges and auto-close reason; Reembolsos con contactos (privados) with
    Marcar pagado; close confirmation modal with counts/amount/excluded notice; closed-cycle state + empty state.
  - Cuentas (Web): table per design + Nueva cuenta modal (ámbito Personal/Común, moneda, saldo inicial, métodos
    multiselect required) + delete dialog; available in household context (common + personal) and personal context.
  - Métodos de pago (Web): table per design + personal create/edit modal + delete dialog; global rows read-only.
  - Importar ticket o factura (Web): Create/Review redesigned to match the design (breadcrumb, upload + destination
    selector + requested sections, adjust image modal, analysis progress, extracted preview with confidence, place,
    date, categoría sugerida, destination, items, tax breakdown, Descartar / Crear gasto con estos datos); keep full
    editing capabilities reachable; confirm creates the transaction with category and new fields.
  - Ajustes del hogar (admin + member): remove-member and leave modals include the auto-close warning line when
    `has_open_settlement_expenses`; economía split-type select includes Mixto.
- S7 — API v1 parity: transactions accept/return all new fields; personal & household accounts CRUD
  (`api.v1.economy.me.accounts.*`, `api.v1.households.{h}.economy.accounts.*`); payment methods list/CRUD
  (`api.v1.economy.me.payment-methods.*`); categories list for economy; settlement endpoints (current cycle +
  balances + payments GET, close POST, payment mark-paid POST) and private reimbursement mark-paid POST; imports
  confirm accepts category + reprocess/allow-ai parity; all with tests.
- S8 — i18n en-US/es-ES for all new copy (escaped `@`/`{}`), permission route names registered in seeder + labels,
  e2e page objects adjusted, gates green and browser verification with captures light/dark and key flows (mixed
  split, common account notice, settlement close/payments, private reimbursement, auto-close on member removal,
  import review create).

## Tasks

- T1 (S4,S5 model) backend core: migrations for accounts scope, transaction fields, categories, settlement cycles &
  payments, member FK nullable; enums (SplitType mixed, payment/contact/reimbursement statuses, close reason);
  models/relations/casts; domain actions (accounts scope, transaction create/update/delete with new rules,
  CalculateTransactionShares mixed, settlement compute/close/payments/external reimbursements, auto-close hooks);
  FormRequests/DTOs/Resources; permissions seeder route names; unit/feature tests — route: worker — commit: backend slice backend slice
- T2 (S3,S5,S6 web endpoints) backend web: controllers/routes for accounts (personal + household), payment methods
  page, liquidar page + close + mark paid, transactions props/create/edit/detail, gastos overview adjustments
  (tabs data, by_category, chips data), imports category/design props, leave/remove auto-close + settings flag,
  lang permissions; feature tests — route: worker — commit: backend slice
- T3 (S7) backend API v1 parity + API tests — route: worker — commit: backend slice
- T4 (S6 frontend A) Gastos page + PersonalIndex, Añadir/Editar Gasto (fields, mixed split, payment method, contact,
  estado, categoría), Detalle de gasto, Ajustes hogar dialogs/split select, i18n A + e2e page objects — route: worker — commit: frontend slice
- T5 (S6 frontend B) Liquidar cuentas page, Cuentas page + modal, Métodos de pago page + modal, Importar ticket
  create/review, sidebar/links, i18n B — route: worker — commit: frontend slice
- T6 (S1-S8) verify: full economy tests, gates, browser captures and flows — route: worker+inline — commit: docs

## Log

- L1 (user request, verbatim): "Ya estan los diseños implementa todo lo que este listo"
- L2 (context): decisions from the previous session recorded here as S2 (manual open cycles; payment status marked by
  creator or household admins; settlement payments in a new table; per-currency; external participants included;
  auto-close cycle on member exit with warning; private external reimbursement marked paid manually with Mitad/Total/
  custom amount; common account expenses excluded; private expenses/invitations excluded).
- L3 (designs): Stitch project 2764483313725490732 now has 114 screens; downloaded the 18 new/updated economy designs
  (list in Design sources) into `new-branding-web/` and `stitch-reference/designs/economia/`.
- L4 (result T1 domain): migrations 2026_12_24_000001..000006 (household_id on economic_accounts; settlement_cycles; settlement_payments; transaction settlement/contact/category/payment_method/payment_status/paid_by columns; participants household_member_id nullable + snapshot; is_variable); enums ContactRelation/ReimbursementStatus/SettlementCloseReason/SettlementPaymentStatus/TransactionPaymentStatus + SplitType::Mixed; settlement actions (GetOrCreateOpenCycle, ComputeSettlementBalances, CloseSettlementCycle, MarkSettlementPaymentPaid, MarkExternalReimbursementPaid, AutoCloseCycleForMemberExit); account scope/payment-method actions; mixed split in CalculateTransactionShares; resources/requests updated; seeder permission route names + lang labels. Tests 344 passed (1379 assertions); Pint/PHPStan clean; dev migrations applied.
- L5 (result T2 web backend): household/personal accounts web CRUD (`HouseholdEconomicAccountController`, routes households.economy.accounts.*), payment-method page props, settlement web routes (`households.economy.settle.index/close`, `settle.payments.paid`, `reimbursements.paid` + `economy.me.reimbursements.paid`) via `SettlementController`, transactions props (destinations/accounts/categories/mixed/split defaults/show flags), Gastos props (by_category, personal block, external reimbursements), imports categories/suggestion/destinations, settings `has_open_settlement_expenses`, leave/remove auto-close wiring, policy allows creator OR household admin for shared household transactions. Tests 271 passed (1807 assertions) across economy+leave+settings suites.
- L6 (result T3 API v1): API endpoints for categories, personal+household accounts CRUD, personal payment methods CRUD, settlement overview/close/payment paid/reimbursements paid (shared `GetSettlementOverview`), import review options/reprocess/allow-ai; new permissions registered (economy.categories.index, *.economy.imports.allow-ai). API tests 102 passed (583 assertions); Pint/PHPStan clean.
- L7 (result T4/T5 frontend + kit component): new kit component `resources/js/components/ui/multi-select` (MultiSelect.vue, chips, search, groups, empty, count/clear, i18n common.multiSelect) used in Cuentas modal; T4 rebuilt Gastos/PersonalIndex (tabs, chips, by_category, Reembolsos con contactos), TransactionForm/ParticipantSelector (destinations, Privado/Compartido lock, grouped accounts + common notice, payment method filtered by account, category, contact relation + reimbursable amount Mitad/Total, estado de pago, mixed split preview), Show detail, Ajustes hogar dialogs/auto-close warning/mixed default; T5 built Settle.vue, Accounts/Index (table + modal), PaymentMethods/Index, imports Create/Review redesign, sidebar nav, types, i18n en-US/es-ES. lint/format/types/build green.
- L8 (verify): full PHP suite 1841 passed / 22 skipped / 11175 assertions with 1 failure `ApiDocumentationAccessTest` (Scramble evaluating UpdateEconomicTransactionRequest with placeholder route param threw ModelNotFoundException); fixed by making UpdateEconomicTransactionRequest::resolveTransaction/resolveHousehold nullable-safe; `ApiDocumentationAccessTest` rerun 7 passed (40 assertions); economic web transaction tests rerun green; PHPStan clean after nullsafe adjustments; Pint PASS 1407 files. Browser verification (Chromium, testing_e2e, temporary spec): all screens/flows exercised and captured — `eco-{cuentas,cuentas-modal,cuentas-dark,metodos-pago,anadir,anadir-dark,gastos,gastos-dark,detalle,liquidar,liquidar-dark,liquidar-modal,liquidar-cerrado,ajustes-aviso,importar}-*.png` (accounts modal with MultiSelect, mixed split + external participant creation, common-account outside settlement chip, pending settlement expense, settlement close + history + payment marked paid, private reimbursement marked paid, auto-close warning in remove/leave modal, redesigned import upload page). Worker timed out while running the existing specs after captures (no failure artifact; temp spec deleted).
- L9 (notes/known gaps): old Accounts/Create|Edit|Show kept for crypto-account creation (Accounts index modal lacks crypto asset picker because index props do not expose crypto assets); household `allow-ai` web import route was already missing (review uses personal allow-ai endpoint); import Review adds category only (other new transaction fields optional via detail/edit); sidebar labels for new household economy entries truncate in the 220px sidebar and duplicate "Import receipt" label for personal/household (cosmetic); `GetOrCreateOpenCycle` GET read does not persist empty cycle; web SettlementController still builds payload inline (API uses shared GetSettlementOverview action).
