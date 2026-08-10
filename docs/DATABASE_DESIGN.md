# Database Design

Foundation schema for the HR Portal. Feature-specific tables (announcements, documents, request forms) will be added when their modules are developed.

---

## Entity Relationship Diagram

```
┌─────────────────┐       ┌──────────────────────┐
│     users       │       │ password_reset_tokens│
├─────────────────┤       ├──────────────────────┤
│ id (PK)         │──┐    │ id (PK)              │
│ email (UQ)      │  │    │ user_id (FK)         │──┐
│ password_hash   │  │    │ token_hash           │  │
│ role            │  │    │ expires_at           │  │
│ is_active       │  │    │ used_at              │  │
│ email_verified  │  │    │ created_at           │  │
│ last_login_at   │  │    └──────────────────────┘  │
│ created_at      │  │                              │
│ updated_at      │  │    ┌──────────────────────┐  │
└─────────────────┘  │    │     audit_logs       │  │
         │           │    ├──────────────────────┤  │
         │           └───>│ user_id (FK, NULL)   │<─┘
         │                │ action               │
         │                │ entity_type          │
         │                │ entity_id            │
         │                │ ip_address           │
         │                │ user_agent           │
         │                │ metadata (JSON)      │
         │                │ created_at           │
         │                └──────────────────────┘
         │
         │ 1:1
         ▼
┌─────────────────┐
│   employees     │
├─────────────────┤
│ id (PK)         │
│ user_id (FK,UQ) │
│ employee_number │
│ first_name      │
│ middle_name     │
│ last_name       │
│ department      │
│ position        │
│ date_hired      │
│ profile_photo   │
│ created_at      │
│ updated_at      │
└─────────────────┘
```

---

## Tables

### `users`

Core authentication table for both HR and Employee accounts.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Unique user identifier |
| `email` | VARCHAR(255) | NOT NULL, UNIQUE | Login email address |
| `password_hash` | VARCHAR(255) | NOT NULL | Bcrypt hash via `password_hash()` |
| `role` | ENUM('hr','employee') | NOT NULL, DEFAULT 'employee' | User role for RBAC |
| `is_active` | TINYINT(1) | NOT NULL, DEFAULT 1 | Account enabled/disabled flag |
| `email_verified_at` | DATETIME | NULL | When email was verified (future use) |
| `last_login_at` | DATETIME | NULL | Last successful login timestamp |
| `created_at` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Record creation time |
| `updated_at` | DATETIME | NOT NULL, ON UPDATE CURRENT_TIMESTAMP | Last modification time |

**Indexes:** `uq_users_email`, `idx_users_role`, `idx_users_is_active`

---

### `employees`

Extended profile for users with the `employee` role. HR users exist only in `users`.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Unique employee record identifier |
| `user_id` | INT UNSIGNED | NOT NULL, UNIQUE, FK → users.id | Linked user account |
| `employee_number` | VARCHAR(50) | NOT NULL, UNIQUE | Company-assigned employee ID |
| `first_name` | VARCHAR(100) | NOT NULL | Given name |
| `middle_name` | VARCHAR(100) | NULL | Middle name |
| `last_name` | VARCHAR(100) | NOT NULL | Family name |
| `department` | VARCHAR(100) | NULL | Department assignment |
| `position` | VARCHAR(100) | NULL | Job title |
| `date_hired` | DATE | NULL | Employment start date |
| `profile_photo` | VARCHAR(255) | NULL | Relative path to profile photo |
| `created_at` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Record creation time |
| `updated_at` | DATETIME | NOT NULL, ON UPDATE CURRENT_TIMESTAMP | Last modification time |

**Foreign key:** `fk_employees_user_id` → `users(id)` ON DELETE CASCADE

---

### `password_reset_tokens`

Foundation for future password recovery functionality.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | INT UNSIGNED | PK, AUTO_INCREMENT | Token record identifier |
| `user_id` | INT UNSIGNED | NOT NULL, FK → users.id | User requesting reset |
| `token_hash` | VARCHAR(255) | NOT NULL | Hashed reset token |
| `expires_at` | DATETIME | NOT NULL | Token expiration time |
| `used_at` | DATETIME | NULL | When token was consumed |
| `created_at` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Token creation time |

**Foreign key:** `fk_password_reset_user_id` → `users(id)` ON DELETE CASCADE

---

### `audit_logs`

Security and activity tracking for accountability.

| Column | Type | Constraints | Description |
|--------|------|-------------|-------------|
| `id` | BIGINT UNSIGNED | PK, AUTO_INCREMENT | Log entry identifier |
| `user_id` | INT UNSIGNED | NULL, FK → users.id | Acting user (NULL for system actions) |
| `action` | VARCHAR(100) | NOT NULL | Action identifier (e.g., `login`, `upload_pds`) |
| `entity_type` | VARCHAR(100) | NULL | Affected entity type (e.g., `employee`) |
| `entity_id` | INT UNSIGNED | NULL | Affected entity primary key |
| `ip_address` | VARCHAR(45) | NULL | Client IP (supports IPv6) |
| `user_agent` | VARCHAR(512) | NULL | Browser/client user agent |
| `metadata` | JSON | NULL | Additional context data |
| `created_at` | DATETIME | NOT NULL, DEFAULT CURRENT_TIMESTAMP | Event timestamp |

**Foreign key:** `fk_audit_logs_user_id` → `users(id)` ON DELETE SET NULL

---

## Relationships

| Parent | Child | Type | On Delete |
|--------|-------|------|-----------|
| `users` | `employees` | One-to-One | CASCADE |
| `users` | `password_reset_tokens` | One-to-Many | CASCADE |
| `users` | `audit_logs` | One-to-Many | SET NULL |

---

## Future Tables (not in foundation)

These will be added when their modules are developed:

| Module | Planned Tables |
|--------|---------------|
| Announcements | `announcements`, `announcement_attachments` |
| Employee Documents | `employee_documents`, `document_categories` |
| Request Forms | `request_form_templates`, `request_form_submissions` |
| PDS | `pds_submissions`, `pds_versions` |
| Email Notifications | `notification_templates`, `notification_logs` |

---

## Setup

Import the schema:

```bash
mysql -u root -p < database/schema.sql
```

Or via phpMyAdmin: Import → select `database/schema.sql` → Execute.
