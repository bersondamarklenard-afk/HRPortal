<?php

declare(strict_types=1);

/**
 * Employee Portal — published announcements (read-only).
 */
class EmployeeAnnouncementController extends EmployeePortalController
{
    public function index(): void
    {
        $employee = $this->requireEmployeeProfile();
        $filter = (new Announcement())->normalizePublicFilter((string) ($_GET['filter'] ?? 'relevant'));
        $announcements = (new Announcement())->getPublishedByFilter($filter);

        $viewData = [
            'announcements' => $announcements,
            'filter'        => $filter,
        ];

        if (isset($_GET['partial']) && (string) $_GET['partial'] === '1') {
            view('employee/announcements/list', $viewData);
            return;
        }

        $this->renderPortal('employee/announcements/index', $employee, array_merge($viewData, [
            'pageTitle' => 'Announcements',
        ]));
    }
}
