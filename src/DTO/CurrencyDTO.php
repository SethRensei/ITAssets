<?php

namespace App\DTO;

final class CurrencyDTO
{
    public ?string $c_code = null;
    public ?string $label = null;
    public ?string $equiv = null;

    /**
     * Crée une instance du DTO à partir d'un tableau associatif retourné par SQL Server.
     */
    public static function fromArray(array $data): self
    {
        $dto = new self();

        $dto->c_code = $data['c_code'] ?? null;
        $dto->label = $data['label'] ?? null;
        $dto->equiv = $data['equiv'] ?? null;

        return $dto;
    }
}
