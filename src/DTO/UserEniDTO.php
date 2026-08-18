<?php

namespace App\DTO;

final class UserEniDTO
{
    public ?string $username = null;
    public ?string $lastname = null;
    public ?string $firstname = null;
    public ?string $fullname = null;
    public ?string $userType = null;
    public ?string $manager = null;
    public ?string $dep_code = null;
    public ?string $department = null;
    public ?string $email = null;
    public ?int $status = null;

    /**
     * Crée une instance du DTO à partir d'un tableau associatif retourné par SQL Server.
     */
    public static function fromArray(array $data): self
    {
        $dto = new self();

        $dto->username = $data['username'] ?? null;
        $dto->lastname = $data['lastname'] ?? null;
        $dto->firstname = $data['firstname'] ?? null;
        $dto->fullname = $data['fullname'] ?? null;
        $dto->userType = $data['userType'] ?? null;
        $dto->manager = $data['manager'] ?? null;
        $dto->dep_code = $data['dep_code'] ?? null;
        $dto->department = $data['department'] ?? null;
        $dto->email = $data['email'] ?? null;
        // Conversion explicite en entier pour le statut si la clé existe
        $dto->status = isset($data['status']) ? (int) $data['status'] : null;

        return $dto;
    }
    
}
