<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once INCLUDES_PATH . '/autoload.php';
require_once INCLUDES_PATH . '/Router.php';

$router = new Router();

/*
|--------------------------------------------------------------------------
| Public Announcements (landing)
|--------------------------------------------------------------------------
*/

$router->get('', [AnnouncementController::class, 'publicIndex']);
$router->get('announcements', [AnnouncementController::class, 'publicIndex']);
$router->get('announcements/view/{id}', [AnnouncementController::class, 'publicShow']);
$router->get('announcements/author-photo/{userId}', [AnnouncementController::class, 'serveAuthorPhoto']);
$router->get('announcements/media/{mediaId}', [AnnouncementController::class, 'serveMedia']);
$router->get('announcements/file/{id}/{type}', [AnnouncementController::class, 'serveFile']);

/*
|--------------------------------------------------------------------------
| Authentication
|--------------------------------------------------------------------------
*/

$router->get('login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('login', [AuthController::class, 'login'], ['guest']);
$router->get('logout', [AuthController::class, 'logout'], ['auth']);
$router->get('auth/google', [AuthController::class, 'googleRedirect'], ['guest']);
$router->get('auth/google/callback', [AuthController::class, 'googleCallback'], ['guest']);
$router->get('account/change-password', [AuthController::class, 'showChangePassword'], ['auth']);
$router->post('account/change-password', [AuthController::class, 'updateChangePassword'], ['auth']);
$router->get('invite/{token}', [InviteController::class, 'activate']);

/*
|--------------------------------------------------------------------------
| Notifications (authenticated — role-scoped by user_id)
|--------------------------------------------------------------------------
*/

$router->get(
    'notifications',
    [NotificationController::class, 'index'],
    ['auth']
);

$router->get(
    'notifications/poll',
    [NotificationController::class, 'poll'],
    ['auth']
);

$router->post(
    'notifications/read-all',
    [NotificationController::class, 'markAllRead'],
    ['auth']
);

$router->post(
    'notifications/read/{id}',
    [NotificationController::class, 'markRead'],
    ['auth']
);

/*
|--------------------------------------------------------------------------
| HR Dashboard
|--------------------------------------------------------------------------
*/

$router->get(
    'hr/dashboard',
    [HrDashboardController::class, 'index'],
    ['auth', 'hr']
);

/*
|--------------------------------------------------------------------------
| Employee Management (HR only)
|--------------------------------------------------------------------------
*/

$router->get(
    'hr/employees',
    [EmployeeController::class, 'index'],
    ['auth', 'hr']
);

$router->get(
    'hr/employees/view/{id}',
    [EmployeeController::class, 'show'],
    ['auth', 'hr']
);

$router->get(
    'hr/employees/photo/{id}',
    [EmployeeController::class, 'photo'],
    ['auth', 'hr']
);

$router->get(
    'hr/employees/create',
    [EmployeeController::class, 'create'],
    ['auth', 'hr']
);

$router->post(
    'hr/employees/store',
    [EmployeeController::class, 'store'],
    ['auth', 'hr']
);

$router->post(
    'hr/employees/store-email',
    [EmployeeController::class, 'storeEmail'],
    ['auth', 'hr']
);

$router->post(
    'hr/employees/resend-invitation/{id}',
    [EmployeeController::class, 'resendInvitation'],
    ['auth', 'hr']
);

$router->get(
    'hr/employees/edit/{id}',
    [EmployeeController::class, 'edit'],
    ['auth', 'hr']
);

$router->post(
    'hr/employees/update/{id}',
    [EmployeeController::class, 'update'],
    ['auth', 'hr']
);

$router->get(
    'hr/employees/delete/{id}',
    [EmployeeController::class, 'delete'],
    ['auth', 'hr']
);

$router->post(
    'hr/employees/delete/{id}',
    [EmployeeController::class, 'delete'],
    ['auth', 'hr']
);

$router->get(
    'hr/realtime/employees',
    [RealtimeController::class, 'employees'],
    ['auth', 'hr']
);

$router->get(
    'hr/realtime/requests',
    [RealtimeController::class, 'hrRequests'],
    ['auth', 'hr']
);

/*
|--------------------------------------------------------------------------
| Announcement Management (HR only)
|--------------------------------------------------------------------------
*/

$router->get(
    'hr/announcements',
    [AnnouncementController::class, 'index'],
    ['auth', 'hr']
);

$router->get(
    'hr/announcements/create',
    [AnnouncementController::class, 'create'],
    ['auth', 'hr']
);

$router->post(
    'hr/announcements/store',
    [AnnouncementController::class, 'store'],
    ['auth', 'hr']
);

$router->get(
    'hr/announcements/edit/{id}',
    [AnnouncementController::class, 'edit'],
    ['auth', 'hr']
);

$router->post(
    'hr/announcements/update/{id}',
    [AnnouncementController::class, 'update'],
    ['auth', 'hr']
);

$router->get(
    'hr/announcements/delete/{id}',
    [AnnouncementController::class, 'delete'],
    ['auth', 'hr']
);

/*
|--------------------------------------------------------------------------
| Workspace switch (dual-role accounts)
|--------------------------------------------------------------------------
*/

$router->post(
    'workspace/employee',
    [WorkspaceController::class, 'toEmployee'],
    ['auth']
);

$router->get(
    'workspace/employee',
    [WorkspaceController::class, 'toEmployee'],
    ['auth']
);

$router->post(
    'workspace/admin',
    [WorkspaceController::class, 'toAdmin'],
    ['auth']
);

$router->get(
    'workspace/admin',
    [WorkspaceController::class, 'toAdmin'],
    ['auth']
);

$router->get(
    'hr/requests',
    [HrRequestController::class, 'index'],
    ['auth', 'hr']
);

$router->get(
    'hr/requests/view/{id}',
    [HrRequestController::class, 'show'],
    ['auth', 'hr']
);

$router->post(
    'hr/requests/approve/{id}',
    [HrRequestController::class, 'approve'],
    ['auth', 'hr']
);

$router->post(
    'hr/requests/decline/{id}',
    [HrRequestController::class, 'decline'],
    ['auth', 'hr']
);

$router->post(
    'hr/requests/delete/{id}',
    [HrRequestController::class, 'destroy'],
    ['auth', 'hr']
);

$router->get(
    'hr/requests/attachment/{id}',
    [HrRequestController::class, 'attachment'],
    ['auth', 'hr']
);

/*
|--------------------------------------------------------------------------
| Administrator Management (HR only)
|--------------------------------------------------------------------------
*/

$router->get(
    'hr/administrator',
    [AdministratorController::class, 'index'],
    ['auth', 'hr']
);

$router->get(
    'hr/administrator/hrmo-candidates',
    [AdministratorController::class, 'hrmoCandidates'],
    ['auth', 'hr']
);

$router->post(
    'hr/administrator/admins/store',
    [AdministratorController::class, 'storeAdmin'],
    ['auth', 'hr']
);

$router->post(
    'hr/administrator/admins/update/{id}',
    [AdministratorController::class, 'updateAdmin'],
    ['auth', 'hr']
);

$router->post(
    'hr/administrator/admins/delete/{id}',
    [AdministratorController::class, 'deleteAdmin'],
    ['auth', 'hr']
);

$router->post(
    'hr/administrator/departments/store',
    [AdministratorController::class, 'storeDepartment'],
    ['auth', 'hr']
);

$router->post(
    'hr/administrator/departments/update/{id}',
    [AdministratorController::class, 'updateDepartment'],
    ['auth', 'hr']
);

$router->post(
    'hr/administrator/departments/delete/{id}',
    [AdministratorController::class, 'deleteDepartment'],
    ['auth', 'hr']
);

/*
|--------------------------------------------------------------------------
| Employee Portal
|--------------------------------------------------------------------------
| Note: authentication uses the shared /login and /logout routes.
| Legacy employee/login and employee/logout redirect to those endpoints.
*/

$router->get(
    'employee/login',
    [EmployeeAuthController::class, 'showLogin'],
    ['guest']
);

$router->post(
    'employee/login',
    [EmployeeAuthController::class, 'login'],
    ['guest']
);

$router->get(
    'employee/logout',
    [AuthController::class, 'logout'],
    ['auth']
);

$router->get(
    'employee/dashboard',
    [EmployeeDashboardController::class, 'index'],
    ['auth', 'employee']
);

$router->get(
    'employee/onboarding',
    [EmployeeOnboardingController::class, 'show'],
    ['auth']
);

$router->post(
    'employee/onboarding',
    [EmployeeOnboardingController::class, 'store'],
    ['auth']
);

$router->get(
    'employee/profile',
    [EmployeeProfileController::class, 'index'],
    ['auth', 'employee']
);

$router->post(
    'employee/profile/update',
    [EmployeeProfileController::class, 'update'],
    ['auth', 'employee']
);

$router->post(
    'employee/profile/password',
    [EmployeeProfileController::class, 'updatePassword'],
    ['auth', 'employee']
);

$router->post(
    'employee/profile/photo',
    [EmployeeProfileController::class, 'updatePhoto'],
    ['auth', 'employee']
);

$router->get(
    'employee/profile/photo',
    [EmployeeProfileController::class, 'photo'],
    ['auth', 'employee']
);

$router->get(
    'employee/announcements',
    [EmployeeAnnouncementController::class, 'index'],
    ['auth', 'employee']
);

$router->get(
    'employee/requests',
    [EmployeeRequestPortalController::class, 'index'],
    ['auth', 'employee']
);

$router->post(
    'employee/requests/store',
    [EmployeeRequestPortalController::class, 'store'],
    ['auth', 'employee']
);

$router->get(
    'employee/requests/view/{id}',
    [EmployeeRequestPortalController::class, 'show'],
    ['auth', 'employee']
);

$router->get(
    'employee/requests/attachment/{id}',
    [EmployeeRequestPortalController::class, 'attachment'],
    ['auth', 'employee']
);

$router->get(
    'employee/realtime/requests',
    [RealtimeController::class, 'employeeRequests'],
    ['auth', 'employee']
);

/*
|--------------------------------------------------------------------------
| Dispatch Request
|--------------------------------------------------------------------------
*/

$router->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI']
);
