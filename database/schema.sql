-- ============================================================
-- HR Portal — Database Schema (Foundation)
-- MySQL 8.0+ / MariaDB 10.4+
-- ============================================================

CREATE DATABASE IF NOT EXISTS hr_portal
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE hr_portal;

-- ------------------------------------------------------------
-- users
-- Core authentication table. Supports HR and Employee roles.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email           VARCHAR(255) NOT NULL,
    google_id       VARCHAR(64) NULL DEFAULT NULL,
    name            VARCHAR(100) NULL DEFAULT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    auth_provider   VARCHAR(20) NULL DEFAULT NULL,
    role            ENUM('hr', 'employee') NOT NULL DEFAULT 'employee',
    is_active       TINYINT(1) NOT NULL DEFAULT 1,
    email_verified_at DATETIME NULL DEFAULT NULL,
    password_changed_at DATETIME NULL DEFAULT NULL,
    first_login_completed_at DATETIME NULL DEFAULT NULL,
    last_login_at   DATETIME NULL DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_google_id (google_id),
    INDEX idx_users_role (role),
    INDEX idx_users_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- employees
-- Extended profile for users with the 'employee' role.
-- HR users exist only in the users table.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS employees (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id         INT UNSIGNED NOT NULL,
    employee_number VARCHAR(50) NOT NULL,
    first_name      VARCHAR(100) NOT NULL,
    middle_name     VARCHAR(100) NULL DEFAULT NULL,
    last_name       VARCHAR(100) NOT NULL,
    department      VARCHAR(100) NULL DEFAULT NULL,
    position        VARCHAR(100) NULL DEFAULT NULL,
    contact_number  VARCHAR(40) NULL DEFAULT NULL,
    address         VARCHAR(500) NULL DEFAULT NULL,
    employment_status   ENUM('Permanent','Casual','Job Order','Contractual') DEFAULT 'Permanent',
    date_hired      DATE NULL DEFAULT NULL,
    profile_photo   VARCHAR(255) NULL DEFAULT NULL,
    registration_method VARCHAR(20) NOT NULL DEFAULT 'hr',
    profile_completed_at DATETIME NULL DEFAULT NULL,
    invite_token_hash VARCHAR(64) NULL DEFAULT NULL,
    invite_token_expires_at DATETIME NULL DEFAULT NULL,
    invitation_status VARCHAR(32) NOT NULL DEFAULT 'pending',
    invitation_sent_at DATETIME NULL DEFAULT NULL,
    invitation_activated_at DATETIME NULL DEFAULT NULL,
    invitation_last_error VARCHAR(500) NULL DEFAULT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_employees_user_id (user_id),
    UNIQUE KEY uq_employees_employee_number (employee_number),
    INDEX idx_employees_department (department),
    INDEX idx_employees_last_name (last_name),

    CONSTRAINT fk_employees_user_id
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- password_reset_tokens (foundation for future password recovery)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NOT NULL,
    token_hash  VARCHAR(255) NOT NULL,
    expires_at  DATETIME NOT NULL,
    used_at     DATETIME NULL DEFAULT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_password_reset_user_id (user_id),
    INDEX idx_password_reset_expires_at (expires_at),

    CONSTRAINT fk_password_reset_user_id
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- audit_logs (foundation for security and activity tracking)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_logs (
    id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED NULL DEFAULT NULL,
    action      VARCHAR(100) NOT NULL,
    entity_type VARCHAR(100) NULL DEFAULT NULL,
    entity_id   INT UNSIGNED NULL DEFAULT NULL,
    ip_address  VARCHAR(45) NULL DEFAULT NULL,
    user_agent  VARCHAR(512) NULL DEFAULT NULL,
    metadata    JSON NULL DEFAULT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_audit_logs_user_id (user_id),
    INDEX idx_audit_logs_action (action),
    INDEX idx_audit_logs_created_at (created_at),

    CONSTRAINT fk_audit_logs_user_id
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- departments
-- Organizational units available for employee assignment.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS departments (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    code        VARCHAR(20) NULL DEFAULT NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_departments_name (name),
    INDEX idx_departments_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- employee_requests
-- Certificate, service record, leave, and future request types.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS employee_requests (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    transaction_number VARCHAR(32) NOT NULL,
    employee_id      INT UNSIGNED NOT NULL,
    submitted_by_user_id INT UNSIGNED NULL DEFAULT NULL,
    hr_queue_visible TINYINT(1) NOT NULL DEFAULT 1,
    request_type     VARCHAR(50) NOT NULL,
    status           ENUM('pending', 'approved', 'declined') NOT NULL DEFAULT 'pending',
    reason           TEXT NULL DEFAULT NULL,
    leave_type       VARCHAR(50) NULL DEFAULT NULL,
    leave_start_date DATE NULL DEFAULT NULL,
    leave_end_date   DATE NULL DEFAULT NULL,
    leave_days       DECIMAL(5,1) NULL DEFAULT NULL,
    attachment_path  VARCHAR(255) NULL DEFAULT NULL,
    attachment_name  VARCHAR(255) NULL DEFAULT NULL,
    review_attachment_path  VARCHAR(255) NULL DEFAULT NULL,
    review_attachment_name  VARCHAR(255) NULL DEFAULT NULL,
    reviewed_by      INT UNSIGNED NULL DEFAULT NULL,
    reviewed_at      DATETIME NULL DEFAULT NULL,
    decline_reason   TEXT NULL DEFAULT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_employee_requests_transaction_number (transaction_number),
    INDEX idx_employee_requests_employee (employee_id),
    INDEX idx_employee_requests_type (request_type),
    INDEX idx_employee_requests_status (status),
    INDEX idx_employee_requests_created (created_at),

    CONSTRAINT fk_employee_requests_employee
        FOREIGN KEY (employee_id) REFERENCES employees (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,

    CONSTRAINT fk_employee_requests_reviewer
        FOREIGN KEY (reviewed_by) REFERENCES users (id)
        ON DELETE SET NULL
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- announcements
-- Public notices managed by HR administrators.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcements (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id          INT UNSIGNED NOT NULL,
    title            VARCHAR(255) NOT NULL,
    content          TEXT NOT NULL,
    image_path       VARCHAR(255) NULL DEFAULT NULL,
    attachment_path  VARCHAR(255) NULL DEFAULT NULL,
    attachment_name  VARCHAR(255) NULL DEFAULT NULL,
    is_published     TINYINT(1) NOT NULL DEFAULT 0,
    is_important     TINYINT(1) NOT NULL DEFAULT 0,
    published_at     DATETIME NULL DEFAULT NULL,
    expires_at       DATETIME NULL DEFAULT NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    INDEX idx_announcements_published (is_published, published_at),
    INDEX idx_announcements_user_id (user_id),
    INDEX idx_announcements_important (is_important),
    INDEX idx_announcements_expires (expires_at),

    CONSTRAINT fk_announcements_user_id
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- announcement_media
-- Multiple images and document attachments per announcement.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS announcement_media (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    announcement_id  INT UNSIGNED NOT NULL,
    media_type       ENUM('image', 'attachment') NOT NULL,
    file_path        VARCHAR(255) NOT NULL,
    file_name        VARCHAR(255) NULL DEFAULT NULL,
    mime_type        VARCHAR(120) NULL DEFAULT NULL,
    file_size        INT UNSIGNED NULL DEFAULT NULL,
    sort_order       INT UNSIGNED NOT NULL DEFAULT 0,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_announcement_media_announcement (announcement_id),
    INDEX idx_announcement_media_type (announcement_id, media_type, sort_order),

    CONSTRAINT fk_announcement_media_announcement
        FOREIGN KEY (announcement_id) REFERENCES announcements (id)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
