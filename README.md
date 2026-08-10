# HR Portal — Project Foundation

A Human Resource Portal built with **PHP, MySQL, HTML, CSS, JavaScript, and Bootstrap 5**.

This repository contains the **project foundation only**. Feature modules (login, dashboards, announcements, etc.) will be developed incrementally.

---

## Quick Start (XAMPP)

1. Copy `.env.example` to `.env` and adjust database credentials:
   ```
   copy .env.example .env
   ```

2. Import the database schema:
   ```
   mysql -u root -p < database/schema.sql
   ```
   Or use phpMyAdmin to import `database/schema.sql`.

3. Open in browser:
   ```
   http://localhost/hrweb
   ```

---

## Folder Structure

```
hrweb/
├── assets/                  # Static front-end files (CSS, JS, images)
│   ├── css/
│   ├── js/
│   └── img/
├── config/                  # Application and database configuration
│   ├── app.php
│   ├── constants.php
│   └── database.php
├── controllers/             # Request handlers (business logic entry points)
│   └── BaseController.php
├── database/                # Database layer and SQL schema
│   ├── Database.php         # PDO connection singleton
│   └── schema.sql           # CREATE TABLE statements
├── includes/                # Bootstrap, helpers, security, session
│   ├── autoload.php
│   ├── bootstrap.php
│   ├── env.php
│   ├── helpers.php
│   ├── security.php
│   └── session.php
├── middleware/              # Request guards (auth, role checks)
│   ├── AuthMiddleware.php
│   └── RoleMiddleware.php
├── models/                  # Data access layer (one class per table/entity)
│   ├── BaseModel.php
│   └── User.php
├── modules/                 # Role-specific feature modules
│   ├── employee/            # Employee-facing features
│   └── hr/                  # HR Administrator features
├── uploads/                 # User-uploaded files (not web-accessible)
│   ├── announcements/
│   ├── pds/
│   ├── request_forms/
│   ├── employee_documents/
│   └── profile_photos/
├── views/                   # HTML templates (PHP)
│   ├── errors/
│   ├── layouts/
│   └── partials/
├── .env.example             # Environment variable template
├── .htaccess                # Apache security rules
└── index.php                # Application entry point
```

### Folder Purposes

| Folder | Purpose |
|--------|---------|
| `config/` | Centralized settings — app name, DB credentials, role constants, upload paths. Keeps configuration out of business logic. |
| `database/` | SQL schema files and the PDO connection class. All database setup lives here. |
| `controllers/` | Handle HTTP requests, call models, return views or JSON. Thin layer — no SQL in controllers. |
| `models/` | Encapsulate database queries using prepared statements. One model per primary entity. |
| `views/` | Presentation templates only — no business logic. Organized by layout, partials, and page views. |
| `middleware/` | Reusable request guards applied before controllers run (authentication, role authorization). |
| `includes/` | Shared bootstrap code, helpers, session management, and security utilities loaded on every request. |
| `assets/` | Public static files served directly by the web server (CSS, JS, images). |
| `uploads/` | Private file storage. Protected by `.htaccess`; files served through authenticated PHP scripts. |
| `modules/employee/` | Employee-role features grouped together (dashboard, PDS, request forms, document repo). |
| `modules/hr/` | HR Administrator features grouped together (dashboard, announcements, employee management). |

---

## User Roles

| Role | Constant | Database Value | Description |
|------|----------|----------------|-------------|
| HR Administrator | `ROLE_HR` | `hr` | Full system access — manage employees, announcements, documents |
| Employee | `ROLE_EMPLOYEE` | `employee` | Self-service access — view announcements, upload/download forms |

Roles are stored in the `users.role` column as an `ENUM('hr', 'employee')`.

---

## File Storage Structure

```
uploads/
├── announcements/           # HR-published announcement attachments
├── pds/                     # Personal Data Sheet files
│   └── {employee_id}/       # Per-employee subdirectory (added when module is built)
├── request_forms/           # Submitted request form files
│   └── {employee_id}/
├── employee_documents/      # General employee document repository
│   └── {employee_id}/
└── profile_photos/          # Employee profile pictures
    └── {employee_id}/
```

### Why this structure?

1. **Separation by document type** — Each module reads/writes to its own folder, preventing cross-contamination and simplifying permission rules.
2. **Per-employee subdirectories** — Employee-specific uploads are isolated under `{employee_id}/`, making backup, deletion, and audit straightforward.
3. **Not web-accessible** — The root `uploads/.htaccess` denies direct HTTP access. Files are served through authenticated PHP download scripts that verify ownership or HR privileges.
4. **Safe filenames** — Uploaded files are stored with randomly generated names (via `generateSafeFilename()`) to prevent path traversal and overwrite attacks.

---

## Security Foundation

| Concern | Implementation | Location |
|---------|---------------|----------|
| Password hashing | `password_hash()` / `password_verify()` | `includes/security.php` |
| SQL injection prevention | PDO prepared statements | `models/`, `database/Database.php` |
| Session authentication | Secure session init, regeneration on login | `includes/session.php` |
| Role-based access | `AuthMiddleware`, `RoleMiddleware` | `middleware/` |
| CSRF protection (prepared) | Token generation and validation helpers | `includes/security.php` |
| File upload validation | MIME type and size checks | `includes/security.php` |
| Output escaping | `e()` helper for HTML | `includes/helpers.php` |
| Directory listing | Disabled via `.htaccess` | Root and `uploads/` |
| Sensitive file access | Blocked via `.htaccess` | Root `.htaccess` |

---

## Documentation

- [Coding Standards](docs/CODING_STANDARDS.md)
- [Development Roadmap](docs/DEVELOPMENT_ROADMAP.md)
- [Database Design](docs/DATABASE_DESIGN.md)

---

## Tech Stack

- **Backend:** PHP 8.1+
- **Database:** MySQL 8.0+ / MariaDB 10.4+
- **Frontend:** HTML5, CSS3, JavaScript, Bootstrap 5.3
- **Server:** Apache (XAMPP)
