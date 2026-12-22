---
description: Phase 1: access, next unchecked task
---
# Phase 1: access

Read [PROGRESS.md](../../PROGRESS.md) and [FLOW.md](../../docs/FLOW.md). Work ONLY on the first unchecked task of this phase.
1. Say in a few lines which files you will create or change.
2. Make the change, with a Pest test where it has behaviour.
3. Tell me the commands to run and what I should see.
4. Stop. Tick the task in PROGRESS.md only after I confirm it works.

## Rules for this phase
- users: facility_id, role_id, username unique per facility, is_active, optional email.
- Facility and role migrations must run before users.
- roles: facility_id, name, permissions JSON.
- Login is usually customised in app/Providers/FortifyServiceProvider.php (check what the starter kit created).
- Tests must prove one facility cannot see another's records.
