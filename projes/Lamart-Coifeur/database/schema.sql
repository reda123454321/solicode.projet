-- LAMARTI COIFFURE initial relational schema blueprint.
-- Apply only after confirming MySQL/MariaDB version and reviewing migrations.
-- No production credentials or real customer data belong in this file.

CREATE DATABASE IF NOT EXISTS lamarti_coiffure
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE lamarti_coiffure;

CREATE TABLE users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  full_name VARCHAR(160) NOT NULL,
  email VARCHAR(190) NOT NULL,
  phone VARCHAR(32) NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('client','barber','admin') NOT NULL DEFAULT 'client',
  status ENUM('active','pending','suspended') NOT NULL DEFAULT 'pending',
  email_verified_at DATETIME NULL,
  mfa_enabled TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  KEY idx_users_role_status (role,status)
) ENGINE=InnoDB;

CREATE TABLE barber_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NULL,
  display_name VARCHAR(160) NOT NULL,
  biography TEXT NULL,
  avatar_path VARCHAR(500) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_barber_user (user_id),
  CONSTRAINT fk_barber_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE services (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  slug VARCHAR(100) NOT NULL,
  name_en VARCHAR(160) NOT NULL,
  name_fr VARCHAR(160) NULL,
  name_ar VARCHAR(160) NULL,
  description_en TEXT NULL,
  description_fr TEXT NULL,
  description_ar TEXT NULL,
  price DECIMAL(10,2) NULL,
  duration_minutes SMALLINT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_services_slug (slug)
) ENGINE=InnoDB;

CREATE TABLE barber_availability (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  barber_id BIGINT UNSIGNED NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL COMMENT '1=Monday ... 7=Sunday',
  starts_at TIME NOT NULL,
  ends_at TIME NOT NULL,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  KEY idx_availability_barber_day (barber_id,weekday),
  CONSTRAINT fk_availability_barber FOREIGN KEY (barber_id) REFERENCES barber_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE appointments (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  client_id BIGINT UNSIGNED NOT NULL,
  barber_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  status ENUM('pending','confirmed','completed','cancelled','no_show') NOT NULL DEFAULT 'pending',
  payment_method ENUM('cash_at_shop') NOT NULL DEFAULT 'cash_at_shop',
  payment_status ENUM('unpaid','paid') NOT NULL DEFAULT 'unpaid',
  client_note VARCHAR(1000) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_appointments_barber_time (barber_id,starts_at,ends_at),
  KEY idx_appointments_client_time (client_id,starts_at),
  CONSTRAINT fk_appointments_client FOREIGN KEY (client_id) REFERENCES users(id),
  CONSTRAINT fk_appointments_barber FOREIGN KEY (barber_id) REFERENCES barber_profiles(id),
  CONSTRAINT fk_appointments_service FOREIGN KEY (service_id) REFERENCES services(id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id BIGINT UNSIGNED NOT NULL,
  channel ENUM('email','in_app','sms') NOT NULL,
  event_key VARCHAR(100) NOT NULL,
  payload JSON NOT NULL,
  status ENUM('queued','sent','failed','read') NOT NULL DEFAULT 'queued',
  deduplication_key VARCHAR(190) NOT NULL,
  sent_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notifications_dedupe (deduplication_key),
  KEY idx_notifications_user_status (user_id,status,created_at),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  actor_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(120) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id VARCHAR(80) NULL,
  metadata JSON NULL,
  ip_address VARBINARY(16) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_audit_actor_time (actor_user_id,created_at),
  KEY idx_audit_entity (entity_type,entity_id),
  CONSTRAINT fk_audit_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Community/media tables, password recovery, admin MFA secrets, session storage,
-- booking concurrency strategy, and notification outbox are intentionally
-- deferred to dedicated migrations in later phases.
