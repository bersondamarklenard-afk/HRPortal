<?php

declare(strict_types=1);

class EmployeeDashboardController extends EmployeePortalController
{
    private const PREVIEW_LIMIT = 4;

    public function index(): void
    {
        $employee = $this->requireEmployeeProfile();
        $employeeId = (int) $employee['id'];

        $requestModel = new EmployeeRequest();
        $announcementModel = new Announcement();

        $recentRequests = $requestModel->getRecentForEmployee($employeeId, self::PREVIEW_LIMIT);
        $pendingCount = $requestModel->countForEmployee($employeeId, REQUEST_STATUS_PENDING);
        $recentAnnouncements = $announcementModel->getRecentAnnouncements(self::PREVIEW_LIMIT);

        $serviceLabel = '—';
        if (!empty($employee['date_hired'])) {
            $serviceLabel = formatServiceLength((string) $employee['date_hired']) ?: '—';
        }

        $this->renderPortal('employee/dashboard', $employee, [
            'pageTitle'           => 'Dashboard',
            'serviceLabel'        => $serviceLabel,
            'pendingCount'        => $pendingCount,
            'recentRequests'      => $recentRequests,
            'recentAnnouncements' => $recentAnnouncements,
            'previewLimit'        => self::PREVIEW_LIMIT,
        ]);
    }
}
