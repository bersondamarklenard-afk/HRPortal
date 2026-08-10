<?php

declare(strict_types=1);

/**
 * Lightweight realtime sync snapshots (polled by the browser).
 * Efficient fingerprint queries — not full list re-fetch on every tick.
 */
class RealtimeController extends BaseController
{
    /**
     * HR Employee Management sync (completed + pending registrations).
     */
    public function employees(): void
    {
        $snapshot = (new Employee())->getRealtimeSnapshot();
        $this->json([
            'ok'              => true,
            'channel'         => 'hr_employees',
            'version'         => $snapshot['version'],
            'pending_count'   => $snapshot['pending_count'],
            'employee_count'  => $snapshot['employee_count'],
            'latest_employee_id' => $snapshot['latest_employee_id'],
            'latest_completed_at' => $snapshot['latest_completed_at'],
            'ts'              => time(),
        ]);
    }

    /**
     * HR Request Management sync.
     */
    public function hrRequests(): void
    {
        $snapshot = (new EmployeeRequest())->getRealtimeSnapshot(null);
        $this->json([
            'ok'             => true,
            'channel'        => 'hr_requests',
            'version'        => $snapshot['version'],
            'total_count'    => $snapshot['total_count'],
            'pending_count'  => $snapshot['pending_count'],
            'latest_id'      => $snapshot['latest_id'],
            'latest_updated' => $snapshot['latest_updated'],
            'ts'             => time(),
        ]);
    }

    /**
     * Employee portal — own requests sync.
     */
    public function employeeRequests(): void
    {
        $userId = (int) (authUserId() ?? 0);
        $employee = (new Employee())->findByUserId($userId);
        if ($employee === null) {
            $this->json(['ok' => false, 'message' => 'Employee profile not found.'], 403);
        }

        $employeeId = (int) $employee['id'];
        $snapshot = (new EmployeeRequest())->getRealtimeSnapshot($employeeId);

        $this->json([
            'ok'             => true,
            'channel'        => 'employee_requests',
            'version'        => $snapshot['version'],
            'total_count'    => $snapshot['total_count'],
            'pending_count'  => $snapshot['pending_count'],
            'latest_id'      => $snapshot['latest_id'],
            'latest_updated' => $snapshot['latest_updated'],
            'status_sig'     => $snapshot['status_sig'],
            'ts'             => time(),
        ]);
    }
}
