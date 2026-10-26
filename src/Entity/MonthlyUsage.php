<?php

namespace App\Entity;

use App\Enum\ReconciliationStatus;
use App\Repository\MonthlyUsageRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MonthlyUsageRepository::class)]
#[ORM\UniqueConstraint(columns: ['sim_card_id', 'billing_period'])]
class MonthlyUsage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'monthlyUsages')]
    private ?SimCard $simCard = null;

    #[ORM\ManyToOne(inversedBy: 'monthlyUsages')]
    private ?Supplier $supplier = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $billingPeriod = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $bundleCost = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    private ?string $otherCost = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $phoneNumber = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $offerName = null;

    #[ORM\Column(enumType: ReconciliationStatus::class)]
    private ?ReconciliationStatus $reconciliationStatus = ReconciliationStatus::INEXISTENT;

    #[ORM\ManyToOne(inversedBy: 'monthlyUsages')]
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

    public function getSimCard(): ?SimCard
    {
        return $this->simCard;
    }

    public function setSimCard(?SimCard $simCard): static
    {
        $this->simCard = $simCard;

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

    public function getBillingPeriod(): ?\DateTimeImmutable
    {
        return $this->billingPeriod;
    }
    
    public function setBillingPeriod(\DateTimeImmutable $billingPeriod): self
    {
        $this->billingPeriod = $billingPeriod;
        
        return $this;
    }
    
    public function getBundleCost(): ?string
    {
        return $this->bundleCost;
    }
    
    public function setBundleCost(?string $bundleCost): self
    {
        $this->bundleCost = $bundleCost;
        
        return $this;
    }
    
    public function getOtherCost(): ?string
    {
        return $this->otherCost;
    }
    
    public function setOtherCost(?string $otherCost): self
    {
        $this->otherCost = $otherCost;
        
        return $this;
    }

    public function getPhoneNumber(): ?string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(?string $phoneNumber): self
    {
        $this->phoneNumber = $phoneNumber;

        return $this;
    }

    public function getOfferName(): ?string
    {
        return $this->offerName;
    }

    public function setOfferName(?string $offerName): self
    {
        $this->offerName = $offerName;

        return $this;
    }

    public function getReconciliationStatus(): ?ReconciliationStatus
    {
        return $this->reconciliationStatus;
    }

    public function setReconciliationStatus(?ReconciliationStatus $reconciliationStatus): self
    {
        $this->reconciliationStatus = $reconciliationStatus;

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

    //PAs de colonne juste un calcul : add method the 26.10.26
    public function getTotalCost(): float
    {
        return (float) $this->bundleCost + (float) $this->otherCost;
    }
}
