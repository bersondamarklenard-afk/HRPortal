# Development Roadmap

Exact order for building HR Portal modules. Each phase builds on the previous one. Do not skip steps — later modules depend on earlier foundations.

---

## Phase 1 — Authentication

**Goal:** Users can log in, log out, and sessions are managed securely.

| Step | Task | Key Files |
|------|------|-----------|
| 1.1 | Create login page (view + form) | `views/auth/login.php` |
| 1.2 | Build `AuthController` (login, logout, session) | `controllers/AuthController.php` |
| 1.3 | Implement login validation and `password_verify()` | Uses `models/User.php` |
| 1.4 | Add CSRF token to login form | Uses `csrfToken()`, `validateCsrfToken()` |
| 1.5 | Redirect by role after login (HR → HR dashboard, Employee → Employee dashboard) | `middleware/RoleMiddleware.php` |
| 1.6 | Create logout handler with session destruction | `destroySession()` |
| 1.7 | Seed initial HR admin account | `database/seeds/admin_user.sql` |

**Depends on:** Project foundation (complete)

---

## Phase 2 — Layout & Navigation

**Goal:** Role-aware navigation and page structure for all subsequent modules.

| Step | Task | Key Files |
|------|------|-----------|
| 2.1 | Update header with role-based nav links | `views/partials/header.php` |
| 2.2 | Create HR layout sidebar | `views/layouts/hr.php` |
| 2.3 | Create Employee layout sidebar | `views/layouts/employee.php` |
| 2.4 | Add breadcrumb component | `views/partials/breadcrumbs.php` |

**Depends on:** Phase 1

---

## Phase 3 — HR Dashboard

**Goal:** HR administrators see a summary overview after login.

| Step | Task | Key Files |
|------|------|-----------|
| 3.1 | Create `HrDashboardController` | `modules/hr/controllers/HrDashboardController.php` |
| 3.2 | Build dashboard view with placeholder stat cards | `modules/hr/views/dashboard.php` |
| 3.3 | Protect route with `RoleMiddleware::requireHr()` | Route registration |

**Depends on:** Phases 1, 2

---

## Phase 4 — Employee Dashboard

**Goal:** Employees see a personalized overview after login.

| Step | Task | Key Files |
|------|------|-----------|
| 4.1 | Create `EmployeeDashboardController` | `modules/employee/controllers/EmployeeDashboardController.php` |
| 4.2 | Build dashboard view (welcome, quick links) | `modules/employee/views/dashboard.php` |
| 4.3 | Protect route with `RoleMiddleware::requireEmployee()` | Route registration |

**Depends on:** Phases 1, 2

---

## Phase 5 — Employee Management (HR)

**Goal:** HR can create, view, edit, and deactivate employee accounts.

| Step | Task | Key Files |
|------|------|-----------|
| 5.1 | Create `Employee` model with CRUD methods | `models/Employee.php` |
| 5.2 | Build employee list page with search/filter | `modules/hr/views/employees/index.php` |
| 5.3 | Build create employee form (creates user + employee record) | `modules/hr/views/employees/create.php` |
| 5.4 | Build edit employee form | `modules/hr/views/employees/edit.php` |
| 5.5 | Implement activate/deactivate toggle | `modules/hr/controllers/EmployeeController.php` |
| 5.6 | Profile photo upload | Uses `uploads/profile_photos/` |

**Depends on:** Phases 1, 2, 3

---

## Phase 6 — Announcement Management

**Goal:** HR publishes announcements; employees view them.

| Step | Task | Key Files |
|------|------|-----------|
| 6.1 | Create database tables (`announcements`, `announcement_attachments`) | `database/migrations/` |
| 6.2 | Create `Announcement` model | `models/Announcement.php` |
| 6.3 | HR: create, edit, publish, delete announcements | `modules/hr/controllers/AnnouncementController.php` |
| 6.4 | HR: attach files to announcements | Uses `uploads/announcements/` |
| 6.5 | Employee: view published announcements list and detail | `modules/employee/views/announcements/` |
| 6.6 | Show announcements on both dashboards | Update dashboard views |

**Depends on:** Phases 3, 4, 5

---

## Phase 7 — Personal Data Sheet (PDS)

**Goal:** HR provides PDS templates; employees download, fill, and upload.

| Step | Task | Key Files |
|------|------|-----------|
| 7.1 | Create database tables (`pds_submissions`, `pds_versions`) | `database/migrations/` |
| 7.2 | HR: upload/manage PDS template files | `modules/hr/controllers/PdsController.php` |
| 7.3 | Employee: download current PDS template | Download handler with auth check |
| 7.4 | Employee: upload completed PDS | Uses `uploads/pds/{employee_id}/` |
| 7.5 | HR: review submitted PDS files | `modules/hr/views/pds/index.php` |

**Depends on:** Phases 5, 6

---

## Phase 8 — Request Forms

**Goal:** HR manages form templates; employees download, fill, and submit.

| Step | Task | Key Files |
|------|------|-----------|
| 8.1 | Create database tables (`request_form_templates`, `request_form_submissions`) | `database/migrations/` |
| 8.2 | HR: upload/manage request form templates | `modules/hr/controllers/RequestFormController.php` |
| 8.3 | Employee: browse available forms and download | `modules/employee/views/request-forms/` |
| 8.4 | Employee: upload completed forms | Uses `uploads/request_forms/{employee_id}/` |
| 8.5 | HR: review submissions | `modules/hr/views/request-forms/index.php` |

**Depends on:** Phase 7

---

## Phase 9 — Employee Document Repository

**Goal:** Centralized document storage per employee with HR management.

| Step | Task | Key Files |
|------|------|-----------|
| 9.1 | Create database tables (`employee_documents`, `document_categories`) | `database/migrations/` |
| 9.2 | HR: upload documents to employee profiles | `modules/hr/controllers/DocumentController.php` |
| 9.3 | HR: categorize and manage documents | Uses `uploads/employee_documents/{employee_id}/` |
| 9.4 | Employee: view and download own documents | `modules/employee/views/documents/` |
| 9.5 | Secure download handler (auth + ownership check) | Shared download controller |

**Depends on:** Phase 8

---

## Phase 10 — Email Notifications

**Goal:** Automated email alerts for key events.

| Step | Task | Key Files |
|------|------|-----------|
| 10.1 | Create database tables (`notification_templates`, `notification_logs`) | `database/migrations/` |
| 10.2 | Build email service wrapper (PHPMailer or native `mail()`) | `includes/MailService.php` |
| 10.3 | Create notification templates (new announcement, form submitted, PDS uploaded) | `models/NotificationTemplate.php` |
| 10.4 | Trigger emails on key events (hook into existing controllers) | Event hooks in controllers |
| 10.5 | HR: view notification log | `modules/hr/views/notifications/log.php` |

**Depends on:** Phases 6, 7, 8, 9

---

## Summary Timeline

```
Phase 1  → Authentication
Phase 2  → Layout & Navigation
Phase 3  → HR Dashboard
Phase 4  → Employee Dashboard
Phase 5  → Employee Management
Phase 6  → Announcements
Phase 7  → Personal Data Sheet
Phase 8  → Request Forms
Phase 9  → Document Repository
Phase 10 → Email Notifications
```

Each phase should be fully tested before moving to the next. Commit after each completed phase.
