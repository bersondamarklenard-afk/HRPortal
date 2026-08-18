<?php

declare(strict_types=1);

/**
 * Application-wide constants.
 */

// User roles
define('ROLE_HR', 'hr');
define('ROLE_EMPLOYEE', 'employee');

define('ROLES', [
    ROLE_HR       => 'HR Administrator',
    ROLE_EMPLOYEE => 'Employee',
]);

// Official HR mailbox treated as Primary Administrator (non-deletable).
// Override with PRIMARY_ADMIN_EMAIL in .env if needed.
define('PRIMARY_ADMIN_EMAIL', 'lgugea.hrmo@gmail.com');

// Temporary password assigned when HR creates accounts (email/password only).
// Users must change this after first password login. Google OAuth skips this.
define('DEFAULT_ACCOUNT_PASSWORD', '12345678');

// Organization identity for branding (emails, public pages)
define('ORGANIZATION_LOCATION_DEFAULT', 'General Emilio Aguinaldo, Cavite');
define('SYSTEM_DISPLAY_NAME', 'Human Resource Management System');

// Authentication providers (last successful login method)
define('AUTH_PROVIDER_PASSWORD', 'password');
define('AUTH_PROVIDER_GOOGLE', 'google');

// Upload directories (relative to project root)
define('UPLOAD_BASE', 'uploads');
define('UPLOAD_ANNOUNCEMENTS', UPLOAD_BASE . '/announcements');
define('UPLOAD_PDS', UPLOAD_BASE . '/pds');
define('UPLOAD_REQUEST_FORMS', UPLOAD_BASE . '/request_forms');
define('UPLOAD_REQUEST_REVIEWS', UPLOAD_BASE . '/request_reviews');
define('UPLOAD_EMPLOYEE_DOCUMENTS', UPLOAD_BASE . '/employee_documents');
define('UPLOAD_PROFILE_PHOTOS', UPLOAD_BASE . '/profile_photos');

// Allowed MIME types for file uploads (foundation — extend per module)
// Document attachments only (no images/videos)
define('ALLOWED_DOCUMENT_MIMES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/vnd.ms-excel',
    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
    'application/vnd.ms-powerpoint',
    'application/vnd.openxmlformats-officedocument.presentationml.presentation',
    'text/plain',
    'application/zip',
    'application/x-zip-compressed',
]);

// Cover / gallery images only
define('ALLOWED_IMAGE_MIMES', [
    'image/jpeg',
    'image/png',
    'image/webp',
]);

// Media limits per announcement
define('ANNOUNCEMENT_MAX_IMAGES', 10);
define('ANNOUNCEMENT_MAX_ATTACHMENTS', 5);

// Employee request types (extend this map to support additional categories)
define('REQUEST_TYPE_COE', 'certificate_of_employment');
define('REQUEST_TYPE_SERVICE_RECORD', 'service_record');
define('REQUEST_TYPE_LEAVE', 'leave');

define('REQUEST_TYPES', [
    REQUEST_TYPE_COE             => 'Certificate of Employment',
    REQUEST_TYPE_SERVICE_RECORD  => 'Service Record',
    REQUEST_TYPE_LEAVE           => 'Leave Request',
]);

// Employee request statuses
define('REQUEST_STATUS_PENDING', 'pending');
define('REQUEST_STATUS_APPROVED', 'approved');
define('REQUEST_STATUS_DECLINED', 'declined');

define('REQUEST_STATUSES', [
    REQUEST_STATUS_PENDING  => 'Pending',
    REQUEST_STATUS_APPROVED => 'Approved',
    REQUEST_STATUS_DECLINED => 'Declined',
]);

// Leave types for leave requests
define('LEAVE_TYPES', [
    'vacation'    => 'Vacation Leave',
    'sick'        => 'Sick Leave',
    'emergency'   => 'Emergency Leave',
    'maternity'   => 'Maternity Leave',
    'paternity'   => 'Paternity Leave',
    'bereavement' => 'Bereavement Leave',
    'other'       => 'Other',
]);

// Session keys
define('SESSION_USER_ID', 'user_id');
define('SESSION_USER_ROLE', 'user_role');
define('SESSION_CSRF_TOKEN', 'csrf_token');
define('SESSION_FLASH', 'flash_messages');
define('SESSION_MUST_CHANGE_PASSWORD', 'must_change_password');
define('SESSION_MUST_COMPLETE_PROFILE', 'must_complete_profile');
define('SESSION_AUTH_PROVIDER', 'auth_provider');
define('SESSION_GOOGLE_OAUTH_STATE', 'google_oauth_state');
define('SESSION_WORKSPACE', 'workspace');
define('SESSION_CAN_SWITCH_WORKSPACE', 'can_switch_workspace');

// Active UI workspace for dual-role (HR + linked employee) accounts
define('WORKSPACE_ADMIN', 'admin');
define('WORKSPACE_EMPLOYEE', 'employee');

// Employee registration / onboarding methods
define('REGISTRATION_METHOD_SELF', 'self');
define('REGISTRATION_METHOD_HR', 'hr');

// Invitation / activation status
define('INVITATION_STATUS_PENDING', 'pending');
define('INVITATION_STATUS_SENT', 'sent');
define('INVITATION_STATUS_ACTIVATED', 'activated');
define('INVITATION_STATUS_EXPIRED', 'expired');

// In-app notification types (extend for future events)
define('NOTIFICATION_EMPLOYEE_REGISTRATION_COMPLETED', 'employee_registration_completed');
define('NOTIFICATION_NEW_REQUEST', 'new_request');
define('NOTIFICATION_NEW_ANNOUNCEMENT', 'new_announcement');
define('NOTIFICATION_REQUEST_VIEWED', 'request_viewed');
define('NOTIFICATION_REQUEST_APPROVED', 'request_approved');
define('NOTIFICATION_REQUEST_DECLINED', 'request_declined');
define('NOTIFICATION_REQUEST_DELETED', 'request_deleted');
define('NOTIFICATION_ADMIN_ACCESS_GRANTED', 'admin_access_granted');
