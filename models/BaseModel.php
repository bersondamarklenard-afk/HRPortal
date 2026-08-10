<?php

declare(strict_types=1);

/**
 * Base model with shared database access.
 */
abstract class BaseModel
{
    protected PDO $db;

    public function __construct(?PDO $connection = null)
    {
        $this->db = $connection ?? Database::getConnection();
    }
}
