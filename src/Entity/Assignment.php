<?php

namespace App\Entity;

use App\Repository\AssignmentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[Assert\Expression(
    expression: "this.getReturnedAt() === null or this.getReturnCondition() !== null",
    message: "Veuillez indiquer la condition de retour.",
    groups: ['asset_assignment', 'sim_assignment']
)]
#[ORM\Entity(repositoryClass: AssignmentRepository::class)]
class Assignment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'assignments')]
    #[Assert\NotNull(
        groups: ['asset_assignment'],
        message: 'Veuillez choisir un asset.'
    )]
    private ?Asset $asset = null;
    
    #[ORM\ManyToOne(inversedBy: 'assignments')]
    #[Assert\NotNull(
        groups: ['sim_assignment'],
        message: 'Veuillez choisir une carte SIM.'
        )]
        private ?SimCard $simCard = null;
        
    #[ORM\Column(length: 255)]
    #[Assert\NotNull(
        groups: ['asset_assignment', 'sim_assignment'],
        message: 'Veuillez choisir un utilisateur.'
    )]
    private ?string $assigned_to = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $department = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    #[Assert\NotNull(
        groups: ['asset_assignment', 'sim_assignment'],
        message: "Date d'assignation est obligatoire."
    )]
    private ?\DateTimeImmutable $assigned_at = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[Assert\GreaterThan(
        propertyPath: "assigned_at",
        groups: ['asset_assignment', 'sim_assignment'],
        message: 'La date de retour ne doit pas être inférieure à la date d\'assignation'
    )]
    private ?\DateTimeImmutable $returned_at = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $accessories = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: "L'ID du workflow ne peut pas être négatif.")]
    private ?int $workflow_id = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $return_condition = null;

    #[ORM\ManyToOne(inversedBy: 'assignments')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAsset(): ?Asset
    {
        return $this->asset;
    }

    public function setAsset(?Asset $asset): static
    {
        $this->asset = $asset;

        return $this;
    }

    public function getSimCard(): ?SimCard
    {
        return $this->simCard;
    }

    public function setSimCard(?SimCard $simCard): static
    {
        $this->simCard = $simCard;

        return $this;
    }

    public function getAssignedTo(): ?string
    {
        return $this->assigned_to;
    }

    public function setAssignedTo(string $assigned_to): static
    {
        $this->assigned_to = $assigned_to;

        return $this;
    }

    public function getDepartment(): ?string
    {
        return $this->department;
    }

    public function setDepartment(?string $department): static
    {
        $this->department = $department;

        return $this;
    }

    public function getAssignedAt(): ?\DateTimeImmutable
    {
        return $this->assigned_at;
    }

    public function setAssignedAt(\DateTimeImmutable $assigned_at): static
    {
        $this->assigned_at = $assigned_at;

        return $this;
    }

    public function getReturnedAt(): ?\DateTimeImmutable
    {
        return $this->returned_at;
    }

    public function setReturnedAt(?\DateTimeImmutable $returned_at): static
    {
        $this->returned_at = $returned_at;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function getAccessories(): ?string
    {
        return $this->accessories;
    }

    public function setAccessories(?string $accessories): static
    {
        $this->accessories = $accessories;

        return $this;
    }

    public function getWorkflowId(): ?int
    {
        return $this->workflow_id;
    }

    public function setWorkflowId(?int $workflow_id): static
    {
        $this->workflow_id = $workflow_id;

        return $this;
    }

    public function getReturnCondition(): ?string
    {
        return $this->return_condition;
    }

    public function setReturnCondition(?string $return_condition): static
    {
        $this->return_condition = $return_condition;

        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->created_by;
    }

    public function setCreatedBy(?User $created_by): static
    {
        $this->created_by = $created_by;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }
}
