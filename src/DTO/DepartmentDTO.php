<?php

namespace App\DTO;
use Symfony\Component\Serializer\Attribute\Groups;
final class DepartmentDTO
{
    #[Groups(['depart:read'])]
    public ?string $department_id = null;
     #[Groups(['depart:read'])]
    public ?string $dep_code = null;
     #[Groups(['depart:read'])]
    public ?string $name = null;
    #[Groups(['depart:read'])]
    public ?string $cost_center = null;

    /**
     * Crée une instance du DTO à partir d'un tableau associatif retourné par SQL Server.
     */
    public static function fromArray(array $data): self
    {
        $dto = new self();

        $dto->department_id = $data['dept_id'] ?? null;
        $dto->dep_code = $data['dep_code'] ?? null;
        $dto->name = $data['name'] ?? null;
        $dto->cost_center = $data['cost_center'] ?? null;

        return $dto;
    }

}
