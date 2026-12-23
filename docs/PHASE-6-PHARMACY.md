# Phase 6 Pharmacy Workflow and Acceptance

Use this guide to prepare and manually review facility pharmacy inventory,
expiry alerts, and reorder alerts.

## 1. Prepare the clinic

1. Start Laragon and ensure MySQL is running.
2. Make sure a current database backup is available before applying migrations.
   Apply pending migrations without using `migrate:fresh`:

    ```powershell
    php artisan migrate --no-interaction
    php artisan serve
    ```

    Phase 6 adds `stock_movements`, which depends on the existing products,
    batches, prescriptions, users, and facilities tables.

3. Configure the facility's medicine catalog, including each product's unit
   and reorder level. A reorder level of zero is treated as unconfigured and
   does not generate a reorder alert. There is currently no product-management
   screen.
4. Give pharmacy viewers the facility permission `pharmacy.view`. Only users
   with this permission see the Pharmacy navigation link; the server also
   denies direct access without it.

## 2. Review inventory and reorder alerts

1. Log in as a user with `pharmacy.view` and open **Pharmacy**.
2. Review **Active products** and compare the available quantity and reorder
   level with the facility's records.
3. Review **Reorder alerts** for active products with a configured reorder
   level whose available stock is at or below that level.

Available quantity is the total positive stock across unexpired batches.
Expired stock is excluded. The product list shows 50 products per page; the
reorder panel displays up to 10 products and shows the full alert count.

Pass when products and quantities are limited to the signed-in user's facility,
and reorder alerts use unexpired stock and the configured threshold.

## 3. Review batch expiry

1. Review **Expired stock** for batches with positive remaining stock and an
   expiry date before today.
2. Review **Expiring soon** for batches with positive stock expiring from today
   through the next 30 days.
3. Compare the batch number, product, expiry date, and quantity with the
   facility's stock records.

Each alert panel displays up to 10 batches and shows the full number of matching
batches.

Pass when expired batches are not included in available product quantities and
the expiry panels show only batches with stock remaining.

## 4. Stock movement behavior

The application actions record every inventory change in `stock_movements`
within the same transaction as the batch quantity update.

- **Receive stock:** A new product/batch number creates a batch. Receiving the
  same product and batch number adds to its quantity; the expiry date must
  match. When both the existing and received unit costs are known, the batch
  cost becomes their weighted average. If either cost is unknown while stock
  already exists, the resulting batch unit cost is left unknown.
- **Adjust stock:** The action accepts the newly counted on-hand total, not a
  signed difference. It rejects negative totals and unchanged counts, and
  requires a reason.
- **Dispense:** The action dispenses the full quantity for a stock-backed
  prescription or makes no change. It allocates from unexpired batches by
  earliest expiry first, records a movement for each batch used, and marks the
  prescription dispensed. It rejects insufficient unexpired stock.

## 5. Check access boundaries

1. Open **Pharmacy** with a user who has `pharmacy.view`.
2. Try to open `/pharmacy` with an account that lacks `pharmacy.view`.
3. Switch facilities and confirm no products, batches, or alerts from another
   facility are visible.

Pass when unauthorized page access is denied and all displayed inventory
remains within the active facility.

## 6. Scope notes

- The Pharmacy page currently provides inventory and alert visibility only.
  The receive, adjust, and dispense actions do not yet have staff-facing routes
  or forms, so those operations cannot be completed from this page.
- There is no product-management screen, and no sample stock is seeded. Use
  only the clinic's authorized process to configure real catalog data; do not
  invent medicine, batch, or quantity records for acceptance.
- Inventory is facility-wide; batches are not assigned to a branch.
