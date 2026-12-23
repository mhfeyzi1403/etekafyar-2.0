SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS schema_migrations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  version VARCHAR(40) NOT NULL UNIQUE,
  applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS roles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL UNIQUE,
  title VARCHAR(100) NOT NULL,
  is_system TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS permissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(100) NOT NULL UNIQUE,
  title VARCHAR(150) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS role_permissions (
  role_id BIGINT UNSIGNED NOT NULL,
  permission_id BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (role_id, permission_id),
  CONSTRAINT fk_role_permissions_role FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE CASCADE,
  CONSTRAINT fk_role_permissions_permission FOREIGN KEY (permission_id) REFERENCES permissions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mosques (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(190) NOT NULL,
  slug VARCHAR(190) NOT NULL UNIQUE,
  address TEXT NULL,
  phone VARCHAR(40) NULL,
  capacity INT UNSIGNED NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS retreat_periods (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  starts_on DATE NULL,
  ends_on DATE NULL,
  registration_opens_at DATETIME NULL,
  registration_closes_at DATETIME NULL,
  status ENUM('draft','registration','active','completed','archived') NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mosque_periods (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mosque_id BIGINT UNSIGNED NOT NULL,
  period_id BIGINT UNSIGNED NOT NULL,
  capacity INT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mosque_period (mosque_id, period_id),
  CONSTRAINT fk_mosque_period_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id),
  CONSTRAINT fk_mosque_period_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_id BIGINT UNSIGNED NOT NULL,
  mosque_id BIGINT UNSIGNED NULL,
  username VARCHAR(80) NOT NULL UNIQUE,
  mobile VARCHAR(20) NULL,
  password_hash VARCHAR(255) NOT NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  deleted_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_users_mobile (mobile),
  KEY idx_users_mosque_role (mosque_id, role_id),
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(id),
  CONSTRAINT fk_users_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendees (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  public_id CHAR(26) NOT NULL UNIQUE,
  period_id BIGINT UNSIGNED NOT NULL,
  mosque_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  group_id BIGINT UNSIGNED NULL,
  first_name VARCHAR(100) NOT NULL,
  last_name VARCHAR(120) NOT NULL,
  father_name VARCHAR(100) NULL,
  national_id VARCHAR(20) NULL,
  mobile VARCHAR(20) NULL,
  registration_status ENUM('pre_registered','approved','under_review','waitlisted','cancelled') NOT NULL DEFAULT 'under_review',
  deleted_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_attendee_lookup (last_name, first_name),
  KEY idx_attendee_national_id (national_id),
  KEY idx_attendee_mobile (mobile),
  KEY idx_attendee_scope (period_id, mosque_id, registration_status),
  CONSTRAINT fk_attendee_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id),
  CONSTRAINT fk_attendee_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id),
  CONSTRAINT fk_attendee_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip_address VARCHAR(45) NOT NULL,
  identity_hash CHAR(64) NOT NULL,
  attempted_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_login_attempts_lookup (ip_address, identity_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  entity_type VARCHAR(80) NULL,
  entity_id BIGINT UNSIGNED NULL,
  mosque_id BIGINT UNSIGNED NULL,
  period_id BIGINT UNSIGNED NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  metadata JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_actor_time (actor_user_id, created_at),
  KEY idx_audit_entity (entity_type, entity_id),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO roles (code, title) VALUES
('superadmin', 'مدیر کل'),
('mosque_manager', 'مدیر مسجد'),
('operator', 'اپراتور'),
('attendee', 'معتکف'),
('food_manager', 'مسئول تغذیه');


CREATE TABLE IF NOT EXISTS attendee_groups (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  period_id BIGINT UNSIGNED NOT NULL,
  mosque_id BIGINT UNSIGNED NOT NULL,
  group_name VARCHAR(160) NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_group_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id),
  CONSTRAINT fk_group_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id),
  CONSTRAINT fk_group_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE attendees ADD CONSTRAINT fk_attendee_group FOREIGN KEY (group_id) REFERENCES attendee_groups(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS attendance_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attendee_id BIGINT UNSIGNED NOT NULL,
  period_id BIGINT UNSIGNED NOT NULL,
  mosque_id BIGINT UNSIGNED NOT NULL,
  event_type ENUM('check_in','check_out','present','absent') NOT NULL,
  recorded_by BIGINT UNSIGNED NULL,
  note VARCHAR(500) NULL,
  recorded_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_attendance_scope_time (period_id, mosque_id, recorded_at),
  KEY idx_attendance_attendee (attendee_id, recorded_at),
  CONSTRAINT fk_attendance_attendee FOREIGN KEY (attendee_id) REFERENCES attendees(id),
  CONSTRAINT fk_attendance_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id),
  CONSTRAINT fk_attendance_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id),
  CONSTRAINT fk_attendance_user FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  attendee_id BIGINT UNSIGNED NOT NULL,
  period_id BIGINT UNSIGNED NOT NULL,
  mosque_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  method ENUM('cash','card','online','other') NOT NULL DEFAULT 'cash',
  status ENUM('pending','paid','refunded','cancelled') NOT NULL DEFAULT 'pending',
  reference_code VARCHAR(120) NULL,
  paid_at DATETIME NULL,
  recorded_by BIGINT UNSIGNED NULL,
  note TEXT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_payments_scope (period_id, mosque_id, status),
  CONSTRAINT fk_payment_attendee FOREIGN KEY (attendee_id) REFERENCES attendees(id),
  CONSTRAINT fk_payment_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id),
  CONSTRAINT fk_payment_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id),
  CONSTRAINT fk_payment_recorder FOREIGN KEY (recorded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  period_id BIGINT UNSIGNED NOT NULL,
  mosque_id BIGINT UNSIGNED NOT NULL,
  meal_type ENUM('iftar','sahar','other') NOT NULL,
  meal_date DATE NOT NULL,
  serving_at DATETIME NULL,
  title VARCHAR(190) NULL,
  menu TEXT NULL,
  estimated_count INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_meals_scope_date (period_id, mosque_id, meal_date),
  CONSTRAINT fk_meal_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id),
  CONSTRAINT fk_meal_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS food_surveys (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  meal_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  opens_at DATETIME NULL,
  closes_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_food_survey_meal FOREIGN KEY (meal_id) REFERENCES meals(id) ON DELETE CASCADE,
  CONSTRAINT fk_food_survey_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS food_survey_questions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  survey_id BIGINT UNSIGNED NOT NULL,
  question_text VARCHAR(500) NOT NULL,
  question_type ENUM('rating','text','choice') NOT NULL DEFAULT 'rating',
  is_required TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  options_json JSON NULL,
  CONSTRAINT fk_food_question_survey FOREIGN KEY (survey_id) REFERENCES food_surveys(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS food_survey_responses (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  survey_id BIGINT UNSIGNED NOT NULL,
  attendee_id BIGINT UNSIGNED NOT NULL,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL,
  UNIQUE KEY uq_food_response_attendee (survey_id, attendee_id),
  CONSTRAINT fk_food_response_survey FOREIGN KEY (survey_id) REFERENCES food_surveys(id) ON DELETE CASCADE,
  CONSTRAINT fk_food_response_attendee FOREIGN KEY (attendee_id) REFERENCES attendees(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS food_survey_answers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  response_id BIGINT UNSIGNED NOT NULL,
  question_id BIGINT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NULL,
  answer_text TEXT NULL,
  UNIQUE KEY uq_food_answer (response_id, question_id),
  CONSTRAINT fk_food_answer_response FOREIGN KEY (response_id) REFERENCES food_survey_responses(id) ON DELETE CASCADE,
  CONSTRAINT fk_food_answer_question FOREIGN KEY (question_id) REFERENCES food_survey_questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  body MEDIUMTEXT NOT NULL,
  audience ENUM('all','mosque','attendees','staff','food') NOT NULL DEFAULT 'all',
  mosque_id BIGINT UNSIGNED NULL,
  period_id BIGINT UNSIGNED NULL,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_announcement_visibility (audience, mosque_id, period_id, starts_at, ends_at),
  CONSTRAINT fk_announcement_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id) ON DELETE CASCADE,
  CONSTRAINT fk_announcement_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id) ON DELETE CASCADE,
  CONSTRAINT fk_announcement_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject VARCHAR(190) NULL,
  created_by BIGINT UNSIGNED NULL,
  mosque_id BIGINT UNSIGNED NULL,
  period_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_conversation_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_conversation_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id) ON DELETE SET NULL,
  CONSTRAINT fk_conversation_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversation_members (
  conversation_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  last_read_at DATETIME NULL,
  PRIMARY KEY (conversation_id, user_id),
  CONSTRAINT fk_conversation_member_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_conversation_member_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL,
  sender_user_id BIGINT UNSIGNED NULL,
  body TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_messages_conversation (conversation_id, created_at),
  CONSTRAINT fk_message_conversation FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  CONSTRAINT fk_message_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(190) NOT NULL,
  body TEXT NULL,
  channel ENUM('internal','sms','email') NOT NULL DEFAULT 'internal',
  status ENUM('queued','sent','failed','read') NOT NULL DEFAULT 'queued',
  sent_at DATETIME NULL,
  read_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notifications_user (user_id, status, created_at),
  CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS support_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_user_id BIGINT UNSIGNED NULL,
  assigned_to BIGINT UNSIGNED NULL,
  mosque_id BIGINT UNSIGNED NULL,
  period_id BIGINT UNSIGNED NULL,
  category ENUM('profile','card_qr','food','finance','technical','other') NOT NULL DEFAULT 'other',
  subject VARCHAR(190) NOT NULL,
  description TEXT NOT NULL,
  status ENUM('new','assigned','in_progress','waiting_user','resolved','closed') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_support_requester FOREIGN KEY (requester_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_support_assignee FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_support_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id) ON DELETE SET NULL,
  CONSTRAINT fk_support_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS calendar_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  description TEXT NULL,
  event_type ENUM('meal','lecture','event','deadline','reminder','other') NOT NULL DEFAULT 'other',
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NULL,
  mosque_id BIGINT UNSIGNED NULL,
  period_id BIGINT UNSIGNED NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_calendar_range (starts_at, ends_at),
  CONSTRAINT fk_calendar_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id) ON DELETE CASCADE,
  CONSTRAINT fk_calendar_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS workflow_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  requester_user_id BIGINT UNSIGNED NULL,
  mosque_id BIGINT UNSIGNED NULL,
  period_id BIGINT UNSIGNED NULL,
  request_type ENUM('registration_review','profile_change','cancellation','other') NOT NULL DEFAULT 'other',
  entity_type VARCHAR(80) NULL,
  entity_id BIGINT UNSIGNED NULL,
  payload JSON NULL,
  status ENUM('pending','approved','rejected','returned') NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_workflow_requester FOREIGN KEY (requester_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_workflow_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id) ON DELETE SET NULL,
  CONSTRAINT fk_workflow_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS workflow_approvals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id BIGINT UNSIGNED NOT NULL,
  reviewer_user_id BIGINT UNSIGNED NULL,
  decision ENUM('approved','rejected','returned') NOT NULL,
  note TEXT NULL,
  decided_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_workflow_approval_request FOREIGN KEY (request_id) REFERENCES workflow_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_workflow_approval_reviewer FOREIGN KEY (reviewer_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS form_definitions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  form_key VARCHAR(120) NOT NULL UNIQUE,
  period_id BIGINT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  schema_json JSON NOT NULL,
  created_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_form_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id) ON DELETE CASCADE,
  CONSTRAINT fk_form_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS module_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  module_key VARCHAR(100) NOT NULL,
  period_id BIGINT UNSIGNED NULL,
  is_enabled TINYINT(1) NOT NULL DEFAULT 1,
  settings_json JSON NULL,
  UNIQUE KEY uq_module_period (module_key, period_id),
  CONSTRAINT fk_module_period FOREIGN KEY (period_id) REFERENCES retreat_periods(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS theme_presets (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  scope ENUM('global','mosque','user') NOT NULL DEFAULT 'global',
  mosque_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  theme_json JSON NOT NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_theme_mosque FOREIGN KEY (mosque_id) REFERENCES mosques(id) ON DELETE CASCADE,
  CONSTRAINT fk_theme_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS system_settings (
  setting_key VARCHAR(120) PRIMARY KEY,
  setting_value LONGTEXT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_setting_updater FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS file_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uploaded_by BIGINT UNSIGNED NULL,
  original_name VARCHAR(255) NOT NULL,
  stored_name VARCHAR(255) NOT NULL UNIQUE,
  mime_type VARCHAR(120) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL,
  storage_path VARCHAR(500) NOT NULL,
  related_type VARCHAR(80) NULL,
  related_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_file_uploader FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS backup_records (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  created_by BIGINT UNSIGNED NULL,
  file_path VARCHAR(500) NOT NULL,
  checksum_sha256 CHAR(64) NOT NULL,
  file_size BIGINT UNSIGNED NOT NULL,
  backup_type ENUM('automatic','manual') NOT NULL DEFAULT 'manual',
  status ENUM('created','verified','failed','restored') NOT NULL DEFAULT 'created',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_backup_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


INSERT IGNORE INTO permissions (code, title) VALUES
('attendees.view', 'مشاهده پرونده معتکفان'),
('attendees.create', 'ثبت‌نام معتکف'),
('attendees.update', 'ویرایش پرونده معتکف'),
('attendees.delete', 'حذف نرم پرونده'),
('attendance.record', 'ثبت ورود و خروج'),
('periods.manage', 'مدیریت دوره‌ها'),
('mosques.manage', 'مدیریت مساجد'),
('food.manage', 'مدیریت تغذیه'),
('food.survey.manage', 'مدیریت نظرسنجی غذا'),
('food.survey.aggregate', 'مشاهده آمار تجمیعی نظرسنجی'),
('food.survey.submit', 'ثبت نظرسنجی غذا'),
('payments.manage', 'مدیریت پرداخت‌ها'),
('messages.use', 'استفاده از پیام‌رسان'),
('announcements.manage', 'مدیریت اطلاعیه‌ها'),
('support.manage', 'مدیریت درخواست‌ها'),
('reports.view', 'مشاهده گزارش‌ها');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'mosque_manager'
  AND p.code IN ('attendees.view','attendees.create','attendees.update','attendees.delete','attendance.record','food.manage','food.survey.aggregate','payments.manage','messages.use','announcements.manage','support.manage','reports.view');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'operator'
  AND p.code IN ('attendees.view','attendees.create','attendees.update','attendance.record','messages.use');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'food_manager'
  AND p.code IN ('food.manage','food.survey.aggregate','messages.use','reports.view');

INSERT IGNORE INTO role_permissions (role_id, permission_id)
SELECT r.id, p.id FROM roles r JOIN permissions p
WHERE r.code = 'attendee'
  AND p.code IN ('food.survey.submit','messages.use');

SET FOREIGN_KEY_CHECKS = 1;
