# Test plan

How to use this file: run each case in order against a fresh database (import `database/schema.sql`, then `database/seed.sql`). Demo accounts and their password are in the README. Replace "Not run yet" in the Result column with **Pass** or **Fail**, and record what actually happened. When a case fails, fix it, run it again and write the retest in the section at the end.

Tester: ______  Date: ______  Browser: ______

| ID | Role | Steps | Expected | Result |
|---|---|---|---|---|
| TC-01 | Student | Sign in on the Student portal with `student1@example.test` and the demo password | Student dashboard opens | Not run yet |
| TC-02 | Student | Sign in with a wrong password | One generic message ("Incorrect email or password."), no hint which field was wrong | Not run yet |
| TC-03 | Student | While signed in, open `/admin/users.php` by URL | 403 "Access denied" page, no user data | Not run yet |
| TC-04 | Student | Upload a PDF, note its ID from the View link, then sign in as a student from another group and open `/view_document.php?id=` with that ID | 404 "Document not found" | Not run yet |
| TC-05 | Student | Sign in as a student who is already in a group and open My group | Only the current group is shown. No create or join form is offered | Not run yet |
| TC-06 | Student | Fill a group to the batch limit of 3 members, then sign in as a fourth student and open My group | The full group is not listed as open to join | Not run yet |
| TC-07 | Student | Submit a topic, have the committee approve it, then go back in browser history and submit the old form again | Refused: "This topic can no longer be changed." Topic unchanged | Not run yet |
| TC-08 | Student | Rename a `.php` file to `report.pdf` and upload it | Refused: "The file content does not match its extension." | Not run yet |
| TC-09 | Student | Upload a 12 MB PDF | Refused, nothing saved (size limit is 10 MB) | Not run yet |
| TC-10 | Student | After the committee sets the proposal deadline to a past time, upload a proposal | Accepted, message says version 1 and marked late | Not run yet |
| TC-11 | Student | Open Results before the committee has published | "Your results have not been published yet." No marks shown | Not run yet |
| TC-12 | Supervisor | Sign in as `supervisor2@example.test` and open `/view_document.php?id=` with the ID of a document from a group supervised by `supervisor1` | 404 "Document not found" | Not run yet |
| TC-13 | Supervisor | Return a progress log with the feedback box empty | Refused: "Feedback is required when you return a log." Log unchanged | Not run yet |
| TC-14 | Supervisor | Enter a mark of 101 (remove the `max` attribute in the browser's developer tools first, because the browser also blocks it) | Refused: "A mark must be between 0 and 100." No mark saved | Not run yet |
| TC-15 | Committee | Reject a pending topic with an empty reason | Refused: a written reason is required. Topic still pending | Not run yet |
| TC-16 | Committee | Open Topics in two tabs, decide a topic in the first tab, then decide the same topic in the second | Second tab: "This topic is no longer pending." First decision kept | Not run yet |
| TC-17 | Committee | Allocate a third group to `supervisor2` (limit 2) | Refused: "already supervises the maximum of 2 groups." | Not run yet |
| TC-18 | Committee | Schedule an evaluation for one group, then schedule another group in the same venue at the same date and time | Refused: "That venue is already booked at that time." | Not run yet |
| TC-19 | Committee | Open Results while one mark of a final evaluation is missing and try to publish | Group shows "Not ready" and the missing mark is listed. Publishing is refused | Not run yet |
| TC-20 | Committee | Publish results with all marks entered | Students see the result. Emails appear in `email_outbox` with status `queued` | Not run yet |
| TC-21 | Admin | Create a supervisor account on the Users page | Account created with the supervisor role and appears in the list | Not run yet |
| TC-22 | Admin | Disable an account, then sign in as that account | Sign-in refused with the generic message | Not run yet |
| TC-23 | Admin | Delete a campus that still has users or groups | Refused: "This campus is in use and cannot be deleted." | Not run yet |
| TC-24 | Admin | Open Reports and click Batch progress | A PDF opens in the browser | Not run yet |
| TC-25 | Examiner | Sign in as the examiner and open `/view_document.php?id=` with the ID of a document of a group not on their panel | 404 "Document not found" | Not run yet |
| TC-26 | Examiner | Enter a mark for an assigned evaluation, then enter another value for the same evaluation | First mark saved. The second entry updates it, no duplicate | Not run yet |
| TC-27 | Anyone | Delete the hidden `csrf` field in the browser's developer tools and submit any POST form | Refused ("Invalid request" or "session expired"). Nothing changes | Not run yet |
| TC-28 | Anyone | As admin, save an account with the name `<script>alert(1)</script>` and view the Users page | Shown as text. No script runs | Not run yet |
| TC-29 | Anyone | Without any mail settings, approve a topic as the committee, then run `php scripts/send-outbox.php` | Approval succeeds. Email waits in the outbox, then shows `last_error` and `attempts` after the script runs | Not run yet |
| TC-30 | Anyone | Open each dashboard at a width of 375 pixels (browser developer tools, device toolbar) | The sidebar becomes a menu button and the page does not scroll sideways | Not run yet |

## Failures and retests

Write one entry for every case that failed on the first run. Use this form:

- **TC-__**: what happened, which file was wrong, what you changed, the date of the retest, and the new result.

(No failures recorded yet.)

## Automated tests

`php tests/run.php` checks escaping, grading, CSRF tokens, password hashing, the database constraints (one group per student, status values, foreign keys), the email outbox and result calculation. It prints one PASS or FAIL line per check.
