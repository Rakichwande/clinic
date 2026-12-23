# Phase 7: Local Server Setup

This guide prepares the clinic application to run on the Windows Laragon server
without an internet connection. Do not expose the server directly to the
internet.

## 1. Prepare an offline release

On a computer with the project dependencies available, build the release before
moving it to the clinic server:

1. Install the PHP dependencies recorded in `composer.lock`:

    ```powershell
    composer install --no-dev --optimize-autoloader
    ```

2. Install the JavaScript dependencies recorded in `package-lock.json` and
   compile the local assets (no CDN is used):

    ```powershell
    npm ci
    npm run build
    ```

3. Copy the project to `C:\php\laragon\www\clinic`, including `vendor` and
   `public\build`. Do not copy a development `.env` file. Keep a separate,
   access-controlled backup of the production `.env`; it contains secrets.

If preparing the release on the clinic server, these package commands require
all dependencies to already be available locally. Do not rely on an internet
connection there.

## 2. Configure Laragon and the application

1. Start Laragon and enable Apache and MySQL. Confirm the bundled PHP version
   meets the project's PHP 8.3 requirement.
2. Create an empty MySQL database for the clinic using Laragon's database
   manager. Create a dedicated database user with access only to that database;
   do not use the MySQL root account for the application.
3. In `C:\php\laragon\www\clinic`, copy `.env.example` to `.env` if `.env`
   does not already exist. Edit `.env` and set at least:

    ```dotenv
    APP_NAME="Clinic"
    APP_ENV=production
    APP_DEBUG=false
    APP_URL=http://clinic.test

    DB_CONNECTION=mysql
    DB_HOST=127.0.0.1
    DB_PORT=3306
    DB_DATABASE=clinic
    DB_USERNAME=clinic_app
    DB_PASSWORD=replace-with-a-strong-password
    ```

    Replace the example URL, database name, username, and password with the
    values chosen for this installation. Keep the existing session, cache, and
    queue settings unless the deployment has been deliberately configured
    otherwise.

4. Configure Laragon's Apache document root/virtual host to serve
   `C:\php\laragon\www\clinic\public`, not the project root. With Laragon's
   automatic virtual hosts enabled, the local URL is normally
   `http://clinic.test`.
5. From the project folder, generate the application encryption key once:

    ```powershell
    php artisan key:generate
    ```

    This writes `APP_KEY` into `.env`. Keep that key private and preserve it
    during backups and restores; do not generate a new key for an existing
    installation.

6. Apply the database schema:

    ```powershell
    php artisan migrate --force
    ```

    This runs pending Laravel migrations against the configured MySQL database.
    Check for errors before allowing staff to use the system.

7. Cache the production configuration:

    ```powershell
    php artisan optimize
    ```

    After changing `.env`, refresh the cached configuration by running this
    command again.

## 3. Start automatically and verify

1. In Laragon Preferences, enable **Run Laragon when Windows starts** and
   **Start All Automatically** (wording may vary by Laragon version). Ensure
   Apache and MySQL are enabled services. This starts the server after the
   Windows account signs in; do not enable automatic Windows sign-in for this
   purpose.
2. Restart Windows, sign in to the server account, and confirm Laragon reports
   Apache and MySQL as running.
3. Open `http://clinic.test` on the server and verify the login page loads.
   Check the recent Laravel log at `storage\logs\laravel.log` if the page
   reports an error.
4. To let other clinic computers connect, give the server a reserved, stable
   LAN address and configure the clinic's internal DNS and Apache virtual host
   to use that address/name. Allow inbound HTTP only on the Windows **Private**
   network profile, and only from the clinic LAN. Verify the login page from a
   second computer. Do not forward the web or database ports from the router
   to the public internet.

Do not enter real patient data until the MySQL database is backed up and a
restore has been tested. This guide covers server setup only; the remaining
backup, restore, sample-data, staff-training, and pilot tasks are separate
Phase 7 items.
