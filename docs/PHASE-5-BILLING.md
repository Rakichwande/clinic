# Phase 5 Billing Workflow and Acceptance

Use this guide to prepare and manually verify billing for the selected clinic
facility and branch.

## 1. Prepare the clinic

1. Start Laragon and ensure MySQL is running.
2. Confirm the PHP CLI used by the project has the MySQL PDO extension enabled.
   If Artisan reports `could not find driver`, enable `extension=pdo_mysql` in
   the active `php.ini` and restart the PHP process.
3. From the project folder, apply pending migrations and start Laravel:

    ```powershell
    php artisan migrate --no-interaction
    php artisan serve
    ```

    Phase 5 adds billing tables and cash-shift tracking. Do not accept billing
    transactions until the migrations have succeeded.

4. Configure active services and current prices for the clinic's payers and
   currencies. Charges are created by the visit, test-order, and other clinic
   workflows; billing snapshots pending charges onto an invoice.
5. Configure facility roles with the required permissions:

    - Billing staff: `billing.view`, `billing.create_invoice`, and
      `billing.take_payment`.
    - Cashiers opening or closing a cash drawer: `billing.shift.open` and
      `billing.shift.close`.
    - Users voiding an invoice item in application workflows:
      `billing.void_item`.
    - Laboratory staff also need their applicable `laboratory.*` permissions.

    Only users with `billing.view` see the Billing navigation link.

6. Cash payment recording requires an open shift for the invoice's branch.
   Open the shift from Billing and enter the physical opening balances in SSP
   and USD.
7. Paying an invoice in a different currency requires a valid, effective
   `exchange_rates` record for the payment currency to invoice currency.
   There is currently no exchange-rate management screen; configure rates
   through the clinic's authorized database/configuration process. Same-
   currency payments do not require a configured rate.

## 2. Create an invoice

1. Log in as a user with `billing.view` and `billing.create_invoice`.
2. Open **Billing** and locate a visit with pending charges.
3. Review the services and amounts, then create an invoice for each currency
   shown. Charges in SSP and USD are invoiced separately.
4. Confirm the new invoice appears with its patient, payer, item details, and
   balance.

Pass when only charges for the selected facility and branch are listed, and an
already invoiced charge is not offered a second time.

## 3. Record payment and print receipt

1. On an open invoice, select the tender method and currency, then enter the
   amount.
2. For mobile money, enter the transaction reference. For cash, ensure the
   branch has an open cash shift.
3. Record the payment and open its **Receipt** link.
4. Use **Print receipt** to print or save a paper/PDF copy.

Pass when the payment is attached to the invoice, the balance/status updates,
and the receipt shows the payment amount, method, patient, invoice, cashier,
and remaining balance. Cross-currency payments should show the applied rate
and credited invoice amount.

The application rejects overpayments and records an idempotency key to prevent
the same payment request being applied twice. Mobile-money payments do not add
to the physical cash count.

## 4. Check cash-patient laboratory holds

1. Create a non-emergency cash visit and order a priced laboratory service.
2. As laboratory staff, try to record sample collection before the test
   invoice is fully paid.
3. Pay the invoice, return to **Laboratory**, and record sample collection.
4. Repeat with a sponsor payer and with an emergency visit.

Pass when sample collection is blocked for the unpaid cash test, becomes
available after its invoice is paid, and remains available for sponsor and
emergency visits. The hold is enforced by the server action, not just by the
page display.

## 5. Close and reconcile the cash shift

1. At the end of the shift, open **Billing** for the same branch.
2. Enter physical counted totals in SSP and USD, add notes when needed, and
   select **Close shift**.
3. Review the closed shift in **Recent closed shifts**.

Expected cash equals opening balance plus cash payments recorded against that
shift, separated by the currency received. The displayed variance is counted
cash minus expected cash; a negative variance means a shortage. Closing a shift
prevents subsequent cash payments from being attached to it. Open a new shift
before recording further cash payments.

## 6. Check access boundaries

1. Try to open Billing with an account that lacks `billing.view`.
2. Try invoice creation, payment recording, and shift open/close with accounts
   missing their respective permission.
3. Switch branch or facility and verify billing records and receipts remain
   within the active facility and branch.

Pass when unauthorized actions are denied and records from another facility or
branch are not exposed or modified.

## 7. Scope notes

- `VoidItem` and `InvoicePolicy` implement the item-voiding business rule and
  authorization. There is currently no void-item route or control on the
  Billing page, so this guide does not claim that workflow is available in the
  user interface.
- Exchange-rate administration is not yet available in the application.
- Apply migrations before use; migration files existing in the project does
  not mean they have been applied to the clinic database.
