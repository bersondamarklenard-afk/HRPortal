<?php

declare(strict_types=1);

class HrDashboardController extends BaseController
{
    private const PREVIEW_LIMIT = 4;

    public function index(): void
    {
        $employee     = new Employee();
        $announcement = new Announcement();
        $department   = new Department();
        $requestModel = new EmployeeRequest();

        $previewLimit = self::PREVIEW_LIMIT;

        $totalEmployees     = $employee->countEmployees();
        $totalDepartments   = $department->countDepartments();
        $totalAnnouncements = $announcement->countAnnouncements();
        $publishedAnnouncements = $announcement->countPublished();
        $pendingRequests    = $requestModel->countPending();

        // Live limited previews from the database (never hardcoded samples)
        $recentEmployees     = $employee->getRecentEmployees($previewLimit);
        $recentAnnouncements = $announcement->getRecentAnnouncements($previewLimit);

        $this->render(
            'hr/dashboard',
            [
                'pageTitle'              => 'Dashboard',
                'totalEmployees'         => $totalEmployees,
                'totalDepartments'       => $totalDepartments,
                'pendingRequests'        => $pendingRequests,
                'totalAnnouncements'     => $totalAnnouncements,
                'recentEmployees'        => $recentEmployees,
                'recentAnnouncements'    => $recentAnnouncements,
                'hasMoreEmployees'       => $totalEmployees > $previewLimit,
                'hasMoreAnnouncements'   => $publishedAnnouncements > $previewLimit,
                'previewLimit'           => $previewLimit,
            ],
            'layouts/admin'
        );
    }
}
