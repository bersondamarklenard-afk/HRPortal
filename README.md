# HR Portal

**Human Resource Management System**  
For the Municipal Human Resource Office

A web-based HR portal for managing employees, announcements, requests, and administrator access in one system. Staff and employees sign in through a shared login, with role-based workspaces for HR administrators and employees.

Built with **PHP**, **MySQL**, **HTML/CSS**, **JavaScript**, and **Bootstrap 5**. Designed for local **XAMPP** development and PHP/MySQL hosting.

> **Important:** This project cannot run on GitHub Pages. GitHub Pages only serves static files and does not execute PHP or provide MySQL. Use GitHub for source control and run the application on a PHP/MySQL environment such as XAMPP or shared hosting.

## Overview

HR Portal is a dual-workspace information system for a municipal Human Resource Management Office (HRMO). It replaces fragmented spreadsheets, email threads, and paper-based HR processes with a centralized workflow for employee records, public and internal announcements, service requests, and administrator management.

Public visitors can browse published announcements. Authenticated HR staff manage people and operations. Employees use a self-service portal for profile updates, announcements, and request submissions.

## Purpose of the System

The system supports the **Municipal Human Resource Office** of **General Emilio Aguinaldo, Cavite** by:

- Maintaining employee records and account access in one place
- Publishing official announcements to the public site and the employee workspace
- Handling employee requests with attachments, review, approval, and audit logging
- Inviting new employees by email and guiding first-time account setup
- Restricting administrative actions through role-based access and a protected primary administrator account

## Target Users

| Role | Who it is for |
|------|----------------|
| HR Administrator | HRMO staff who manage employees, announcements, requests, departments, and other administrators |
| Employee | Municipal employees who view announcements, complete their profile, and submit HR requests |
| Public visitors | Anyone who needs to read published HR announcements without signing in |

## Main Features

- **Public announcements** on the landing page, with attachment and media viewing
- **Shared login** with email/password authentication and optional **Google OAuth 2.0**
- **First-time password change** for accounts created by HR
- **Email invitations** so new employees can activate their account and complete onboarding
- **HR dashboard** with an operations overview
- **Employee management** (create, view, update, deactivate, invite, and review pending accounts)
- **Announcement management** for HR (create, edit, publish, attach files and images)
- **Employee requests** with attachments, HR review, approve/decline, and deletion logging
- **Administrator management** for HRMO accounts and municipal departments
- **Dual-role workspace switch** for users who hold both HR and employee access
- **Employee portal** for dashboard, profile, photo, onboarding, announcements, and requests
- **In-app notifications** with optional email delivery through SMTP
- **Role-based access control**, CSRF protection, and private file storage

## Technologies

- PHP 8.1+ (PDO)
- MySQL 8.0+ / MariaDB 10.4+
- HTML5, CSS3, JavaScript
- Bootstrap 5.3
- Apache (XAMPP) with `.htaccess` routing
- Google OAuth 2.0 (optional sign-in)
- Gmail SMTP (optional invitation and notification email)

## How the System Works

1. HR administrators sign in and register employees. New accounts receive an invitation email (when SMTP is configured) and must complete password setup and profile onboarding.
2. Published announcements appear on the public site and in the employee workspace.
3. Employees submit HR requests with optional attachments. HR reviews, approves, or declines items in a dedicated queue.
4. Users with both roles can switch between the HR workspace and the employee workspace without creating a second account.
5. Uploaded documents, profile photos, and request files are stored privately under `uploads/` and are served only through authenticated PHP routes.

## Main Modules and Pages

| Area | Path | Description |
|------|------|-------------|
| Public announcements | `/` and `/announcements` | Landing page and announcement list/detail |
| Login | `/login` | Email/password and Google sign-in |
| HR dashboard | `/hr/dashboard` | Administrator overview |
| Employees | `/hr/employees` | Employee records, invitations, and pending accounts |
| Announcements (HR) | `/hr/announcements` | Create, edit, and publish announcements |
| Requests (HR) | `/hr/requests` | Review, approve, decline, and manage employee requests |
| Administrator | `/hr/administrator` | HR accounts and department management |
| Employee dashboard | `/employee/dashboard` | Employee workspace home |
| Profile | `/employee/profile` | Personal and employment details, photo, and password |
| Onboarding | `/employee/onboarding` | First-time profile completion |
| Employee announcements | `/employee/announcements` | Internal announcement feed |
| Employee requests | `/employee/requests` | Submit and track HR requests |

## Project Structure

```
hrweb/
├── assets/                  # Public CSS, JavaScript, and images
├── config/                  # App, database, mail, Google OAuth, and constants
├── controllers/             # Request handlers
├── database/
│   ├── Database.php         # PDO connection
│   ├── schema.sql           # Full schema
│   ├── migrations/          # Incremental SQL/PHP migrations
│   └── seeders/             # Local administrator seeder
├── docs/                    # Coding standards, database design, roadmap
├── includes/                # Bootstrap, helpers, security, mail, OAuth
├── middleware/              # Auth and role guards
├── models/                  # Data access layer
├── modules/                 # Role module notes
├── storage/logs/            # Application logs (not committed)
├── tools/                   # Local maintenance scripts
├── uploads/                 # Private user files (not committed)
├── views/                   # Layouts, pages, and partials
├── .env.example             # Environment variable template
├── .htaccess                # Apache routing and file protection
├── index.php                # Front controller
└── README.md
```

