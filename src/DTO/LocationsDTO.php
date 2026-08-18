<?php

    namespace App\DTO;

    use Symfony\Component\Serializer\Attribute\Groups;

    final class LocationsDTO {
        
        #[Groups("loca:read")]
        public ?string $name_location = null;
        public ?string $description_location = null;
        public ?bool $is_active = null;

        public static function fromArray(array $data): self
        {
            $dto = new self();

            $dto->name_location = $data['name_location'] ?? null;
            $dto->description_location = $data['description_location'] ?? null;
            $dto->is_active = isset($data['is_active']) ? (bool) $data['is_active'] : null;

            return $dto;
        }

    }