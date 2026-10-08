<?php

namespace App\Entity;

use App\Enum\DeliveryMode;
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

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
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

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[Assert\GreaterThanOrEqual(
        propertyPath: "assigned_at",
        groups: ['asset_assignment'],
        message: 'La date prévue de récupération ne doit pas être antérieure à la date d\'assignation'
    )]
    private ?\DateTimeImmutable $planned_return_at = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $recovery_alert_sent_at = null;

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

    #[ORM\Column(enumType: DeliveryMode::class)]
    #[Assert\NotNull(
        groups: ['asset_assignment'],
        message: "Le mode de livraison est obligatoire."
    )]
    private ?DeliveryMode $delivery_mode = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $valid_token = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $token_expire_at = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $confirmed_at = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $recipient_email = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_confirmed = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $confirm_ipAddress = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $recipient_signature = null;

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

    public function setAssignedAt(?\DateTimeImmutable $assigned_at): static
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

    public function getPlannedReturnAt(): ?\DateTimeImmutable
    {
        return $this->planned_return_at;
    }

    public function setPlannedReturnAt(?\DateTimeImmutable $planned_return_at): static
    {
        $this->planned_return_at = $planned_return_at;

        return $this;
    }

    public function getRecoveryAlertSentAt(): ?\DateTimeImmutable
    {
        return $this->recovery_alert_sent_at;
    }

    public function setRecoveryAlertSentAt(?\DateTimeImmutable $recovery_alert_sent_at): static
    {
        $this->recovery_alert_sent_at = $recovery_alert_sent_at;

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

    public function getDeliveryMode(): ?DeliveryMode
    {
        return $this->delivery_mode;
    }

    public function setDeliveryMode(?DeliveryMode $delivery_mode): static
    {
        $this->delivery_mode = $delivery_mode;

        return $this;
    }

    public function getValidToken(): ?string
    {
        return $this->valid_token;
    }

    public function setValidToken(?string $valid_token): static
    {
        $this->valid_token = $valid_token;

        return $this;
    }

    public function getTokenExpireAt(): ?\DateTimeImmutable
    {
        return $this->token_expire_at;
    }

    public function setTokenExpireAt(?\DateTimeImmutable $token_expire_at): static
    {
        $this->token_expire_at = $token_expire_at;

        return $this;
    }

    public function getConfirmedAt(): ?\DateTimeImmutable
    {
        return $this->confirmed_at;
    }

    public function setConfirmedAt(?\DateTimeImmutable $confirmed_at): static
    {
        $this->confirmed_at = $confirmed_at;

        return $this;
    }

    public function getRecipientEmail(): ?string
    {
        return $this->recipient_email;
    }

    public function setRecipientEmail(?string $recipient_email): static
    {
        $this->recipient_email = $recipient_email;

        return $this;
    }

    public function isConfirmed(): ?bool
    {
        return $this->is_confirmed;
    }

    public function setIsConfirmed(?bool $is_confirmed): static
    {
        $this->is_confirmed = $is_confirmed;

        return $this;
    }

    public function getConfirmIpAddress(): ?string
    {
        return $this->confirm_ipAddress;
    }

    public function setConfirmIpAddress(?string $confirm_ipAddress): static
    {
        $this->confirm_ipAddress = $confirm_ipAddress;

        return $this;
    }

    public function getRecipientSignature(): ?string
    {
        return $this->recipient_signature;
    }

    public function setRecipientSignature(?string $recipient_signature): static
    {
        $this->recipient_signature = $recipient_signature;

        return $this;
    }
}
