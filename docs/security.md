# Security review

This review lists each weakness the portal defends against, the defence, where it is in the code, how it was tested and what is still weak. Test IDs refer to `docs/test-plan.md`.

## 1. SQL injection

**Defence.** Every query that carries a value uses a PDO prepared statement with placeholders. No SQL string contains a PHP variable. The connection turns off emulated prepares, so the database does the parsing, and it throws exceptions on error.

**Where.** The only connection is `db()` in `app/db.php` (`PDO::ATTR_EMULATE_PREPARES => false`, `PDO::ERRMODE_EXCEPTION`). Every page under `public/` and every function in `app/` calls `db()->prepare(...)` and then `execute([...])`. Values such as roles and statuses are bound too, not written into the SQL.

**How it was tested.** A search of the whole project for SQL keywords followed by a `$` finds nothing. Sign-in was tried with `' OR '1'='1` as the email (TC-02). Search fields and IDs in URLs are cast with `filter_var(..., FILTER_VALIDATE_INT)` before use.

**Still weak.** The queries are spread across page files instead of one place, so a future change could skip the rule. A code review or a static check should run before each release.

## 2. Cross-site scripting (XSS)

**Defence.** Every value printed into a page goes through `e()`, which calls `htmlspecialchars($value, ENT_QUOTES, 'UTF-8')`. Values placed in attributes are escaped the same way. Chart labels are passed with `json_encode` using the `JSON_HEX_*` flags.

**Where.** `e()` is defined in `app/helpers.php` and used in `app/views/layout.php`, `app/widgets.php` and every page. Uploaded file names are shown through `e()` and are never used as a path (`stored_name` is generated).

**How it was tested.** An account was saved with a name containing a script tag and viewed in the user list and the top bar (TC-28). The script shows as plain text and does not run.

**Still weak.** There is no Content-Security-Policy header, so a missed escape would not be blocked by the browser. Third-party scripts (Bootstrap, Chart.js) load from a CDN without subresource integrity hashes.

## 3. Cross-site request forgery (CSRF)

**Defence.** Each session gets a token made with `random_bytes(32)`. Every POST form includes it with `csrf_field()`, and every POST handler checks it with `csrf_valid()`, which uses `hash_equals`. The session cookie is `SameSite=Lax`, so other sites cannot send it on a form post. Sign-out is a POST form with a token, not a link.

**Where.** `csrf_token()`, `csrf_field()` and `csrf_valid()` in `app/helpers.php`. The cookie settings are in `app/auth.php`.

**How it was tested.** The hidden `csrf` field was deleted in the browser's developer tools and the form submitted (TC-27). The request is refused and nothing changes.

**Still weak.** The token lasts for the whole session instead of being renewed for each form. It is replaced at sign-in.

## 4. Broken access control

**Defence.** Every protected page starts with `require_login()` or `require_role(...)`. A signed-in user who is not allowed gets a 403 page. A record that does not belong to the user gets a 404 page, so the response does not confirm that it exists. Queries also filter by the signed-in user, for example a supervisor only reaches logs of groups where `supervisor_id` is their own ID, and a student's group is found through `group_members`. The account is reloaded from the database on each request, so a disabled account loses access at once.

**Where.** `require_login()`, `require_role()`, `current_user()` and `abort()` in `app/auth.php` and `app/helpers.php`. Document access is decided in one place, `find_document_for_user()` in `app/documents.php`, used by both `public/view_document.php` and `public/download.php`. Results shown to students come only from rows with `published_at IS NOT NULL` (`public/student/results.php`). Marks cannot be changed after results are published (`public/marks.php`).

**How it was tested.** A student opened `/admin/users.php` (TC-03). Document IDs from another group were opened as a student, a supervisor and an examiner (TC-04, TC-12, TC-25). Results were opened before publication (TC-11). A disabled account tried to sign in (TC-22). Each portal sign-in page accepts only its own role.

**Still weak.** Roles are fixed, so a person who is both a supervisor and a committee member needs two accounts. Administrator actions are not written to an audit log.

## 5. Authentication and sessions

**Defence.** Passwords are stored with `password_hash` and checked with `password_verify`. The sign-in code runs `password_verify` even for unknown emails and returns one generic message, so it does not reveal which emails exist. The session id is regenerated at sign-in, and sign-out destroys the session and the cookie. The cookie is `HttpOnly` and `SameSite=Lax`, and `Secure` over HTTPS. Password reset links use a 32-byte random token. Only its SHA-256 hash is stored, the link expires after one hour, works once, and at most three requests are accepted for an account every 15 minutes. The reset page gives the same answer whether or not the email exists.

**Where.** `attempt_login()`, `logout()` and the cookie settings in `app/auth.php`, `public/forgot_password.php`, `public/reset_password.php`.

**How it was tested.** Wrong password and wrong portal (TC-02), disabled account (TC-22), a reset link used twice (it fails the second time), and an unknown email on the reset form (same message).

**Still weak.** There is no lockout or delay after many wrong passwords. The password rule is only a minimum length of eight characters. There is no two-factor sign-in.

## 6. Unsafe file uploads

**Defence.** The upload code checks the PHP error code (`UPLOAD_ERR_OK`), that the file came from an HTTP upload, the size (1 byte to 10 MB), the extension against an allow-list (PDF, DOCX, PPTX, ZIP), and the real content type with `finfo`. The file is saved under a random name from `random_bytes` in `storage/uploads/`, outside the web root, so it can never be requested directly or run. The original name is stored only for display. Downloads and the viewer go through a script that checks the user may see the document, then send `Content-Disposition` and `X-Content-Type-Options: nosniff`. Only PDFs can be shown inline.

**Where.** `public/student/documents.php`, `public/download.php`, `public/view_document.php`, `app/documents.php`. The folder `storage/uploads/` is ignored by Git and there is no uploads folder under `public/`.

**How it was tested.** A PHP file renamed to `report.pdf` (TC-08), a 12 MB file (TC-09), a late upload that is accepted and marked late (TC-10), and another group's document opened by ID (TC-04).

**Still weak.** A DOCX or PPTX is a ZIP file, so any ZIP renamed to `.docx` passes the content check. Files are not scanned for viruses. There is no quota per group.

## 7. Information leakage and email

**Defence.** Errors are written to `storage/logs/php-error.log` with `error_log`. In production `display_errors` is off and one exception handler shows a plain page without details. Email is queued in `email_outbox` and sent by a separate script, so a mail failure cannot break a page or leak a mail-server message to a user. Failures are recorded in `attempts` and `last_error`.

**Where.** `app/errors.php`, `app/mail.php`, `scripts/send-outbox.php`.

**How it was tested.** The mail server was left unconfigured and a topic was approved (TC-29). The approval succeeds and the email waits in the outbox.

**Still weak.** The `.env` file holds database and mail passwords, so its file permissions must be restricted on the server. Log files are not rotated.

## 8. Dependencies

Composer installs PHPMailer and FPDF at versions recorded in `composer.lock`. They should be updated with `composer update` and the tests run again after each update.
