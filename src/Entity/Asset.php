<?php

namespace App\Entity;

use App\Enum\AssetState;
use App\Repository\AssetRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AssetRepository::class)]
#[UniqueEntity(fields: ['serial_number'], message: 'Ce numéro de serie est déjà utilisé.')]
#[UniqueEntity(fields: ['tag'], message: 'Ce tag est déjà utilisé.')]
class Asset
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150, nullable: true)]
    #[Assert\NotBlank(message: "Le nom de l'asset est obligatoire.")]
    private ?string $name = null;

    #[ORM\Column(length: 35, nullable: true)]
    private ?string $serial_number = null;

    #[ORM\Column(enumType: AssetState::class)]
    #[Assert\NotBlank(message: "L'état de l'asset est obligatoire.")]
    private ?AssetState $state = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    #[Assert\LessThanOrEqual(
        value: 'today',
        message: "La date d'acquisition ne peut pas être postérieure à la date d'aujourd'hui."
    )]
    private ?\DateTimeImmutable $acquired_at = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $tag = null;

    #[ORM\ManyToOne(inversedBy: 'assets')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotBlank(message: "Le statut de l'asset est obligatoire.")]
    private ?Status $status = null;

    #[ORM\ManyToOne(inversedBy: 'assets')]
    #[Assert\NotBlank(message: "Le model de l'asset est obligatoire.")]
    private ?Model $model = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $location = null;

    #[ORM\ManyToOne(inversedBy: 'assets')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'assets')]
    private ?Service $service = null;

    #[ORM\ManyToOne(inversedBy: 'assets')]
    private ?Supplier $supplier = null;

    /**
     * @var Collection<int, Assignment>
     */
    #[ORM\OneToMany(targetEntity: Assignment::class, mappedBy: 'asset')]
    #[ORM\OrderBy(['assigned_at' => 'DESC'])]
    private Collection $assignments;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->assignments = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSerialNumber(): ?string
    {
        return $this->serial_number;
    }

    public function setSerialNumber(?string $serial_number): static
    {
        $this->serial_number = $serial_number;

        return $this;
    }

    public function getState(): ?AssetState
    {
        return $this->state;
    }

    public function setState(?AssetState $state): static
    {
        $this->state = $state;

        return $this;
    }

    public function getAcquiredAt(): ?\DateTimeImmutable
    {
        return $this->acquired_at;
    }

    public function setAcquiredAt(?\DateTimeImmutable $acquired_at): static
    {
        $this->acquired_at = $acquired_at;

        return $this;
    }

    public function getTag(): ?string
    {
        return $this->tag;
    }

    public function setTag(?string $tag): static
    {
        $this->tag = $tag;

        return $this;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getModel(): ?Model
    {
        return $this->model;
    }

    public function setModel(?Model $model): static
    {
        $this->model = $model;

        return $this;
    }

    public function getLocation(): ?string
    {
        return $this->location;
    }

    public function setLocation(?string $location): static
    {
        $this->location = $location;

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

    public function getService(): ?Service
    {
        return $this->service;
    }

    public function setService(?Service $service): static
    {
        $this->service = $service;

        return $this;
    }

    public function getSupplier(): ?Supplier
    {
        return $this->supplier;
    }

    public function setSupplier(?Supplier $supplier): static
    {
        $this->supplier = $supplier;

        return $this;
    }

    /**
     * @return Collection<int, Assignment>
     */
    public function getAssignments(): Collection
    {
        return $this->assignments;
    }

    public function addAssignment(Assignment $assignment): static
    {
        if (!$this->assignments->contains($assignment)) {
            $this->assignments->add($assignment);
            $assignment->setAsset($this);
        }

        return $this;
    }

    public function removeAssignment(Assignment $assignment): static
    {
        if ($this->assignments->removeElement($assignment)) {
            // set the owning side to null (unless already changed)
            if ($assignment->getAsset() === $this) {
                $assignment->setAsset(null);
            }
        }

        return $this;
    }
}
