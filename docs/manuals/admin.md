# Admin manual

## Signing in

1. Open the portal and choose **Admin Login** (or go to `/login.php?portal=admin`).
2. Enter your email and password. Use **Forgot password?** if needed.

## Your dashboard

Cards show the number of accounts, active accounts, campuses and failed emails. Below, you see accounts by role, failed emails with their error, the email outbox by status and quick links.

## Manage accounts

1. Click **Users**.
2. To add an account, fill in the name, email, role, campus and password. A student needs a batch. A supervisor needs a limit on the number of groups. Click **Save**.
3. To change an account, click **Edit**, change the details and save. Leave the password empty to keep the current one.
4. To stop someone signing in, click **Disable**. Click **Enable** to let them back in.

Accounts are disabled, never deleted, because they carry history. You cannot disable your own account or change your own role. Passwords must be at least 8 characters, and users can also reset their own with **Forgot password?**.

## Campuses and batches

- **Campuses**: add, rename or delete a campus. A campus that still has users or groups cannot be deleted.
- **Batches**: add or edit a batch with its start date, maximum group size and the three mark weights (supervisor, committee, examiner). The weights must add up to 100. A batch in use cannot be deleted.

## Reports

Click **Reports** and open the batch progress report or the result sheet. Each opens as a PDF. The admin does not enter or see marks as an editor.

## Failed emails

The dashboard lists emails that could not be sent after three tries, with the error. Check the `MAIL_` settings in `.env` and the SMTP account, then ask whoever runs the server to run `php scripts/send-outbox.php`.

## If something goes wrong

- "This campus is in use": move or remove its users and groups first.
- "The three weights must add up to 100": change the weights.
