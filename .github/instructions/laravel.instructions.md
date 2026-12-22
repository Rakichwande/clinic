---
applyTo: "app/**/*.php,routes/**/*.php,database/**/*.php,tests/**/*.php"
---
- Validate in a Form Request and authorize there or in the controller.
- Put writes in an Action with a handle() method; wrap related writes in DB::transaction.
- Money is compared in minor units (see app/Actions/Billing/BillingAmount.php), never floats.
- Send pages only the fields they use; eager load to avoid N+1 queries.
- Add a Pest feature test for new behaviour, including another facility being refused.
- New schema changes go in a new migration.
