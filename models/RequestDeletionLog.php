<?php

declare(strict_types=1);

require_once __DIR__ . '/BaseModel.php';

/**
 * Audit trail for administrator request deletions.
 */
class RequestDeletionLog extends BaseModel
{
    /**
     * @param array{
     *   request_id?: int|null,
     *   transaction_number?: string|null,
     *   request_type?: string|null,
     *   employee_id?: int|null,
     *   employee_name?: string|null,
     *   deleted_by_user_id: int,
     *   deleted_by_name?: string|null,
     *   admin_remark?: string|null
     * } $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare('
            INSERT INTO request_deletion_logs (
                request_id,
                transaction_number,
                request_type,
                employee_id,
                employee_name,
                deleted_by_user_id,
                deleted_by_name,
                admin_remark,
                deleted_at
            ) VALUES (
                :request_id,
                :transaction_number,
                :request_type,
                :employee_id,
                :employee_name,
                :deleted_by_user_id,
                :deleted_by_name,
                :admin_remark,
                NOW()
            )
        ');

        $stmt->execute([
            'request_id'         => isset($data['request_id']) ? (int) $data['request_id'] : null,
            'transaction_number' => ($data['transaction_number'] ?? null) !== ''
                ? ($data['transaction_number'] ?? null)
                : null,
            'request_type'       => ($data['request_type'] ?? null) !== ''
                ? ($data['request_type'] ?? null)
                : null,
            'employee_id'        => isset($data['employee_id']) ? (int) $data['employee_id'] : null,
            'employee_name'      => ($data['employee_name'] ?? null) !== ''
                ? ($data['employee_name'] ?? null)
                : null,
            'deleted_by_user_id' => (int) $data['deleted_by_user_id'],
            'deleted_by_name'    => ($data['deleted_by_name'] ?? null) !== ''
                ? ($data['deleted_by_name'] ?? null)
                : null,
            'admin_remark'       => ($data['admin_remark'] ?? null) !== ''
                ? ($data['admin_remark'] ?? null)
                : null,
        ]);

        return (int) $this->db->lastInsertId();
    }

    /**
     * Latest deletion audits for admin review.
     *
     * @return list<array<string, mixed>>
     */
    public function latest(int $limit = 50): array
    {
        $limit = max(1, min(200, $limit));

        try {
            $stmt = $this->db->query('
                SELECT *
                FROM request_deletion_logs
                ORDER BY deleted_at DESC, id DESC
                LIMIT ' . $limit
            );

            return $stmt->fetchAll() ?: [];
        } catch (Exception) {
            return [];
        }
    }
}
