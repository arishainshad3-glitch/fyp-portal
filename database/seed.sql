-- FYP portal seed data. Demo only: invented people, example.test emails.
-- All demo accounts use the password: Password123!
-- Run schema.sql first. To reseed, re-import schema.sql, then this file.
SET NAMES utf8mb4;

-- Campuses and batch
INSERT INTO campuses (id, name) VALUES
  (1, 'Main Campus'),
  (2, 'City Campus'),
  (3, 'North Campus');

INSERT INTO batches (id, name, starts_on, max_group_size, weight_supervisor, weight_committee, weight_examiner, is_active) VALUES
  (1, '2022-2026', '2026-09-07', 3, 40, 30, 30, 1);

-- Users: one or more per role
INSERT INTO users (id, name, email, password_hash, role, campus_id, batch_id, max_groups, is_active) VALUES
  (1,  'Admin Demo',        'admin@example.test',      '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'admin',      NULL, NULL, NULL, 1),
  (2,  'Farhan Qureshi',    'committee@example.test',  '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'committee',  1,    NULL, NULL, 1),
  (3,  'Dr. Sana Malik',    'supervisor1@example.test','$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'supervisor', 1,    NULL, 3,    1),
  (4,  'Dr. Imran Rauf',    'supervisor2@example.test','$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'supervisor', 1,    NULL, 2,    1),
  (5,  'Prof. Nadia Aziz',  'examiner@example.test',   '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'examiner',   NULL, NULL, NULL, 1),
  (6,  'Ali Raza',          'student1@example.test',   '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'student',    1,    1,    NULL, 1),
  (7,  'Hina Tariq',        'student2@example.test',   '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'student',    1,    1,    NULL, 1),
  (8,  'Usman Javed',       'student3@example.test',   '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'student',    1,    1,    NULL, 1),
  (9,  'Maria Khan',        'student4@example.test',   '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'student',    1,    1,    NULL, 1),
  (10, 'Bilal Ahmed',       'student5@example.test',   '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'student',    1,    1,    NULL, 1),
  (11, 'Zara Sheikh',       'student6@example.test',   '$2y$12$kcpBu2VxOsZbp/jcAvsOcuhGc19/aGSOwrQhV.HycU4MvsYFM1k32', 'student',    1,    1,    NULL, 1);

-- Groups: Alpha (approved, supervised), Beta (topic pending), Gamma (no supervisor yet)
INSERT INTO project_groups (id, batch_id, campus_id, name, supervisor_id, allocated_by, allocated_at) VALUES
  (1, 1, 1, 'Group Alpha', 3,    1,    '2026-09-20 10:00:00'),
  (2, 1, 1, 'Group Beta',  4,    1,    '2026-09-21 11:30:00'),
  (3, 1, 1, 'Group Gamma', NULL, NULL, NULL);

INSERT INTO group_members (group_id, student_id) VALUES
  (1, 6), (1, 7), (1, 8),
  (2, 9), (2, 10),
  (3, 11);

-- Topics
INSERT INTO topics (id, group_id, title, abstract, status, submitted_at, decided_by, decided_at, decision_reason) VALUES
  (1, 1, 'Campus Event Management Portal',
      'A web portal for planning, approving and tracking campus events with role-based access and email notifications.',
      'approved', '2026-09-24 09:15:00', 2, '2026-09-26 14:00:00', NULL),
  (2, 2, 'Library Book Reservation System',
      'A system that lets students reserve library books online and lets staff manage returns and fines.',
      'pending', '2026-10-02 16:40:00', NULL, NULL, NULL);

-- Progress logs
INSERT INTO progress_logs (id, group_id, week_no, summary, next_steps, status, submitted_by, submitted_at, feedback, reviewed_by, reviewed_at) VALUES
  (1, 1, 1, 'Set up the repository and finished the requirements draft.', 'Design the database and start the login screens.',
      'approved', 6, '2026-09-14 18:00:00', 'Good start. Keep the requirements document updated.', 3, '2026-09-15 10:20:00'),
  (2, 1, 2, 'Completed the ER diagram and created the schema.', 'Build the admin screens for campuses and batches.',
      'submitted', 7, '2026-09-21 17:30:00', NULL, NULL, NULL),
  (3, 2, 1, 'Collected requirements from the library staff.', 'Draft the SRS.',
      'needs_work', 9, '2026-09-14 19:10:00', 'Please list the actors and their goals in more detail.', 4, '2026-09-16 09:45:00');

-- Deadlines
INSERT INTO deadlines (id, batch_id, kind, title, due_at, created_by) VALUES
  (1, 1, 'proposal',     'Project Proposal',      '2026-09-30 23:59:00', 1),
  (2, 1, 'srs',          'SRS Document',          '2026-10-31 23:59:00', 1),
  (3, 1, 'mid_report',   'Mid-Term Report',       '2026-11-30 23:59:00', 1),
  (4, 1, 'final_report', 'Final Report',          '2027-01-31 23:59:00', 1),
  (5, 1, 'slides',       'Defence Slides',        '2027-02-07 23:59:00', 1),
  (6, 1, 'code',         'Final Source Code',     '2027-02-07 23:59:00', 1);

-- Documents
INSERT INTO documents (id, group_id, kind, version, original_name, stored_name, mime_type, size_bytes, is_late, uploaded_by, uploaded_at) VALUES
  (1, 1, 'proposal', 1, 'alpha_proposal.pdf', 'seed_doc_0001.pdf', 'application/pdf', 245760, 0, 6, '2026-09-29 20:05:00'),
  (2, 1, 'srs',      1, 'alpha_srs.pdf',      'seed_doc_0002.pdf', 'application/pdf', 512000, 1, 7, '2026-11-02 08:30:00'),
  (3, 2, 'proposal', 1, 'beta_proposal.pdf',  'seed_doc_0003.pdf', 'application/pdf', 198656, 0, 9, '2026-09-30 21:15:00');

-- Announcements (NULL batch means everyone)
INSERT INTO announcements (id, batch_id, title, body, created_by) VALUES
  (1, NULL, 'Welcome to the FYP portal', 'Sign in, form your group and submit your topic before the proposal deadline.', 1),
  (2, 1,    'Mid-term evaluations',      'Mid-term evaluation slots will be posted this week. Check your dashboard.',       2);

-- Notifications
INSERT INTO notifications (id, user_id, message, link, read_at) VALUES
  (1, 6, 'Your topic was approved.',             '/topics/1',        '2026-09-26 15:00:00'),
  (2, 7, 'Supervisor feedback on your Week 1 log.', '/progress/1',   NULL),
  (3, 9, 'Your Week 1 log needs more work.',     '/progress/3',      NULL);

-- Email outbox
INSERT INTO email_outbox (id, to_email, subject, body, status, attempts, sent_at) VALUES
  (1, 'student1@example.test', 'Topic approved', 'Your topic "Campus Event Management Portal" has been approved.', 'sent',   1, '2026-09-26 14:01:00'),
  (2, 'student4@example.test', 'Log needs work', 'Your Week 1 progress log needs more detail. Please review the feedback.', 'queued', 0, NULL);

-- Evaluation for Group Alpha (mid stage) with a panel and one mark
INSERT INTO evaluations (id, group_id, stage, scheduled_at, venue, created_by) VALUES
  (1, 1, 'mid', '2026-12-10 10:00:00', 'Room 204, CS Block', 2);

INSERT INTO evaluation_panel (evaluation_id, evaluator_id) VALUES
  (1, 2),
  (1, 5);

INSERT INTO marks (id, evaluation_id, evaluator_id, evaluator_role, score, remarks) VALUES
  (1, 1, 2, 'committee', 78.50, 'Clear scope and a working prototype.');

-- Extras: join request, supervisor preferences, password reset
INSERT INTO group_join_requests (id, group_id, student_id, status) VALUES
  (1, 2, 11, 'pending');

INSERT INTO supervisor_preferences (id, group_id, supervisor_id, preference_order) VALUES
  (1, 3, 3, 1),
  (2, 3, 4, 2);