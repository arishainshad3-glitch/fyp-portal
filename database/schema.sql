-- FYP portal schema. Safe to re-run: drops everything, then rebuilds.
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS password_resets;
DROP TABLE IF EXISTS supervisor_preferences;
DROP TABLE IF EXISTS group_join_requests;
DROP TABLE IF EXISTS results;
DROP TABLE IF EXISTS marks;
DROP TABLE IF EXISTS evaluation_panel;
DROP TABLE IF EXISTS evaluations;
DROP TABLE IF EXISTS email_outbox;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS announcements;
DROP TABLE IF EXISTS documents;
DROP TABLE IF EXISTS deadlines;
DROP TABLE IF EXISTS progress_logs;
DROP TABLE IF EXISTS topics;
DROP TABLE IF EXISTS group_members;
DROP TABLE IF EXISTS project_groups;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS batches;
DROP TABLE IF EXISTS campuses;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. campuses
CREATE TABLE campuses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_campuses_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. batches
CREATE TABLE batches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(40) NOT NULL,
  starts_on DATE NOT NULL,
  max_group_size TINYINT UNSIGNED NOT NULL DEFAULT 3,
  weight_supervisor TINYINT UNSIGNED NOT NULL DEFAULT 40,
  weight_committee TINYINT UNSIGNED NOT NULL DEFAULT 30,
  weight_examiner TINYINT UNSIGNED NOT NULL DEFAULT 30,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_batches_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. users
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','supervisor','committee','admin','examiner') NOT NULL,
  campus_id INT UNSIGNED NULL,
  batch_id INT UNSIGNED NULL,
  max_groups TINYINT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_campus (campus_id),
  KEY idx_users_batch (batch_id),
  CONSTRAINT fk_users_campus FOREIGN KEY (campus_id) REFERENCES campuses (id),
  CONSTRAINT fk_users_batch FOREIGN KEY (batch_id) REFERENCES batches (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. project_groups
CREATE TABLE project_groups (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id INT UNSIGNED NOT NULL,
  campus_id INT UNSIGNED NOT NULL,
  name VARCHAR(80) NOT NULL,
  supervisor_id INT UNSIGNED NULL,
  allocated_by INT UNSIGNED NULL,
  allocated_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_groups_batch_name (batch_id, name),
  KEY idx_groups_campus (campus_id),
  KEY idx_groups_supervisor (supervisor_id),
  KEY idx_groups_allocated_by (allocated_by),
  CONSTRAINT fk_groups_batch FOREIGN KEY (batch_id) REFERENCES batches (id),
  CONSTRAINT fk_groups_campus FOREIGN KEY (campus_id) REFERENCES campuses (id),
  CONSTRAINT fk_groups_supervisor FOREIGN KEY (supervisor_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_groups_allocated_by FOREIGN KEY (allocated_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. group_members
CREATE TABLE group_members (
  group_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (group_id, student_id),
  UNIQUE KEY uq_members_student (student_id),
  CONSTRAINT fk_members_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE CASCADE,
  CONSTRAINT fk_members_student FOREIGN KEY (student_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. topics
CREATE TABLE topics (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT UNSIGNED NOT NULL,
  title VARCHAR(200) NOT NULL,
  abstract TEXT NOT NULL,
  status ENUM('draft','pending','approved','rejected','changes_requested') NOT NULL DEFAULT 'draft',
  submitted_at DATETIME NULL,
  decided_by INT UNSIGNED NULL,
  decided_at DATETIME NULL,
  decision_reason TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_topics_group (group_id),
  KEY idx_topics_decided_by (decided_by),
  CONSTRAINT fk_topics_group FOREIGN KEY (group_id) REFERENCES project_groups (id),
  CONSTRAINT fk_topics_decided_by FOREIGN KEY (decided_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. progress_logs
CREATE TABLE progress_logs (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT UNSIGNED NOT NULL,
  week_no TINYINT UNSIGNED NOT NULL,
  summary TEXT NOT NULL,
  next_steps TEXT NOT NULL,
  status ENUM('submitted','approved','needs_work') NOT NULL DEFAULT 'submitted',
  submitted_by INT UNSIGNED NOT NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  feedback TEXT NULL,
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_logs_group_week (group_id, week_no),
  KEY idx_logs_submitted_by (submitted_by),
  KEY idx_logs_reviewed_by (reviewed_by),
  CONSTRAINT fk_logs_group FOREIGN KEY (group_id) REFERENCES project_groups (id),
  CONSTRAINT fk_logs_submitted_by FOREIGN KEY (submitted_by) REFERENCES users (id),
  CONSTRAINT fk_logs_reviewed_by FOREIGN KEY (reviewed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. deadlines
CREATE TABLE deadlines (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id INT UNSIGNED NOT NULL,
  kind ENUM('proposal','srs','mid_report','final_report','slides','code') NOT NULL,
  title VARCHAR(120) NOT NULL,
  due_at DATETIME NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_deadlines_batch_kind (batch_id, kind),
  KEY idx_deadlines_created_by (created_by),
  CONSTRAINT fk_deadlines_batch FOREIGN KEY (batch_id) REFERENCES batches (id),
  CONSTRAINT fk_deadlines_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. documents
CREATE TABLE documents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT UNSIGNED NOT NULL,
  kind ENUM('proposal','srs','mid_report','final_report','slides','code') NOT NULL,
  version SMALLINT UNSIGNED NOT NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(80) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  size_bytes INT UNSIGNED NOT NULL,
  is_late TINYINT(1) NOT NULL DEFAULT 0,
  uploaded_by INT UNSIGNED NOT NULL,
  uploaded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_documents_group_kind_version (group_id, kind, version),
  UNIQUE KEY uq_documents_stored_name (stored_name),
  KEY idx_documents_uploaded_by (uploaded_by),
  CONSTRAINT fk_documents_group FOREIGN KEY (group_id) REFERENCES project_groups (id),
  CONSTRAINT fk_documents_uploaded_by FOREIGN KEY (uploaded_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. announcements
CREATE TABLE announcements (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id INT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_announcements_batch (batch_id),
  KEY idx_announcements_created_by (created_by),
  CONSTRAINT fk_announcements_batch FOREIGN KEY (batch_id) REFERENCES batches (id),
  CONSTRAINT fk_announcements_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. notifications
CREATE TABLE notifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(255) NOT NULL,
  link VARCHAR(255) NOT NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user_read (user_id, read_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. email_outbox
CREATE TABLE email_outbox (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  to_email VARCHAR(190) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  status ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  last_error VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_outbox_status_id (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. evaluations
CREATE TABLE evaluations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT UNSIGNED NOT NULL,
  stage ENUM('proposal','mid','final') NOT NULL,
  scheduled_at DATETIME NOT NULL,
  venue VARCHAR(120) NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_evaluations_group_stage (group_id, stage),
  KEY idx_evaluations_created_by (created_by),
  CONSTRAINT fk_evaluations_group FOREIGN KEY (group_id) REFERENCES project_groups (id),
  CONSTRAINT fk_evaluations_created_by FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. evaluation_panel
CREATE TABLE evaluation_panel (
  evaluation_id INT UNSIGNED NOT NULL,
  evaluator_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (evaluation_id, evaluator_id),
  KEY idx_panel_evaluator (evaluator_id),
  CONSTRAINT fk_panel_evaluation FOREIGN KEY (evaluation_id) REFERENCES evaluations (id) ON DELETE CASCADE,
  CONSTRAINT fk_panel_evaluator FOREIGN KEY (evaluator_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. marks
CREATE TABLE marks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  evaluation_id INT UNSIGNED NOT NULL,
  evaluator_id INT UNSIGNED NOT NULL,
  evaluator_role ENUM('supervisor','committee','examiner') NOT NULL,
  score DECIMAL(5,2) NOT NULL,
  remarks TEXT NULL,
  entered_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_marks_evaluation_evaluator (evaluation_id, evaluator_id),
  KEY idx_marks_evaluator (evaluator_id),
  CONSTRAINT fk_marks_evaluation FOREIGN KEY (evaluation_id) REFERENCES evaluations (id),
  CONSTRAINT fk_marks_evaluator FOREIGN KEY (evaluator_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. results
CREATE TABLE results (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT UNSIGNED NOT NULL,
  total DECIMAL(5,2) NOT NULL,
  grade VARCHAR(4) NOT NULL,
  published_at DATETIME NULL,
  published_by INT UNSIGNED NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_results_group (group_id),
  KEY idx_results_published_by (published_by),
  CONSTRAINT fk_results_group FOREIGN KEY (group_id) REFERENCES project_groups (id),
  CONSTRAINT fk_results_published_by FOREIGN KEY (published_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. group_join_requests (extra)
CREATE TABLE group_join_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT UNSIGNED NOT NULL,
  student_id INT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_join_group_student (group_id, student_id),
  KEY idx_join_student (student_id),
  CONSTRAINT fk_join_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE CASCADE,
  CONSTRAINT fk_join_student FOREIGN KEY (student_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. supervisor_preferences (extra)
CREATE TABLE supervisor_preferences (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  group_id INT UNSIGNED NOT NULL,
  supervisor_id INT UNSIGNED NOT NULL,
  preference_order TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_pref_group_supervisor (group_id, supervisor_id),
  UNIQUE KEY uq_pref_group_order (group_id, preference_order),
  KEY idx_pref_supervisor (supervisor_id),
  CONSTRAINT fk_pref_group FOREIGN KEY (group_id) REFERENCES project_groups (id) ON DELETE CASCADE,
  CONSTRAINT fk_pref_supervisor FOREIGN KEY (supervisor_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. password_resets (extra)
CREATE TABLE password_resets (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_resets_token (token_hash),
  KEY idx_resets_user (user_id),
  CONSTRAINT fk_resets_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;