# Local setup

Get the clinic app running on a fresh WSL2 Ubuntu 22.04 (or plain Ubuntu 22.04).

Tested on Ubuntu 22.04. macOS is not covered yet — PRs welcome.

## 1. Prerequisites

```bash
sudo apt update
sudo apt install -y git curl unzip nodejs npm

Check Node: node -v should be 20+.

2. PHP 8.3
Ubuntu 22.04 ships PHP 8.1 by default. The project requires PHP ^8.3
(composer.json), so you need a newer package source.

bash
sudo apt install -y software-properties-common apt-transport-https ca-certificates lsb-release
curl -sSL https://packages.sury.org/php/README.txt | sudo bash -x
sudo apt update
sudo apt install -y \
  php8.3 php8.3-cli php8.3-mbstring php8.3-xml \
  php8.3-zip php8.3-curl php8.3-mysql php8.3-sqlite3
Make 8.3 the default php:

bash
sudo update-alternatives --config php
# choose /usr/bin/php8.3 (usually option 3)
php -v   # expect PHP 8.3.x
Both php8.3-mysql and php8.3-sqlite3 are needed. The app runs on
SQLite locally, but the test suite uses MySQL/MariaDB (see
TEST-SETUP.md). Without php8.3-sqlite3 you get
could not find driver on the first request.

3. Composer
bash
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
composer -v
4. Clone and install
bash
git clone https://github.com/RickMuchira/clinic.git
cd clinic
composer install
npm install
5. Environment
bash
cp .env.example .env
php artisan key:generate
The .env.example default points at SQLite:

dotenv
DB_CONNECTION=sqlite
That is the easiest path for local dev. On a real MySQL server, set
DB_CONNECTION=mysql plus DB_HOST, DB_PORT, DB_DATABASE,
DB_USERNAME, DB_PASSWORD.

6. Database
Laravel creates the SQLite file on first migrate:

bash
touch database/database.sqlite
php artisan migrate
Load demo data (patients, users, rooms, cash and sponsor payers):

bash
php artisan db:seed --class=InteractiveDemoSeeder
InteractiveDemoSeeder refuses to run in production or on a database
whose name doesn't contain demo or test. Use it only on a dev database.

7. Frontend build
The React/Inertia UI is compiled by Vite. Without this step you get
ViteManifestNotFoundException:

bash
npm run build
Use npm run dev instead when editing resources/js/** — it starts Vite with
hot reload on port 5173.

8. Run
bash
php artisan serve
Open http://127.0.0.1:8000.

If port 8000 is taken, Artisan picks 8001. To free it:

bash
sudo lsof -i :8000
kill <pid>
9. Log in
The login form asks for facility code, branch, username and password.
The demo users are defined in database/seeders/InteractiveDemoSeeder.php:

bash
grep -n "demo\." database/seeders/InteractiveDemoSeeder.php | head -40
Role-specific accounts include demo.reception, demo.cashier, demo.admin,
demo.nurse and demo.doctor. See that file for the demo password.

Known issues on main
These are pre-existing — don't chase them, they're not caused by your
setup. See TEST-SETUP.md for detail.

OneAtATimeTest > needs a reason to send someone out of turn fails.

InteractiveDemoSeederTest > allows local MySQL seeding is marked risky
(no assertions).

Where to go next
TEST-SETUP.md — get the Pest suite green (needs MariaDB).

BACKUP.md — back up and restore the database.