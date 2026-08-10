# Coding Standards

Consistent naming and structure keep the HR Portal maintainable as it grows.

---

## PHP Files

| Type | Convention | Example |
|------|-----------|---------|
| Class files | PascalCase, one class per file | `User.php`, `AuthController.php` |
| Include/helper files | snake_case or descriptive lowercase | `bootstrap.php`, `helpers.php` |
| Config files | lowercase | `app.php`, `database.php` |
| View files | lowercase with hyphens or underscores | `employee-list.php`, `login.php` |

**Rules:**
- Always start files with `<?php declare(strict_types=1);`
- One class per file; filename must match class name
- Controllers end with `Controller` (e.g., `AnnouncementController.php`)
- Models are singular nouns (e.g., `User.php`, `Employee.php`)
- Middleware ends with `Middleware` (e.g., `AuthMiddleware.php`)

---

## Functions

| Type | Convention | Example |
|------|-----------|---------|
| Global helpers | snake_case | `hash_password()`, `csrf_token()` |
| Class methods | camelCase | `findByEmail()`, `updateLastLogin()` |
| Private methods | camelCase with leading context | `validateInput()`, `buildQuery()` |

**Rules:**
- Use verb-noun pattern: `getUser()`, `createEmployee()`, `deleteAnnouncement()`
- Boolean functions use `is`, `has`, or `can` prefix: `isAuthenticated()`, `hasRole()`, `canUpload()`
- Avoid abbreviations except well-known ones (`id`, `url`, `db`)

---

## Database

| Element | Convention | Example |
|---------|-----------|---------|
| Table names | snake_case, plural | `users`, `employees`, `audit_logs` |
| Column names | snake_case | `first_name`, `password_hash`, `created_at` |
| Primary keys | `id` | `id INT UNSIGNED AUTO_INCREMENT` |
| Foreign keys | `{table_singular}_id` | `user_id`, `employee_id` |
| Index names | `idx_{table}_{column}` | `idx_users_role` |
| Unique keys | `uq_{table}_{column}` | `uq_users_email` |
| Foreign key constraints | `fk_{table}_{column}` | `fk_employees_user_id` |
| Timestamps | `created_at`, `updated_at` | Always use `DATETIME` with defaults |
| Boolean flags | `is_{adjective}` | `is_active` |

**Rules:**
- Use `utf8mb4_unicode_ci` for all tables
- Use `InnoDB` engine for foreign key support
- Never store plain-text passwords — always `password_hash`
- Use `ENUM` sparingly; acceptable for fixed role lists (`hr`, `employee`)

---

## Variables

| Scope | Convention | Example |
|-------|-----------|---------|
| Local variables | camelCase | `$employeeId`, `$pageTitle` |
| Constants | UPPER_SNAKE_CASE | `ROLE_HR`, `UPLOAD_MAX_SIZE` |
| Config array keys | snake_case | `'database'`, `'charset'` |
| Superglobals | As-is | `$_SESSION`, `$_POST`, `$_FILES` |

**Rules:**
- Use descriptive names: `$employeeList` not `$data`
- Prefix booleans with `is`, `has`, `can`: `$isActive`, `$hasPermission`
- Avoid single-letter variables except in short loops (`$i`, `$j`)

---

## CSS

| Element | Convention | Example |
|---------|-----------|---------|
| Classes | kebab-case with BEM-like prefixes | `.page-header`, `.card-title` |
| IDs | kebab-case, use sparingly | `#main-nav` |
| Custom properties | `--hr-{property}` | `--hr-primary`, `--hr-body-bg` |
| Component prefixes | Module or component name | `.hr-dashboard`, `.announcement-card` |

**Rules:**
- Prefer Bootstrap utility classes over custom CSS when possible
- Scope custom styles in `assets/css/app.css` or module-specific stylesheets
- Avoid `!important` unless overriding third-party libraries
- Use rem/em for typography; px for borders and shadows

---

## JavaScript

| Element | Convention | Example |
|---------|-----------|---------|
| Files | kebab-case or camelCase | `app.js`, `employeeForm.js` |
| Variables | camelCase | `const formData`, `let isSubmitting` |
| Functions | camelCase, verb prefix | `submitForm()`, `validateEmail()` |
| Constants | UPPER_SNAKE_CASE | `const MAX_FILE_SIZE = 5242880` |
| DOM IDs/classes | kebab-case (match HTML) | `#login-form`, `.btn-submit` |
| Event handlers | `handle` prefix or `on` prefix | `handleFormSubmit()`, `onFileSelect()` |

**Rules:**
- Use `const` by default; `let` when reassignment is needed
- Never use `var`
- Wrap module code in IIFE or use ES modules when complexity grows
- Always validate on the server — client-side validation is UX only

---

## General Principles

1. **Separation of concerns** — Controllers handle requests, models handle data, views handle presentation.
2. **No business logic in views** — Views receive pre-processed data only.
3. **Prepared statements everywhere** — Never interpolate user input into SQL strings.
4. **Escape on output** — Use `e()` for all user-generated content in HTML.
5. **Validate on input** — Sanitize and validate all `$_POST`, `$_GET`, and `$_FILES` data in controllers.
