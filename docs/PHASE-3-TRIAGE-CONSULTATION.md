# Phase 3 Triage and Consultation Acceptance Test

Use this checklist to test Phase 3 from the clinic user's point of view.

## 1. Start the clinic

1. Open Laragon and start Apache and MySQL.
2. Open a terminal in the project folder.
3. Run:

    ```powershell
    C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan migrate
    C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan serve
    ```

4. Open `http://127.0.0.1:8000`.
5. Log in with a staff account that has triage and consultation permissions.

Do not run `migrate:fresh` or `RefreshDatabase` against a clinic database that contains real patient or operational records.

## 2. Record triage vitals

Open **Triage**.

1. Confirm only waiting patients for the selected branch and facility are listed.
2. Open a waiting patient.
3. Record at least one measurement, such as temperature, pulse, respiratory rate, blood pressure, oxygen saturation, weight, height, or pain score.
4. Add optional triage notes.
5. Submit the vitals.

Pass when:

- The vitals are saved against the visit and patient.
- The staff member and audit event are recorded.
- The patient leaves the waiting queue and becomes triaged.
- Submitting no measurements is rejected.
- Oxygen saturation above 100 percent is rejected.
- Abnormal flags only use ranges approved for the patient's age band.

The clinician-approved ranges belong in `config/triage.php`. An approved range must include the approver and approval date.

## 3. Review a patient in consultation

Open **Consultations**.

1. Confirm only triaged patients for the selected branch and facility are listed.
2. Open a patient.
3. Confirm current vitals are shown.
4. Confirm previous visit notes, diagnoses, and prescriptions are visible.

Pass when:

- Another facility's or branch's records are not shown.
- Current vitals and previous clinical history are readable.
- The visit remains open and usable while consultation is in progress.

## 4. Record consultation notes and diagnoses

Complete the consultation form with:

- Chief complaint
- History
- Examination
- Assessment
- Plan
- One or more diagnoses
- Optional provisional or confirmed diagnosis types and ICD codes

Pass when:

- The chief complaint is required.
- Notes and diagnoses are saved in one transaction.
- The queue entry changes to `consulted`.
- The consultation and diagnosis counts are recorded in the audit trail.

## 5. Order laboratory tests

After consultation is recorded:

1. Select an active laboratory service.
2. Enter optional clinical notes.
3. Submit the test order.

Pass when:

- A test order and pending visit charge are created together.
- The charge uses the payer-specific or default current price.
- The order and charge are recorded in the audit trail.
- Tests cannot be ordered before consultation.
- Tests cannot be ordered on a closed visit.
- A test or current price missing from the configuration is reported without creating an order or charge.
- Users without `orders.create` receive `403`.

## 6. Prescribe medicine

After consultation is recorded:

1. Select a stocked medicine.
2. Enter dose, route, frequency, duration, and quantity.
3. Submit the prescription.

For medicine unavailable at the clinic:

1. Select **External medicine**.
2. Enter the medicine name and prescription instructions.
3. Submit the prescription.
4. Open the printable prescription page.

Pass when:

- A stocked medicine is active and belongs to the selected facility.
- Combined batch stock is enough, positive, and not expired.
- Prescribing does not reduce batch quantity or create a charge.
- An expired, inactive, insufficient, or other-facility medicine is rejected.
- An external prescription is not billed and can be printed.
- The prescription is only available for an open visit after consultation.
- Users without `prescriptions.create` receive `403`.
- External prescription printing is restricted to the same facility, branch, visit, and authorized users.

## 7. Test facility isolation and permissions

Using different facility accounts and roles:

1. Open triage and consultation pages without the required permissions.
2. Open a visit from another facility or branch directly.
3. Try recording vitals or consultation notes without the required permission.
4. Try ordering tests or prescribing medicine without the required permission.

Pass when:

- Other-facility records return `404` or are hidden.
- Triage requires `triage.view` and `triage.record`.
- Consultations require `consultations.view` and `consultations.record`.
- Test orders require `orders.create`.
- Prescriptions require `prescriptions.create`.
- No cross-facility record is created or modified.

## 8. Run automated MySQL checks

Use the Laragon PHP binary:

```powershell
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Triage/RecordVitalsTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Consultations/ConsultationWorkflowTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Orders/OrderTest.php
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Prescriptions/PrescribeTest.php
```

Frontend verification:

```powershell
npm run types:check
npm run build
```

## 9. Record the result

| Test area                          | Pass | Fail | Notes |
| ---------------------------------- | ---- | ---- | ----- |
| Triage list and vitals             |      |      |       |
| Clinician-approved abnormal ranges |      |      |       |
| Consultation history               |      |      |       |
| Consultation notes and diagnoses   |      |      |       |
| Laboratory test orders             |      |      |       |
| Stocked prescriptions              |      |      |       |
| External printable prescriptions   |      |      |       |
| Facility isolation                 |      |      |       |
| Permissions                        |      |      |       |
| Automated MySQL tests              |      |      |       |
| Frontend checks                    |      |      |       |

Do not mark Phase 3 complete until MySQL is running and all relevant automated checks pass.
