<?php

namespace App\DTO;

use Symfony\Component\Serializer\Attribute\Groups;

final class LocationsDTO
{
    #[Groups(['loca:read'])]
    public ?int $id = null;
    
    #[Groups(['loca:read'])]
    public ?string $name = null;

    public ?string $description = null;
    public ?bool $is_active = null;

    public static function fromArray(array $data): self
    {
        $dto = new self();
        $dto->id = $data['loc_id'] ?? null;
        $dto->name = $data['name'] ?? null;
        $dto->description = $data['description'] ?? null;
        $dto->is_active = isset($data['is_active']) ? (bool) $data['is_active'] : null;

        return $dto;
    }
}