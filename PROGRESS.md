# Progress

## Phase 0: discovery and setup

- [ ] Interview a South Sudanese clinician or clinic manager
- [ ] Collect forms, price list, drug list, common lab tests
- [ ] Confirm the patient flow and screen sketches
- [ ] Install Laravel, MySQL and Git; first commit

## Phase 1: access

- [ SKIPPED :USE clinic] Set up a MySQL test database for Pest
- [x] Migrations: facilities, branches, roles; change users and sessions to UUIDs
- [x] Models and the BelongsToFacility trait (not on User)
- [x] Login with facility code, branch, username, password; disable registration and email reset
- [x] Roles, permissions and audit trail
- [x] User management controller, requests, policy and page

## Phase 2: reception and queue

- [x] Migrations: patients, visits, queue_entries, payers, services, prices, charges
- [x] Patient and Visit models
- [x] RegisterPatient action with a locked per-facility patient number
- [x] AddChargeToVisit action
- [x] SendToQueue action with emergency flag
- [x] Patient search, registration and queue pages

## Phase 3: triage and consultation

- [x] Migrations: vitals, consultations, diagnoses, orders, products, batches, prescriptions
- [x] RecordVitals action and triage page
- [x] Consultation notes, diagnoses and visit history
- [x] OrderTest action (order and charge in one transaction)
- [x] Prescribe action and prescription form

## Phase 4: laboratory

- [x] Migrations: test_components, lab_results
- [x] Lab request list and sample collection
- [x] EnterResult action and result form
- [x] ApproveResults action and return to the doctor

## Phase 5: billing

- [x] Migrations: invoices, invoice_items, payments, exchange_rates
- [x] CreateInvoice and TakePayment actions
- [x] VoidItem action and InvoicePolicy
- [x] Billing page and printable receipt
- [x] Hold cash patients' lab tests until paid (emergencies excepted)
- [x] Shift cash count

## Phase 6: pharmacy

- [x] Migration: stock_movements
- [x] ReceiveStock and AdjustStock actions
- [x] Dispense action
- [x] Pharmacy page with expiry and reorder alerts

## Phase 7: release

- [ ] Local server setup guide with automatic start
- [ ] Daily backup to an external drive
- [ ] Test a restore on a second machine
- [ ] Sample data and short staff guides
- [ ] Pilot beside paper and list problems

## Decisions and notes

- Phase 2 reception and queue acceptance checklist: docs/PHASE-2-RECEPTION-QUEUE.md
- Phase 4 laboratory workflow and acceptance instructions: docs/PHASE-4-LABORATORY.md
- Phase 5 billing workflow and acceptance instructions: docs/PHASE-5-BILLING.md
- Phase 6 pharmacy workflow and acceptance instructions: docs/PHASE-6-PHARMACY.md
- Phase 3 schema migration was applied and its Pest test passed. Inventory is intentionally left empty; no sample stock is seeded.
- Phase 2 schema migration is applied; Patient/Visit models, registration and queue actions, charge handling, and reception/queue pages are implemented. Keep the remaining Phase 2 boxes unchecked until local acceptance is confirmed.
- Final MySQL inspection could not connect because the local MySQL service was unavailable. Pest was not run against `clinic` because the feature suite uses `RefreshDatabase`.
- No service or price records were seeded; configure the clinic's actual consultation services and prices before accepting charges.
- Version 1 authentication uses facility code, branch, username, and password. Inactive users are refused; login rate limiting and session protection stay enabled.
- Registration and email password resets are disabled. An authorized admin will reset forgotten passwords in user management. Email verification no longer gates access.
- Two-factor authentication and passkeys are removed for version 1, including their routes, screens, and tests.
- Role permissions use exact dotted ability names (for example, `patients.view`). Audit logging is explicit and facility-scoped; successful logins are recorded without automatic clinical-data snapshots.
