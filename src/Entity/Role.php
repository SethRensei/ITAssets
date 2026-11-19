<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'roles')]
#[UniqueEntity(fields: ['id'], message: 'Cet identifiant de rôle est déjà utilisé.')]
#[UniqueEntity(fields: ['name'], message: 'Ce nom de rôle existe déjà.')]
#[UniqueEntity(fields: ['label'], message: 'Cette étiquette existe déjà.')]
class Role
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotNull(message: "L'identifiant du rôle est obligatoire.")]
    #[Assert\Positive(message: "L'identifiant du rôle doit être supérieur à zéro.")]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    #[Assert\Regex(pattern: '/^ROLE_[A-Z0-9_]+$/', message: 'Le nom doit commencer par ROLE_ et ne contenir que des majuscules, chiffres et underscores.')]
    private ?string $name = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private ?string $label = null;

    #[ORM\Column(length: 7, nullable: true, columnDefinition: 'VARCHAR(7) NULL')]
    #[Assert\Regex(pattern: '/^#[0-9A-Fa-f]{6}$/', message: 'La couleur doit être au format hexadécimal #RRGGBB.', match: true)]
    private ?string $bgColor = '#E8A800';

    #[ORM\Column(length: 7, nullable: true, columnDefinition: 'VARCHAR(7) NULL')]
    #[Assert\Regex(pattern: '/^#[0-9A-Fa-f]{6}$/', message: 'La couleur doit être au format hexadécimal #RRGGBB.', match: true)]
    private ?string $txColor = '#FFFFFF';

    /**
     * @var Collection<int, User>
     */
    #[ORM\ManyToMany(targetEntity: User::class, mappedBy: 'assignedRoles')]
    private Collection $users;

    public function __construct()
    {
        $this->users = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): static
    {
        $this->id = $id;

        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getLabel(): ?string
    {
        return $this->label;
    }

    public function setLabel(string $label): static
    {
        $this->label = $label;

        return $this;
    }

    public function getBgColor(): ?string
    {
        return $this->bgColor;
    }

    public function setBgColor(?string $bgColor): static
    {
        $this->bgColor = $bgColor;

        return $this;
    }

    public function getTxColor(): ?string
    {
        return $this->txColor;
    }

    public function setTxColor(?string $txColor): static
    {
        $this->txColor = $txColor;

        return $this;
    }

    /**
     * @return Collection<int, User>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }
}
