# Phase 1 User Acceptance Test

Use this checklist to test Phase 1 from the users' point of view.

## 1. Start the clinic

1. Open Laragon and start Apache and MySQL.
2. Open a terminal in the project folder.
3. Run:

    ```powershell
    C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan migrate
    C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan serve
    ```

4. Open the address printed by Artisan, normally `http://127.0.0.1:8000`.
5. Confirm the application opens without an error.

Do not run `migrate:fresh` or `RefreshDatabase` against a clinic database that contains real patient or operational records.

## 2. Seed Phase 1 test data

Run the dedicated seeder against your configured MySQL database:

```powershell
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan db:seed --class=PhaseOneDemoSeeder
```

It is safe to run again: it updates these named demo records and does not delete database rows. It creates two demo facilities, a `MAIN` branch in each, and test roles and users. Run this only in a local test/development database, not in a live clinic database containing real operational data.

All seeded users use the requested test password `1234`.

| Facility code | Branch code | Username        | Role / use                              | Password |
| ------------- | ----------- | --------------- | --------------------------------------- | -------- |
| `DEMO-SS-01`  | `MAIN`      | `demo.admin`    | All user-management permissions         | `1234`   |
| `DEMO-SS-01`  | `MAIN`      | `demo.viewer`   | View users                              | `1234`   |
| `DEMO-SS-01`  | `MAIN`      | `demo.creator`  | View and create users                   | `1234`   |
| `DEMO-SS-01`  | `MAIN`      | `demo.editor`   | View and update users                   | `1234`   |
| `DEMO-SS-01`  | `MAIN`      | `demo.password` | View, update, and reset passwords       | `1234`   |
| `DEMO-SS-01`  | `MAIN`      | `demo.noview`   | No user-management permissions          | `1234`   |
| `DEMO-SS-01`  | `MAIN`      | `demo.inactive` | Inactive account; login rejection check | `1234`   |
| `DEMO-SS-02`  | `OTHER`     | `other.admin`   | Other facility; isolation check         | `1234`   |

These are weak, shared acceptance-test credentials. Do not use them for real staff accounts or leave them in a production database.

## 3. Test login

1. Open `/login`.
2. Enter the facility code, branch code, username, and password.
3. Confirm login redirects to `/dashboard`.
4. Confirm the session belongs to the selected facility and branch.
5. Log out and try an incorrect password.
6. Log out and try an inactive user.
7. Log out, then use `DEMO-SS-01` with branch code `OTHER` to try a branch belonging to another facility.

Pass when:

- Correct credentials work.
- An incorrect password is rejected.
- An inactive user is rejected.
- A branch from another facility is rejected.
- Registration and password reset email pages are not available.

## 4. Test role permissions

Log in with the seeded users for each permission set:

| Role            | Permission                                           |
| --------------- | ---------------------------------------------------- |
| `demo.viewer`   | `users.view`                                         |
| `demo.creator`  | `users.view`, `users.create`                         |
| `demo.editor`   | `users.view`, `users.update`                         |
| `demo.password` | `users.view`, `users.update`, `users.reset_password` |

Pass when:

- A role without `users.view` receives `403` at `/users`.
- A role with `users.view` can open `/users`.
- Users from another facility cannot be viewed or selected.

Use `demo.noview` to check the denied case.

## 5. Test user creation

As the admin user:

1. Open `/users`.
2. Enter a unique name and username.
3. Enter an email or leave it blank.
4. Select a role belonging to the current facility.
5. Enter the password twice.
6. Leave the user active or select inactive.
7. Submit the form.

Pass when:

- The user appears in the facility user list.
- The username is stored in lowercase.
- The password is accepted and hashed.
- An audit event named `users.created` is recorded.
- A duplicate username in the same facility is rejected.
- A role from another facility is rejected.
- Missing name, username, password, password confirmation, role, or active status is rejected.

## 6. Test user editing

As the admin user:

1. Open `/users`.
2. Select Edit for a user in the current facility.
3. Change the name, username, email, role, or active status.
4. Save the form.

Pass when:

- The updated values appear in the user list.
- The user is no longer visible as active when set inactive.
- An audit event named `users.updated` is recorded.
- A duplicate username is rejected.
- A role from another facility is rejected.

## 7. Test password reset

As the admin user:

1. Open Edit for a facility user.
2. Enter a new password twice.
3. Submit Reset password.
4. Log out.
5. Log in as the updated user with the new password.

Pass when:

- The new password works.
- The old password no longer works.
- An audit event named `users.password_reset` is recorded.
- A mismatched password confirmation is rejected.

## 8. Test facility isolation

As the first facility admin:

1. Log in using `DEMO-SS-01`, `MAIN`, and `demo.admin`.
2. Log out, then log in using `DEMO-SS-02`, `OTHER`, and `other.admin` to confirm that account belongs to the second facility.
3. Log back into the first facility.
4. Copy the `other.admin` user ID from the database, then try `/users/{other-admin-id}/edit`.
5. Try updating and resetting that other-facility user.

Pass when:

- Each request returns `404`.
- No other-facility user is visible in `/users`.
- No record or password is changed.

## 9. Run the automated MySQL check

From the project terminal, run the Laragon PHP binary:

```powershell
C:\php\laragon\bin\php\php-8.3.36-Win32-vs16-x64\php.exe artisan test --compact tests/Feature/Users/UserManagementTest.php
```

Pass when all six user management tests pass.

## 10. Record the result

| Test area                               | Pass | Fail | Notes |
| --------------------------------------- | ---- | ---- | ----- |
| Application starts                      |      |      |       |
| Login                                   |      |      |       |
| Logout                                  |      |      |       |
| Role permissions                        |      |      |       |
| User creation                           |      |      |       |
| Duplicate and cross-facility validation |      |      |       |
| User editing                            |      |      |       |
| Password reset                          |      |      |       |
| Facility isolation                      |      |      |       |
| Automated MySQL test                    |      |      |       |

Do not mark Phase 1 complete until every failure is resolved or explicitly accepted by the clinic administrator.
