<?php

declare(strict_types=1);

/**
 * Organizational departments for the HR portal.
 */
class Department extends BaseModel
{
    /**
     * Total departments stored in the database (efficient count-only query).
     */
    public function countDepartments(): int
    {
        try {
            $stmt = $this->db->query('
                SELECT COUNT(*) AS total
                FROM departments
            ');

            $row = $stmt->fetch();

            return (int) ($row['total'] ?? 0);
        } catch (Exception) {
            return count($this->configNames());
        }
    }

    /**
     * Department names for form selects and filters, ordered alphabetically.
     *
     * @return list<string>
     */
    public function getNames(): array
    {
        try {
            $stmt = $this->db->query('
                SELECT name
                FROM departments
                WHERE is_active = 1
                ORDER BY name ASC
            ');

            $names = [];
            foreach ($stmt->fetchAll() as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name !== '') {
                    $names[] = $name;
                }
            }

            if ($names !== []) {
                return $names;
            }
        } catch (Exception) {
            // Fall through to config.
        }

        // Include inactive-less full list if active filter returned nothing
        try {
            $stmt = $this->db->query('
                SELECT name
                FROM departments
                ORDER BY name ASC
            ');
            $names = [];
            foreach ($stmt->fetchAll() as $row) {
                $name = trim((string) ($row['name'] ?? ''));
                if ($name !== '') {
                    $names[] = $name;
                }
            }
            if ($names !== []) {
                return $names;
            }
        } catch (Exception) {
            // Fall through.
        }

        return $this->configNames();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }

        $stmt = $this->db->prepare('
            SELECT id, name, code, is_active, created_at, updated_at
            FROM departments
            WHERE id = :id
            LIMIT 1
        ');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * Paginated departments with optional employee counts.
     *
     * @return array{
     *   items: list<array<string, mixed>>,
     *   total: int,
     *   page: int,
     *   per_page: int,
     *   total_pages: int,
     *   from: int,
     *   to: int
     * }
     */
    public function paginate(?string $search = null, int $page = 1, int $perPage = 10): array
    {
        $perPage = max(5, min(50, $perPage));
        $page = max(1, $page);
        $search = $search !== null ? trim($search) : '';

        $where = [];
        $params = [];

        if ($search !== '') {
            $where[] = '(
                departments.name LIKE :q_name
                OR departments.code LIKE :q_code
            )';
            $like = '%' . $search . '%';
            $params['q_name'] = $like;
            $params['q_code'] = $like;
        }

        $whereSql = $where === [] ? '' : ('WHERE ' . implode(' AND ', $where));

        try {
            $countStmt = $this->db->prepare("
                SELECT COUNT(*) AS total
                FROM departments
                {$whereSql}
            ");
            $countStmt->execute($params);
            $total = (int) ($countStmt->fetch()['total'] ?? 0);
        } catch (Exception) {
            return [
                'items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage,
                'total_pages' => 1, 'from' => 0, 'to' => 0,
            ];
        }

        $totalPages = max(1, (int) ceil($total / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $listStmt = $this->db->prepare("
            SELECT
                departments.id,
                departments.name,
                departments.code,
                departments.is_active,
                departments.created_at,
                (
                    SELECT COUNT(*)
                    FROM employees
                    WHERE employees.department = departments.name
                ) AS employee_count
            FROM departments
            {$whereSql}
            ORDER BY departments.name ASC
            LIMIT {$perPage} OFFSET {$offset}
        ");
        $listStmt->execute($params);
        $items = $listStmt->fetchAll() ?: [];

        $from = $total === 0 ? 0 : $offset + 1;
        $to = $total === 0 ? 0 : min($offset + count($items), $total);

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $perPage,
            'total_pages' => $totalPages,
            'from'        => $from,
            'to'          => $to,
        ];
    }

    public function create(string $name, ?string $code = null): int
    {
        $name = trim($name);
        $code = $code !== null ? strtoupper(trim($code)) : null;
        if ($code === '') {
            $code = null;
        }

        $stmt = $this->db->prepare('
            INSERT INTO departments (name, code, is_active)
            VALUES (:name, :code, 1)
        ');
        $stmt->execute([
            'name' => $name,
            'code' => $code,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $name, ?string $code = null): bool
    {
        if ($id <= 0) {
            return false;
        }

        $existing = $this->findById($id);
        if ($existing === null) {
            return false;
        }

        $oldName = (string) ($existing['name'] ?? '');
        $name = trim($name);
        $code = $code !== null ? strtoupper(trim($code)) : null;
        if ($code === '') {
            $code = null;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('
                UPDATE departments
                SET name = :name,
                    code = :code,
                    updated_at = NOW()
                WHERE id = :id
            ');
            $stmt->execute([
                'name' => $name,
                'code' => $code,
                'id'   => $id,
            ]);

            // Keep employee department labels aligned when the department is renamed
            if ($oldName !== '' && $oldName !== $name) {
                $empStmt = $this->db->prepare('
                    UPDATE employees
                    SET department = :new_name
                    WHERE department = :old_name
                ');
                $empStmt->execute([
                    'new_name' => $name,
                    'old_name' => $oldName,
                ]);
            }

            $this->db->commit();

            return true;
        } catch (Exception) {
            $this->db->rollBack();

            return false;
        }
    }

    public function delete(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }

        $stmt = $this->db->prepare('DELETE FROM departments WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    public function nameExists(string $name, ?int $exceptId = null): bool
    {
        if ($exceptId !== null && $exceptId > 0) {
            $stmt = $this->db->prepare('
                SELECT id FROM departments
                WHERE name = :name AND id <> :id
                LIMIT 1
            ');
            $stmt->execute(['name' => trim($name), 'id' => $exceptId]);
        } else {
            $stmt = $this->db->prepare('
                SELECT id FROM departments
                WHERE name = :name
                LIMIT 1
            ');
            $stmt->execute(['name' => trim($name)]);
        }

        return (bool) $stmt->fetch();
    }

    /**
     * @return list<string>
     */
    private function configNames(): array
    {
        $path = CONFIG_PATH . '/departments.php';
        if (!is_file($path)) {
            return [];
        }

        /** @var mixed $list */
        $list = require $path;

        if (!is_array($list)) {
            return [];
        }

        $names = [];
        foreach ($list as $item) {
            if (is_string($item) && trim($item) !== '') {
                $names[] = trim($item);
            }
        }

        return $names;
    }
}
