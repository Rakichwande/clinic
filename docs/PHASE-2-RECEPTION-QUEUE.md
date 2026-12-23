# Phase 2 Reception and Queue Acceptance Test

Use this checklist to test Phase 2 from the clinic user's point of view.

## 1. Start the clinic

1. Open Laragon and start Apache and MySQL.
2. Open a terminal in the project folder.
3. Run:

    ```powershell
    C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan migrate
    C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan serve
    ```

4. Open `http://127.0.0.1:8000`.
5. Log in with a staff account that has reception and queue permissions.

Do not run `migrate:fresh` or `RefreshDatabase` against a clinic database that contains real patient or operational records.

## 2. Configure consultation charges

Before reception testing:

1. Confirm that at least one active consultation service exists.
2. Confirm that a current SSP price exists for the consultation service.
3. Confirm that payer-specific prices exist for sponsored patients when required.
4. Confirm active payer records exist for the clinic's normal payment arrangements.

The system will not charge a visit when no current service price is configured.

## 3. Search and register patients

Open **Reception**.

1. Search by name, patient number, national ID, or phone.
2. Confirm only patients from the selected facility are shown.
3. Confirm duplicate search results are visible before registration.
4. Register a patient with a full name and optional sex, national ID, date of birth, estimated age, phone, and address.

Pass when:

- The patient is saved under the selected facility and branch.
- The patient number is sequential and unique within the facility.
- National ID or name-and-phone matches produce a possible-duplicate warning.
- Invalid or missing required fields are rejected.
- Patient registration is recorded in the audit log.

## 4. Start a visit

Search for an existing patient, then:

1. Select a payer or leave it unspecified.
2. Optionally select a consultation service.
3. Mark the visit as emergency when required.
4. Submit **Start visit and send to queue**.

Pass when:

- An open visit is created for the patient and selected branch.
- The payer is saved when selected.
- The consultation charge is created using the payer-specific price or the default cash price.
- The emergency flag is saved on both the visit and queue entry.
- The visit, charge, and queue entry are recorded in a transaction.
- The patient appears in the waiting queue.

## 5. Test the queue

Open **Queue**.

Pass when:

- Only waiting visits from the selected branch are shown.
- Emergency visits appear first.
- Queue entries are ordered by queued time.
- Patient number, name, phone, payer, and charges are visible.
- A visit can receive a consultation fee from the queue.
- A visit cannot receive two consultation fees.
- Closed visits cannot be sent to or remain in the waiting queue.

## 6. Test facility isolation and permissions

Using different facility accounts and roles:

1. Search for a patient in another facility.
2. Open another facility's patient or visit route directly.
3. Open reception and queue pages without the required permissions.

Pass when:

- Another facility's patients and visits return `404`.
- Reception access requires `patients.view`.
- Patient registration requires `patients.create`.
- Queue access requires `queue.view`.
- Starting visits requires `queue.send`.
- Branch and payer records must belong to the current facility.

## 7. Run automated checks

Use the Laragon PHP binary:

```powershell
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Models/PatientTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Models/VisitTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Patients/PatientRegistrationTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Visits/AddChargeToVisitTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Queue/SendToQueueTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Reception/ReceptionPagesTest.php
```

Frontend verification:

```powershell
npm run types:check
npm run build
```

Do not mark Phase 2 complete until MySQL is running and the automated MySQL tests pass.
