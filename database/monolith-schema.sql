CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','manager','admin') NOT NULL DEFAULT 'student',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_users_email UNIQUE (email),
  CONSTRAINT chk_users_is_active CHECK (is_active IN (0, 1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laboratories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(100) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  CONSTRAINT uq_laboratories_name UNIQUE (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipment (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  asset_code VARCHAR(30) NOT NULL,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(60) NOT NULL,
  description VARCHAR(1000) NOT NULL DEFAULT '',
  lab_id INT UNSIGNED NOT NULL,
  status ENUM('ACTIVE','MAINTENANCE','RETIRED') NOT NULL DEFAULT 'ACTIVE',
  item_condition ENUM('GOOD','FAIR','DAMAGED') NOT NULL DEFAULT 'GOOD',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uq_equipment_asset_code UNIQUE (asset_code),
  CONSTRAINT fk_equipment_lab
    FOREIGN KEY (lab_id) REFERENCES laboratories(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  INDEX idx_equipment_status (status),
  INDEX idx_equipment_category (category),
  INDEX idx_equipment_lab (lab_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reservations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  equipment_id INT UNSIGNED NOT NULL,
  start_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  purpose VARCHAR(500) NOT NULL,
  status ENUM('PENDING','APPROVED','REJECTED','CANCELLED','CHECKED_OUT','RETURNED','OVERDUE')
    NOT NULL DEFAULT 'PENDING',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_by INT UNSIGNED NULL,
  reviewed_at DATETIME NULL,
  CONSTRAINT fk_reservations_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_reservations_equipment
    FOREIGN KEY (equipment_id) REFERENCES equipment(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_reservations_reviewer
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_reservations_dates CHECK (end_at > start_at),
  CONSTRAINT chk_reservations_review CHECK ((reviewed_by IS NULL) = (reviewed_at IS NULL)),
  INDEX idx_reservations_overlap (equipment_id, status, start_at, end_at),
  INDEX idx_reservations_user (user_id, created_at),
  INDEX idx_reservations_status_end (status, end_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE loans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reservation_id INT UNSIGNED NOT NULL,
  checked_out_by INT UNSIGNED NOT NULL,
  checked_out_at DATETIME NOT NULL,
  returned_to INT UNSIGNED NULL,
  returned_at DATETIME NULL,
  return_condition ENUM('GOOD','DAMAGED') NULL,
  notes VARCHAR(500) NULL,
  CONSTRAINT uq_loans_reservation UNIQUE (reservation_id),
  CONSTRAINT fk_loans_reservation
    FOREIGN KEY (reservation_id) REFERENCES reservations(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_loans_checked_out_by
    FOREIGN KEY (checked_out_by) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_loans_returned_to
    FOREIGN KEY (returned_to) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT chk_loans_return_complete CHECK (
    (returned_to IS NULL AND returned_at IS NULL AND return_condition IS NULL)
    OR
    (returned_to IS NOT NULL AND returned_at IS NOT NULL AND return_condition IS NOT NULL)
  ),
  CONSTRAINT chk_loans_return_time CHECK (returned_at IS NULL OR returned_at >= checked_out_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE security_events (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_user_id INT UNSIGNED NULL,
  event_type VARCHAR(40) NOT NULL,
  object_type VARCHAR(30) NULL,
  object_id INT UNSIGNED NULL,
  detail VARCHAR(190) NULL,
  ip VARCHAR(45) NOT NULL,
  outcome ENUM('OK','FAIL','DENIED') NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_security_events_actor
    FOREIGN KEY (actor_user_id) REFERENCES users(id)
    ON DELETE SET NULL ON UPDATE RESTRICT,
  INDEX idx_security_throttle (event_type, outcome, ip, created_at),
  INDEX idx_security_actor (actor_user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS news (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(100) NOT NULL,
  body VARCHAR(300) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS issue_reports (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  equipment_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  message VARCHAR(500) NOT NULL,
  status ENUM('OPEN','RESOLVED') NOT NULL DEFAULT 'OPEN',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_issue_reports_equipment
    FOREIGN KEY (equipment_id) REFERENCES equipment(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_issue_reports_user
    FOREIGN KEY (user_id) REFERENCES users(id)
    ON DELETE RESTRICT ON UPDATE RESTRICT,
  INDEX idx_issue_reports_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
