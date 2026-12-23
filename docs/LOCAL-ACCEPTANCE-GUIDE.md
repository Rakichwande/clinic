# Clinic System: Local Acceptance Guide

Use this guide to check the clinic system locally, follow the Phase 1–6
workflows, and then prepare the Phase 7 release. This is a staff acceptance
check, not permission to use unverified software for real patient care.

## Important safety rules

- Use a separate local test database with no real patient or financial records.
- Never run `migrate:fresh`, `RefreshDatabase`, or the automated test suite
  against a database containing clinic records.
- The current `phpunit.xml` points tests at a MySQL database named `clinic`.
  The feature tests use database refresh behavior. Do not run Pest until a
  separate disposable test database is configured for it.
- The Phase 1 demo seeder uses the shared password `1234`. Run it only in a
  local test database, never on a production database.
- The interactive demo seeder runs only in local/testing environments, requires
  a database name containing `demo` or `test`, and rejects remote MySQL hosts.
- The seeded prices, patients, test component, and training stock are
  placeholders for demonstration only. Never use them for clinical care or
  copy them into the live clinic database. Have authorized clinic staff supply
  and verify real configuration.
- Keep `.env`, database backups, and patient data access-controlled.

## A. Start a local test installation

1. Start Laragon and start Apache and MySQL. Use the same PHP CLI for Artisan
   commands; this project requires PHP 8.3 or later and the `pdo_mysql`
   extension.
2. In PowerShell, check the selected PHP version:

    ```powershell
    php -v
    ```

    The output should show PHP 8.3 or later. If `php` is not on `PATH`, use the
    installed Laragon CLI directly, for example:
    `C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe`.

3. Check that the MySQL PDO driver is enabled:

    ```powershell
    php -m | findstr /I "pdo_mysql"
    ```

    The output should include `pdo_mysql`. If not, enable it in the active
    `php.ini` and restart the PHP process.

4. Create an empty, disposable local MySQL database named `clinic_demo` for
   manual acceptance. Configure `.env` with `APP_ENV=local`,
   `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, and `DB_DATABASE=clinic_demo`.
   Set the database credentials and confirm the database name before
   continuing. Do not point it at a live or remote clinic database.

    Alternatively, the full interactive demo seeder allows a local SQLite
    database named exactly `clinic`. Use this only when that database is
    disposable and intended for synthetic demo records; those records are added
    to the existing database.

5. After changing `.env`, clear Laravel's cached configuration:

    ```powershell
    php artisan config:clear
    ```

    This makes Artisan use the local demo database settings you just configured.

6. On a new local installation only, generate the application key:

    ```powershell
    php artisan key:generate
    ```

    This writes `APP_KEY` to `.env`. Preserve the key for an existing database;
    do not generate a replacement for an installation you need to keep.

7. From the project folder, apply any pending migrations:

    ```powershell
    php artisan migrate --no-interaction
    ```

    This creates or updates tables in the database selected by `.env`. Stop if
    Artisan reports a connection, driver, or migration error.

8. Choose **one** demo seeder command:

    - To seed only the Phase 1 access demo (facilities, branches, roles, and
      demo users), run:

        ```powershell
        php artisan db:seed --class=PhaseOneDemoSeeder
        ```

    - For the full interactive demo, run:

        ```powershell
        php artisan db:seed --class=InteractiveDemoSeeder
        ```

        This command already runs `PhaseOneDemoSeeder`, then adds synthetic queue
        patients, demo-only services/prices, laboratory configuration, and a
        non-medicine training item for pharmacy alerts. So the full demo is **one
        command running two seeder classes**. Prices are placeholders (`1 SSP`);
        no clinical results or real medicines are seeded.

    Run the full demo once in the fresh demo database; rerunning it will not
    reset records that staff have already progressed through a workflow. The
    test logins are in [Phase 1 acceptance](./PHASE-1-USER-ACCEPTANCE.md). Never
    run either seeder on a production or remote database.

9. Build the local frontend assets:

    ```powershell
    npm run build
    ```

    Expect the build to finish successfully and create/update `public\build`.

10. For a local development run, start Laravel:

```powershell
php artisan serve
```

Open the address printed by Artisan, usually `http://127.0.0.1:8000`. Keep
this terminal open while testing; press Ctrl+C to stop the server. For the
persistent Apache/Laragon setup, use the separate
[Phase 7 local server guide](./PHASE-7-LOCAL-SERVER.md) instead.

## B. Run the manual acceptance checks in order

Use a test facility and test accounts only. Work through each detailed guide
and record pass/fail notes before moving to the next phase.

1. **Phase 1 — access and user management:** Follow
   [Phase 1 acceptance](./PHASE-1-USER-ACCEPTANCE.md). Check login, inactive
   users, roles, user creation/editing, password reset, and facility isolation.
   Do not reuse the demo credentials for real staff.
