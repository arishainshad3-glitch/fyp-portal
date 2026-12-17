# Deployment guide

This guide installs the portal on a Windows machine with XAMPP and serves it from a virtual host whose `DocumentRoot` is the `public/` folder. The portal links to pages from the site root (for example `/student/dashboard.php`), so it must be served from the root of a host, not from a subfolder such as `http://localhost/fyp-portal/`.

## 1. What you need

- XAMPP with PHP 8.2 or newer, Apache and MySQL
- Composer and Git

In `C:\xampp\php\php.ini` (use your own XAMPP folder), make sure these lines have no semicolon in front: `extension=mbstring`, `extension=fileinfo`, `extension=intl`, `extension=zip` and `extension=gd`. Set `upload_max_filesize = 10M` and `post_max_size = 12M`. Restart Apache after any change.

## 2. Get the code

```
cd C:\xampp\htdocs
git clone https://github.com/arishainshad3-glitch/fyp-portal.git
cd fyp-portal
composer install --no-dev --optimize-autoloader
```

## 3. Create the database

Start MySQL in the XAMPP Control Panel, then:

```
mysql -u root -e "CREATE DATABASE fyp_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root fyp_portal -e "source database/schema.sql"
```

Run the next command only on a test or demo server. It adds invented people with a shared demo password.

```
mysql -u root fyp_portal -e "source database/seed.sql"
```

On a real server, create one admin account instead. Sign in with a seeded admin on a private copy first, create the real admin from the Users page, and never import `seed.sql` on the live database. Create a dedicated MySQL user for the portal instead of using `root`:

```
CREATE USER 'fyp'@'localhost' IDENTIFIED BY 'choose-a-long-password';
GRANT SELECT, INSERT, UPDATE, DELETE ON fyp_portal.* TO 'fyp'@'localhost';
```

## 4. Settings in `.env`

Copy `.env.example` to `.env` and fill it in:

```
APP_ENV=production
APP_URL=https://fyp.example.edu
DB_HOST=127.0.0.1
DB_NAME=fyp_portal
DB_USER=fyp
DB_PASS=the-password-you-chose
MAIL_HOST=smtp.example.edu
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=portal@example.edu
MAIL_PASSWORD=the-mail-password
MAIL_FROM=portal@example.edu
MAIL_FROM_NAME=FYP Portal
```

`APP_ENV=production` hides error details from users. Errors are written to `storage/logs/php-error.log`. Use `APP_ENV=local` only on a development machine. The `.env` file must never be committed or placed under `public/`.

## 5. Virtual host with `DocumentRoot` at `public/`

1. Open `C:\xampp\apache\conf\httpd.conf` and make sure this line is not commented out:
   ```
   Include conf/extra/httpd-vhosts.conf
   ```
2. Add this to the end of `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:
   ```
   <VirtualHost *:80>
       ServerName fyp.local
       DocumentRoot "C:/xampp/htdocs/fyp-portal/public"
       <Directory "C:/xampp/htdocs/fyp-portal/public">
           AllowOverride None
           Require all granted
       </Directory>
       ErrorLog "C:/xampp/htdocs/fyp-portal/storage/logs/apache-error.log"
   </VirtualHost>
   ```
3. For a local test, open Notepad as administrator, edit `C:\Windows\System32\drivers\etc\hosts` and add:
   ```
   127.0.0.1   fyp.local
   ```
4. Restart Apache and open `http://fyp.local`. You should reach the sign-in page.

Only the `public/` folder is reachable from the web. The `app/`, `database/`, `scripts/`, `storage/` and `vendor/` folders, and `.env`, sit outside the web root, so uploaded files can never be requested directly.

For a real server, use a proper domain name, enable HTTPS with a certificate and redirect port 80 to it. The session cookie is marked Secure automatically when the site is served over HTTPS.

## 6. Folder permissions

The web server's user must be able to write to `storage/uploads/` and `storage/logs/`. On Windows with XAMPP this works by default. On Linux, give the web server user ownership of `storage/`.

## 7. Scheduled scripts

Two scripts run from the command line, not from the browser.

| Script | What it does | How often |
|---|---|---|
| `scripts/send-outbox.php` | Sends queued email and records failures | Every 5 minutes |
| `scripts/send-reminders.php` | Queues reminders for deadlines due within 48 hours | Every hour |

With Windows Task Scheduler, create a task for each one with the action "Start a program":

```
Program:   C:\xampp\php\php.exe
Arguments: C:\xampp\htdocs\fyp-portal\scripts\send-outbox.php
```

On Linux, use cron: `*/5 * * * * php /var/www/fyp-portal/scripts/send-outbox.php`.

## 8. Check the installation

1. `php tests/run.php` prints no FAIL line.
2. Every demo account in the README signs in (test server only).
3. Upload a PDF as a student and view it. Open the Reports page as admin.
4. Run `php scripts/send-outbox.php`. Messages move to `sent`, or show a clear `last_error` in the `email_outbox` table.

## 9. Backups and updates

Back up the database with `mysqldump -u root fyp_portal > backup.sql` and copy `storage/uploads/` regularly. To update, pull the new code with `git pull`, run `composer install --no-dev`, compare `database/schema.sql` with the live database before importing anything (importing it drops all tables), and run the tests again.
