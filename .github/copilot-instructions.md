Clinic system for South Sudan. Runs offline on a local server.
Laravel 13, Inertia 3 + React 19 + TypeScript, Tailwind 4, MySQL, Pest 4.

## Where things are
- Routes: routes/web.php
- Business rules: app/Actions/<Module> (Billing, Pharmacy, Laboratory, ...)
- Controllers: app/Http/Controllers; validation: app/Http/Requests
- Pages: resources/js/pages/<module>; shared components: resources/js/components
- Patient flow: docs/FLOW.md; progress: PROGRESS.md; design: docs/DESIGN.md

## Rules
- Thin controllers. Form Requests, Policies, business rules in Actions.
- UUID keys. Every facility record has facility_id; filter by it, above all after withoutGlobalScopes().
- The current branch is session('branch_id').
- Check permissions on the server with dotted abilities, e.g. queue.view.
- Money and stock changes use DB transactions and row locks. Never delete bills.
- Audit sensitive changes with RecordAuditEvent.
- No CDN assets or external requests.
- Never edit generated files: resources/js/actions, routes, wayfinder.

## Commands
- Run app: composer run dev
- Format and lint: composer lint ; npm run check:fix
- Types: composer types:check ; npm run types:check

## How to work
- Read only the files the task needs. Do not scan the whole project.
- Do one task. Do not add unrequested features or packages.
- Do not write, edit or run tests unless asked. Focus on the implementation.
- Answer briefly. Show only changed code.
