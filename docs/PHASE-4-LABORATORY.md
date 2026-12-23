# Phase 4 Laboratory Workflow and Acceptance

Use this guide to configure and manually verify the laboratory workflow.

## 1. Prepare the clinic

1. Start Laragon and ensure MySQL is running.
2. From the project folder, apply any pending migrations and start Laravel:

    ```powershell
    php artisan migrate --no-interaction
    php artisan serve
    ```

3. Ensure each laboratory service is active and has a current price for the
   patient's payer. Test orders create their visit charge when ordered.
4. Configure active `test_components` for each laboratory service, including
   the component name and any clinic-approved unit and reference range.

    The current application does not include a screen for managing test
    components. Do not invent reference ranges; have the clinic's authorized
    staff confirm the component configuration before using it for patient care.

5. Ensure staff have the appropriate facility role permissions:

    - Laboratory staff: `laboratory.view`, `laboratory.collect`,
      `laboratory.results.enter`, and `laboratory.results.approve` as needed.
    - Doctors: `consultations.view`.

    Only users with `laboratory.view` see the Laboratory navigation link.

## 2. Create and find a laboratory request

1. Log in as a doctor with consultation access.
2. Open **Consultations**, select a triaged patient, and record the
   consultation.
3. Order an active laboratory service with a current price configured for the
   patient's payer.
4. Log in as authorized laboratory staff and open **Laboratory**.

Pass when the request shows the correct patient, test, ordering staff member,
and order time. Requests are limited to the selected facility and branch.

## 3. Collect the sample

1. On the request, select **Record sample collected**.
2. Refresh the laboratory list.

Pass when the status changes to **Sample collected** and the collecting
staff member and collection time are shown. A second collection attempt must
not overwrite the original collection.

## 4. Enter results

1. Open the collected request and enter a value for each configured active
   component. Add notes when appropriate.
2. Save each component. Draft results can be updated before approval.
3. Confirm the page shows who entered each result and when.

Pass when results are associated with the correct test component and cannot be
entered before sample collection. The **Approve results and send to doctor**
button remains unavailable until every active component has a result.

## 5. Approve and review with the doctor

1. As a user with `laboratory.results.approve`, approve the completed request.
2. Confirm the request leaves the pending laboratory list.
3. Return to the same visit under **Consultations**.

Pass when:

- The order is completed and each result records the approving staff member
  and approval time.
- Approved results cannot be edited or approved again.
- The consultation page displays the approved result, component, unit,
  reference range, notes, approver, and approval time.
- Before approval, results are not shown on the doctor consultation page.

## 6. Check access boundaries

1. Try to open the Laboratory page as a user without `laboratory.view`.
2. Try sample collection, result entry, and approval with accounts missing
   their respective permissions.
3. Switch branch or facility and check the laboratory list and doctor visit.

Pass when unauthorized actions are denied and records from another facility
or branch are not shown or modified.

## 7. Scope note

Billing's cash-payment hold for laboratory work is a Phase 5 task and is not
verified by this Phase 4 guide. Do not rely on Phase 4 to enforce payment
before sample collection or result entry.
