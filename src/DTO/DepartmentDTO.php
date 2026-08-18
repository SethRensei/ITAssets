<?php

namespace App\DTO;

final class DepartmentDTO
{
    public ?string $department_id = null;
    public ?string $dep_code = null;
    public ?string $name = null;
    public ?string $cost_center = null;

    /**
     * Crée une instance du DTO à partir d'un tableau associatif retourné par SQL Server.
     */
    public static function fromArray(array $data): self
    {
        $dto = new self();

        $dto->department_id = $data['department_id'] ?? null;
        $dto->dep_code = $data['dep_code'] ?? null;
        $dto->name = $data['name'] ?? null;
        $dto->cost_center = $data['cost_center'] ?? null;

        return $dto;
    }

}
