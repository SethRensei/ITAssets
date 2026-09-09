<?php

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class MyAccountData
{
    #[Assert\NotBlank(message: 'Le nom complet est obligatoire.')]
    private string $fullname;

    #[Assert\Length(
        min: 6,
        max: 4096,
        minMessage: 'Votre mot de passe doit contenir au moins {{ limit }} caractères.',
    )]
    #[Assert\Regex(
        pattern: '/^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*#?&]).{6,30}$/',
        message: 'Le mot de passe doit contenir au moins une lettre, un chiffre et un caractère spécial (@$!%*#?&).',
    )]
    private ?string $plainPassword = null;

    private ?string $currentPassword = null;

    public function __construct(string $fullname)
    {
        $this->fullname = $fullname;
    }

    public function getFullname(): string
    {
        return $this->fullname;
    }

    public function setFullname(string $fullname): void
    {
        $this->fullname = $fullname;
    }

    public function getPlainPassword(): ?string
    {
        return $this->plainPassword;
    }

    public function setPlainPassword(?string $plainPassword): void
    {
        $this->plainPassword = $plainPassword;
    }

    public function getCurrentPassword(): ?string
    {
        return $this->currentPassword;
    }

    public function setCurrentPassword(?string $currentPassword): void
    {
        $this->currentPassword = $currentPassword;
    }

    #[Assert\Callback]
    public function validatePasswordChange(ExecutionContextInterface $context): void
    {
        if ($this->plainPassword !== null && $this->plainPassword !== '' && ($this->currentPassword === null || $this->currentPassword === '')) {
            $context->buildViolation('Votre mot de passe actuel est obligatoire pour le modifier.')
                ->atPath('currentPassword')
                ->addViolation();
        }
    }
}