2. **Phase 2 — reception and queue:** Follow
   [Phase 2 acceptance](./PHASE-2-RECEPTION-QUEUE.md). The demo seeder provides
   placeholder payers, services, prices, and queue patients in the demo
   facility. Check patient search/registration, visit creation, charges,
   emergency priority, queue ordering, permissions, and facility boundaries.
3. **Phase 3 — triage and consultation:** Follow
   [Phase 3 acceptance](./PHASE-3-TRIAGE-CONSULTATION.md). Check vitals,
   consultation history and notes, diagnoses, test orders, and stocked or
   external prescriptions. Only use triage ranges approved by a clinician.
4. **Phase 4 — laboratory:** Follow
   [Phase 4 laboratory acceptance](./PHASE-4-LABORATORY.md). Configure
   authorized test components and ranges first. Check collection, draft
   results, approval, doctor review, permissions, and facility/branch limits.
5. **Phase 5 — billing:** Follow
   [Phase 5 billing acceptance](./PHASE-5-BILLING.md). Configure test prices
   and payers. Check invoices, payments, receipts, unpaid cash laboratory
   holds, emergency/sponsor exceptions, shift reconciliation, and access
   boundaries. Cross-currency payment also requires a valid exchange rate.
6. **Phase 6 — pharmacy:** Follow
   [Phase 6 pharmacy acceptance](./PHASE-6-PHARMACY.md). Check facility-scoped
   inventory, expiry alerts, reorder alerts, and permissions using authorized
   catalog and stock data.

    **Known Phase 6 limitation:** The Pharmacy page currently displays inventory
    and alerts only. Stock receiving, adjustment, and dispensing actions do not
    yet have staff-facing forms/routes, and no sample stock is seeded. The
    acceptance check cannot verify these operations through the user interface.

During the workflow, compare the screens with the intended patient flow in
[FLOW.md](./FLOW.md). Test the documented exceptions too: emergency care before
payment, visits with no laboratory order, unavailable medicines requiring an
external prescription, and visits closed when a patient leaves.

### Results record

| Phase / area                                           | Pass | Fail | Notes or issue to resolve |
| ------------------------------------------------------ | ---- | ---- | ------------------------- |
| Phase 1: login, roles, users, facility isolation       |      |      |                           |
| Phase 2: registration, visit, charges, queue           |      |      |                           |
| Phase 3: triage, consultation, orders, prescriptions   |      |      |                           |
| Phase 4: sample, results, approval                     |      |      |                           |
| Phase 5: invoice, payment, receipt, cash shift         |      |      |                           |
| Phase 6: inventory, expiry/reorder alerts, permissions |      |      |                           |
| Emergency and other flow exceptions                    |      |      |                           |
| Local app restart and return to login                  |      |      |                           |

Do not treat a checked implementation item in `PROGRESS.md` as proof that its
local acceptance check has passed. Resolve failures and record the outcome
before accepting the phase.

## C. Automated checks (optional, database safety required)

The Phase 1–3 guides list focused Pest tests, and Phase 2–3 also list frontend
checks. Before running any Pest command:

1. Create a separate, disposable MySQL database exclusively for tests.
2. Change the `DB_DATABASE` test setting in `phpunit.xml` to that test database.
   Verify the name carefully; the current file names `clinic`.
3. Run the focused commands from the relevant phase guide. A test failure or
   migration error must be investigated before accepting the phase.
4. Restore the test configuration only after confirming it cannot point to a
   database with real records.

Do not run `php artisan test` against the local acceptance database if that
database contains records you need to keep. The automated test suite may
rebuild tables. Frontend checks that do not access the database can be run with:

```powershell
npm run types:check
npm run build
```

## D. Continue with Phase 7 release tasks

Phase 7 is not complete after the local workflow check. Follow the remaining
release tasks in `../PROGRESS.md` in order:

1. **Local server setup and automatic start:** Follow
   [Phase 7 local server setup](./PHASE-7-LOCAL-SERVER.md). Confirm the server
   starts after Windows sign-in, the login page loads, and any intended clinic
   workstation can reach it over the private LAN.
2. **Daily backup to an external drive:** Complete and test a scheduled backup
   that includes the MySQL database and required application configuration.
   Confirm it reports success, preserves earlier backups, and does not leave
   the only copy attached to the server. Do not count this task complete until
   a backup has actually been produced and checked.
3. **Restore on a second machine:** Restore a backup to a separate machine or
   isolated test installation without overwriting the working server. Verify
   the restored database, application key/configuration, login, and a
   read-only sample workflow. Record the restore date and result.
4. **Sample data and short staff guides:** Prepare only clinic-approved
   configuration and clearly identified training records. Write concise
   role-specific instructions for reception, nursing, clinicians, laboratory,
   cashier, and pharmacy staff. Keep training data separate from real patient
   records.
5. **Pilot alongside paper:** Pilot with clinic staff while retaining the
   existing paper process. Compare patient/visit counts and payment/stock
   records, record issues and workarounds, and agree with clinic leadership
   before deciding whether to rely on the system.

If backup, restore, or pilot procedures have not been implemented or verified,
record them as pending in `PROGRESS.md`; do not infer success from this guide.
