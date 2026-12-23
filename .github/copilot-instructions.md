# Clinic system
Outpatient system for a South Sudan clinic. Runs offline on a local server.
Stack: Laravel 13, Inertia 3 + React 19, TypeScript, Tailwind 4, MySQL.

## Flow
Reception > Cashier > Triage > Doctor > Cashier > Lab > Doctor > Cashier > Pharmacy.
Insured patients skip the cashier before Triage and Lab.
Emergencies go to the top of queues and are not held for payment.

## Code rules
- Module subfolders, e.g. app/Actions/Billing.
- Thin controllers, Form Requests, permission checks, business rules in Actions.
- UUID keys. Every facility record has facility_id and is scoped to it.
- Money and stock changes use DB transactions. Never delete bills; void them.
- Schema changes go in new migrations. Never run migrate:fresh or db:wipe.
- No CDN assets; everything must work offline.
- Reuse components in resources/js/components/ui.
- Never invent clinical ranges, drugs or prices. Ask.

## Working style
- Do not write or run tests. Give a short manual check instead.
- Do only the task asked. Answer briefly and show only changed code.
