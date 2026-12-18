# FYP Portal

FYP Portal is a web system that runs the whole Final Year Project process for a university computer science department in one place. Students form groups, submit topics, write weekly progress logs and upload documents. Supervisors review logs and enter marks. The FYP committee allocates supervisors, decides topics, sets deadlines, schedules evaluations and publishes results. The admin manages accounts, campuses and batches. External examiners enter marks for the evaluations they sit on. The system sends in-app notifications and email, and produces PDF reports.

Built with PHP 8.2, MySQL, Bootstrap 5, PDO, PHPMailer and FPDF. No PHP framework.

## Setup

You need PHP 8.2 or newer (XAMPP works), MySQL, Composer and Git. In `php.ini`, enable `mbstring`, `fileinfo`, `intl` and `zip`.

```
git clone https://github.com/arishainshad3-glitch/fyp-portal.git
cd fyp-portal
composer install
cp .env.example .env
mysql -u root -e "CREATE DATABASE fyp_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root fyp_portal -e "source database/schema.sql"
mysql -u root fyp_portal -e "source database/seed.sql"
php -S localhost:8000 -t public
```

Open http://localhost:8000 and sign in with one of the demo accounts below.

Notes:

- With XAMPP, run the `mysql` commands from `C:\xampp\mysql\bin`, or add that folder to your Windows Path. If your MySQL root user has a password, add `-p`.
- Open `.env` and check the `DB_` values. `APP_ENV=local` shows errors on screen. Use `APP_ENV=production` on a real server.
- To allow uploads up to 10 MB with the built-in server, start it as `php -d upload_max_filesize=10M -d post_max_size=12M -S localhost:8000 -t public`.
- Importing `schema.sql` drops and rebuilds every table, so run `seed.sql` again afterwards.

## Demo accounts

Every demo account uses the password `Password123!`.

| Role | Email | Sign-in page |
|---|---|---|
| Student | `student1@example.test` | `/login.php?portal=student` |
| Supervisor | `supervisor1@example.test` | `/login.php?portal=supervisor` |
| FYP committee | `committee@example.test` | `/login.php?portal=committee` |
| Admin | `admin@example.test` | `/login.php?portal=admin` |
| External examiner | `examiner@example.test` | `/login.php?portal=examiner` |

Each portal accepts only its own role. More students (`student2` to `student6@example.test`) and a second supervisor (`supervisor2@example.test`) are in the seed data.

## Run the automated tests

```
php tests/run.php
```

It prints one PASS or FAIL line per check and exits with a non-zero code if anything fails.

## Scheduled scripts

```
php scripts/send-outbox.php
php scripts/send-reminders.php
```

`send-outbox.php` sends queued email through SMTP (set the `MAIL_` values in `.env`) and records failures. `send-reminders.php` queues a reminder for groups that have not uploaded a document due within 48 hours. See `docs/deployment.md` for scheduling them.

## Documentation

- `docs/requirements.md`: roles, modules and numbered requirements
- `docs/erd.png` and `docs/erd.drawio`: the ER diagram
- `docs/use-cases.png`: use case diagram
- `docs/dfd.png`: data flow diagrams
- `docs/security.md`: security review
- `docs/test-plan.md`: test cases and results
- `docs/deployment.md`: XAMPP and virtual host deployment
- `docs/manuals/`: user manuals for the student, supervisor, committee, admin and examiner

## Demo video

Demo video: https://drive.google.com/file/d/1M5S90IHxeCqnxRNCjZxIeyBc6jtka4v5/view?usp=drive_link
## Known limitations

- There is no limit on repeated wrong passwords at sign-in. Only password reset requests are limited.
- A browser can display only PDF files. Word and PowerPoint files can be downloaded but not viewed in the portal.
- A DOCX or PPTX upload is checked by file content, but any ZIP-based file with a .docx name passes. Files are not scanned for viruses.
- Bootstrap, Bootstrap Icons, Chart.js and Google Fonts load from public CDNs, so the pages need an internet connection to look right.
- The session cookie is marked Secure only when the site is served over HTTPS. A production site must use HTTPS.
- Email is only sent when SMTP settings are filled in and `scripts/send-outbox.php` is run or scheduled.
- Results are calculated from the final evaluation only.
- There is no audit log of administrator actions.
