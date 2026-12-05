# Requirements: FYP Portal

## 1. Purpose

The portal brings the Final Year Project process into one place: group formation, topic approval, weekly progress logs, document uploads, deadlines, evaluation, marks and published results, across several campuses.

## 2. Roles

- `student`: forms a group, submits topics, logs and documents, sees published results
- `supervisor`: reviews assigned groups and enters own marks
- `committee`: allocates supervisors, decides topics, sets deadlines, schedules evaluations, publishes results
- `admin`: manages accounts, batches, campuses and reports, and enters no marks
- `examiner`: external examiner who sees only their panel and enters own marks

## 3. Modules

1. Accounts and roles
2. Sign-in and profile
3. Batches and campuses
4. Group formation
5. Supervisor allocation
6. Topic proposals and approval
7. Weekly progress logs
8. Document submissions
9. Deadlines and announcements
10. Notifications, in-app and by email
11. Evaluation, marks and results
12. Reports and dashboards

## 4. Functional requirements

- FR-1.1 The admin shall create an account with one of the five roles.
- FR-1.2 The admin shall disable an account, and a disabled account shall not sign in.
- FR-2.1 A user shall sign in with email and password, and passwords shall be stored only as hashes.
- FR-2.2 Each user shall land on the dashboard for their role after sign-in.
- FR-3.1 The admin shall create, edit and delete campuses.
- FR-3.2 The admin shall create, edit and delete batches with a start date and a maximum group size.
- FR-4.1 A student shall create a group in their own batch and campus.
- FR-4.2 A student shall belong to only one group, and a group shall not exceed the maximum size.
- FR-5.1 The committee shall allocate a supervisor to a group.
- FR-5.2 An allocation that exceeds the supervisor's group limit shall be refused.
- FR-6.1 A group shall submit a topic, which moves it from draft to pending.
- FR-6.2 The committee shall approve a topic, reject it or request changes, and a rejection or request for changes shall need a written reason.
- FR-7.1 A group shall submit at most one progress log per week.
- FR-7.2 The supervisor shall approve a log or return it with feedback.
- FR-8.1 A student shall upload PDF, DOCX, PPTX and ZIP files of up to 10 MB.
- FR-8.2 The system shall keep every version of a document and mark a late upload as late.
- FR-9.1 The committee shall set deadlines for a batch as exact dates and times.
- FR-9.2 The committee shall post announcements to one batch or to everyone.
- FR-10.1 The system shall create an in-app notification when a change happens.
- FR-10.2 Emails shall be queued and sent separately, so a mail failure never breaks a page.
- FR-11.1 The committee shall schedule one evaluation per group per stage, with a time and a venue.
- FR-11.2 Students shall see no marks until the committee publishes, and publishing shall be refused while any mark is missing.
- FR-12.1 The system shall provide batch progress, supervisor workload, result sheet and compliance reports.
- FR-12.2 At least two reports shall be available as PDF.

## 5. Out of scope

- A native Android or iOS app
- Integration with any other university system
- Video calls or a virtual viva
## Database notes (Week 02)

**Tables added beyond the 16 in the data model**

- `group_join_requests`: lets a student ask to join a group, so the group can accept or reject the request.
- `supervisor_preferences`: stores the order in which a group prefers supervisors, to support supervisor assignment.
- `password_resets`: stores hashed, expiring tokens so users can reset a forgotten password.

**Column naming**

- `supervisor_preferences.preference_order` is used instead of `rank`, because `rank` is a reserved word in MySQL 8.

**Constraints**

- No constraint from the data model was dropped or loosened.