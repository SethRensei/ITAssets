<?php

namespace App\Service;

use App\DTO\DepartmentDTO;
use Doctrine\DBAL\Connection;

class DepartmentProvider
{
    public function __construct(
        private readonly Connection $connection
    ) {
    }

    /**
     * @return DepartmentDTO[]
     */
    public function getDepartments(): array
    {
        $rows = $this->connection->fetchAllAssociative(
            '
            SELECT
                department_id,
                dep_code,
                name,
                cost_center
            FROM Department
            ORDER BY name
            '
        );

        return array_map(
            fn(array $row) => DepartmentDTO::fromArray($row),
            $rows
        );
    }

    public function findById(
        string $departmentId
    ): ?DepartmentDTO {
        $row = $this->connection->fetchAssociative(
            '
            SELECT
                department_id,
                dep_code,
                name,
                cost_center
            FROM Department
            WHERE department_id = ?
            ',
            [$departmentId]
        );

        return $row
            ? DepartmentDTO::fromArray($row)
            : null;
    }
}
