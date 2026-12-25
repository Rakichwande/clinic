```markdown
# Test setup

The Pest suite uses **MySQL/MariaDB**, not SQLite. `phpunit.xml` forces:

```xml
<env name="DB_CONNECTION" value="mysql"/>
<env name="DB_DATABASE" value="clinic_test"/>
DB_HOST, DB_PORT, DB_USERNAME and DB_PASSWORD are not set there,
so they come from .env. Without a running MySQL server you get a wall of
Connection refused failures — one per test.

1. Install MariaDB
MariaDB is the easiest MySQL-compatible server on Ubuntu:

bash
sudo apt update
sudo apt install -y mariadb-server
Start it. On WSL2 with systemd (the default now):

bash
sudo systemctl start mariadb
sudo systemctl enable mariadb
If systemctl isn't available: sudo service mariadb start.

Check it's listening:

bash
sudo ss -ltnp | grep 3306
# expect: LISTEN ... 127.0.0.1:3306 ... mariadbd
2. Create the test database and user
Ubuntu's MariaDB root uses unix-socket auth, so it cannot be used over TCP.
Create a dedicated user:

bash
sudo mariadb
sql
CREATE DATABASE IF NOT EXISTS clinic_test
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'clinic'@'127.0.0.1' IDENTIFIED BY 'clinic_test_pw';
GRANT ALL PRIVILEGES ON clinic_test.* TO 'clinic'@'127.0.0.1';
FLUSH PRIVILEGES;
EXIT;
Verify the exact path Laravel will use:

bash
mysql -h 127.0.0.1 -P 3306 -u clinic -pclinic_test_pw clinic_test -e "SELECT 1;"
3. Point .env at the test user
phpunit.xml overrides DB_CONNECTION and DB_DATABASE, but not the
host/user/password. Add to .env:

dotenv
DB_HOST=127.0.0.1
DB_PORT=3306
DB_USERNAME=clinic
DB_PASSWORD=clinic_test_pw
Leave DB_CONNECTION=sqlite (the .env.example default). Tests override it
via phpunit.xml and use the credentials above.

Prefer isolation? Create .env.testing with the MySQL values instead and
leave .env alone. Laravel loads .env.testing when APP_ENV=testing.

4. Run the suite
bash
php artisan test --compact
First run migrates clinic_test fresh (RefreshDatabase).

If you get Connection refused, the server isn't running:

bash
sudo systemctl status mariadb
If you get Access denied, the host/user/password in .env don't match what
you created — re-run the mysql -h 127.0.0.1 ... check above.

If you get stale results after editing .env:

bash
php artisan config:clear
Known baseline failures
These fail on main at the time of writing and are not caused by your
test setup:

Test	Symptom	Cause
OneAtATimeTest > needs a reason to send someone out of turn	Session is missing expected key [errors]	The test's "earlier demo patients" premise is stale after ConsultationFeeGate (3aa0fd6) landed. DEMO-0003 (cash) is gate-blocked, so AssignTriageRoom::next() returns DEMO-0020's own visit and $skipped is false.
InteractiveDemoSeederTest > allows local MySQL seeding	Marked risky	Test makes no assertions (smoke test).
Read past these two until they're fixed — the rest of the suite is the real
signal.

Aside for whoever picks up the OneAtATimeTest fix: DEMO-0002 and DEMO-0004
are seeded with queued_at ~3 h in the future relative to DEMO-0020
(InteractiveDemoSeeder.php uses now()->subMinutes($minutes + 5);
SendToQueue.php:122 writes queued_at for live check-ins). Worth a
look at timezone handling alongside the test fix.

Optional: run only a slice
bash
php artisan test --compact tests/Feature/Queue
php artisan test --compact --filter="needs a reason"
Related
LOCAL-SETUP.md — app setup (PHP 8.3, SQLite, Vite).

BACKUP.md — database backup/restore.