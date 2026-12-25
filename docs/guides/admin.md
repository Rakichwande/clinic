# Administrator guide

The administrator manages users, roles, branch access, audit logs, backups and
reference data.

## Users and roles

1. Open **Users**.
2. Create a user with a unique username in the facility.
3. Assign a role belonging to the same facility.
4. Set active / inactive. Inactive users cannot log in.
5. Reset a forgotten password from the user edit page.
   - There is no email password reset; the admin does it here.
6. Passwords are stored hashed and usernames are stored in lowercase.

## Branch access

1. Open the user's **Branch access** page.
2. Select which branches the user may access.
3. Save.
4. Users only see records from branches they are allowed to access.

## Audit trail

- User creation, updates, password resets, logins and clinical actions are recorded.
- Audit records are scoped to the facility.

## Reference data

- Configure facilities, branches, rooms, payers, services and prices before go-live.
- Load ICD-11 codes when needed:

```bash
php artisan icd:import