## Requirements

- XAMPP (PHP 8.1+ and MySQL 8.0+ / MariaDB 10.4+)
- Web browser (Chrome, Firefox, or Edge)
- Optional: Google Cloud OAuth 2.0 client for Google sign-in
- Optional: Gmail App Password for SMTP invitations and notifications

## Installation

1. **Copy the project to the XAMPP `htdocs` folder:**

   ```
   C:\xampp\htdocs\hrweb\
   ```

   The default site URL is `http://localhost/hrweb`. If you use a different folder name, update `APP_URL` in `.env` and the Google OAuth redirect URI.

2. **Start Apache and MySQL** in the XAMPP Control Panel.

3. **Create the local environment file:**

   ```bash
   copy .env.example .env
   ```

4. **Create the database and import the schema.**

   In phpMyAdmin (`http://localhost/phpmyadmin`) or the MySQL client, import `database/schema.sql`. This creates the `hr_portal` database and required tables.

   Default XAMPP database settings:

   - Host: `127.0.0.1`
   - Port: `3306`
   - User: `root`
   - Password: *(empty)*
   - Database: `hr_portal`

5. **Seed a local HR administrator** (optional, for first login):

   ```bash
   php database/seeders/AdminSeeder.php
   ```

6. **Optional:** Configure Google OAuth in `.env` (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`). Add this authorized redirect URI in Google Cloud Console:

   ```
   http://localhost/hrweb/auth/google/callback
   ```

7. **Optional:** Configure SMTP in `.env` if you want invitation and notification emails to send. Use a Gmail App Password, not a normal Gmail password.

## How to Run Locally

1. Confirm Apache and MySQL are running.
2. Open:

   ```
   http://localhost/hrweb/
   ```

3. Public announcements are available without signing in.
4. Open `http://localhost/hrweb/login` to sign in as HR or as an employee.

After HR creates an email/password account, the user must set a new password on first login and complete profile onboarding before using the employee workspace.

## Required Configuration

Copy `.env.example` to `.env` and set the values for your environment. Do **not** commit `.env`.

| Variable | Purpose |
|----------|---------|
| `APP_NAME` | Application display name |
| `APP_ENV` | `development` or `production` |
| `APP_URL` | Public base URL (for example `http://localhost/hrweb`) |
| `APP_DEBUG` | Enable detailed errors locally; set `false` in production |
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL connection |
| `SESSION_LIFETIME`, `SESSION_NAME` | Session settings |
| `UPLOAD_MAX_SIZE` | Maximum upload size in bytes |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Optional Google sign-in |
| `ORGANIZATION_NAME`, `ORGANIZATION_LOCATION` | Branding used in emails and public pages |
| `PRIMARY_ADMIN_EMAIL` | Protected HR administrator mailbox (cannot be deleted) |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME` | Optional SMTP delivery |

A temporary first-login password is defined in `config/constants.php` as `DEFAULT_ACCOUNT_PASSWORD`. Change it for any deployment and require users to replace it after first sign-in.

## Database Setup

1. Import `database/schema.sql` to create `hr_portal` and all tables.
2. If you are upgrading an existing local database, run newer files in `database/migrations/` in numeric order (for example `php database/migrations/run_020_cleanup_test_request_data.php`).
3. Run `database/seeders/AdminSeeder.php` only on a local or empty database. Do not seed production with demo accounts.

The schema file contains table definitions only. It does not include real employee records.

## Configuration Notes

- **Do not commit** `.env`. It holds database, OAuth, and SMTP secrets.
- Keep `GOOGLE_REDIRECT_URI` identical in `.env` and Google Cloud Console.
- Uploaded files under `uploads/` and logs under `storage/logs/` are excluded from Git.
- `uploads/` is blocked from direct HTTP access by `.htaccess`. Files are served through authenticated PHP scripts.
- This application requires PHP and MySQL. It will not run as a static GitHub Pages site.

## Security Notes

- Passwords are stored with PHP `password_hash()` / `password_verify()`.
- Database access uses PDO prepared statements.
- Forms use CSRF tokens. Sessions are regenerated on login.
- Uploads are validated by MIME type and size.
- Environment files and internal directories are blocked from direct web access.
- Real employee records, personal documents, and credentials must stay out of the public repository.
- Rotate any OAuth client secret or SMTP app password that was previously stored in a local `.env` file before sharing or deploying the project.

## Credits

Developed by **Mark Lenard Bersonda** ([bersondamarklenard-afk](https://github.com/bersondamarklenard-afk)) as an HR information system for the **Municipal Human Resource Office** of **General Emilio Aguinaldo, Cavite**.

## License

This project is provided as a portfolio and organizational system. Customize it for your own office as needed.
