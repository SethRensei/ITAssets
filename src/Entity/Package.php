<?php

namespace App\Entity;

use App\Enum\PaymentMode;
use App\Repository\PackageRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PackageRepository::class)]
class Package
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: "Le nom du package est obligatoire.")]
    private ?string $name = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $code_offer = null;

    #[ORM\ManyToOne(inversedBy: 'packages')]
    private ?OfferType $offerType = null;

    #[ORM\Column(enumType: PaymentMode::class)]
    #[Assert\NotBlank(message: 'Le mode de paiement est obligatoire.')]
    private ?PaymentMode $payment_mode = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\Type(type: 'numeric', message: 'Le prix de base doit être un nombre valide.')]
    #[Assert\PositiveOrZero(message: 'Le prix de base ne peut pas être négatif.')]
    private ?string $bs_price = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le quota de données ne peut pas être négatif.')]
    private ?int $data_quota = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le quota voix ne peut pas être négatif.')]
    private ?int $voice_quota = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\Type(type: 'numeric', message: 'Le coût voix supplémentaire doit être un nombre valide.')]
    #[Assert\PositiveOrZero(message: 'Le coût voix supplémentaire ne peut pas être négatif.')]
    private ?string $extra_voice_cost = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Assert\Type(type: 'numeric', message: 'Le coût données supplémentaire doit être un nombre valide.')]
    #[Assert\PositiveOrZero(message: 'Le coût données supplémentaire ne peut pas être négatif.')]
    private ?string $extra_data_cost = null;

    #[ORM\Column(nullable: true)]
    private ?bool $is_active = null;

    /**
     * @var Collection<int, SimCard>
     */
    #[ORM\OneToMany(targetEntity: SimCard::class, mappedBy: 'package')]
    private Collection $simCards;

    #[ORM\ManyToOne(inversedBy: 'packages')]
    #[ORM\JoinColumn(name: 'operator')]
    private ?Supplier $operator = null;

    #[ORM\ManyToOne(inversedBy: 'packages')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, columnDefinition: "DATETIME2 DEFAULT CURRENT_TIMESTAMP NOT NULL")]
    private ?\DateTimeImmutable $created_at = null;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->simCards = new ArrayCollection();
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

    public function getCodeOffer(): ?string
    {
        return $this->code_offer;
    }

    public function setCodeOffer(?string $code_offer): static
    {
        $this->code_offer = $code_offer;

        return $this;
    }

    public function getOfferType(): ?OfferType
    {
        return $this->offerType;
    }

    public function setOfferType(?OfferType $offerType): static
    {
        $this->offerType = $offerType;

        return $this;
    }

    public function getPaymentMode(): ?PaymentMode
    {
        return $this->payment_mode;
    }

    public function setPaymentMode(PaymentMode $payment_mode): static
    {
        $this->payment_mode = $payment_mode;

        return $this;
    }

    public function getBsPrice(): ?string
    {
        return $this->bs_price;
    }

    public function setBsPrice(?string $bs_price): static
    {
        $this->bs_price = $bs_price;

        return $this;
    }

    public function getDataQuota(): ?int
    {
        return $this->data_quota;
    }

    public function setDataQuota(?int $data_quota): static
    {
        $this->data_quota = $data_quota;

        return $this;
    }

    public function getVoiceQuota(): ?int
    {
        return $this->voice_quota;
    }

    public function setVoiceQuota(?int $voice_quota): static
    {
        $this->voice_quota = $voice_quota;

        return $this;
    }

    public function getExtraVoiceCost(): ?string
    {
        return $this->extra_voice_cost;
    }

    public function setExtraVoiceCost(?string $extra_voice_cost): static
    {
        $this->extra_voice_cost = $extra_voice_cost;

        return $this;
    }

    public function getExtraDataCost(): ?string
    {
        return $this->extra_data_cost;
    }

    public function setExtraDataCost(?string $extra_data_cost): static
    {
        $this->extra_data_cost = $extra_data_cost;

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->is_active;
    }

    public function setIsActive(?bool $is_active): static
    {
        $this->is_active = $is_active;

        return $this;
    }

    /**
     * @return Collection<int, SimCard>
     */
    public function getSimCards(): Collection
    {
        return $this->simCards;
    }

    public function addSimCard(SimCard $simCard): static
    {
        if (!$this->simCards->contains($simCard)) {
            $this->simCards->add($simCard);
            $simCard->setPackage($this);
        }

        return $this;
    }

    public function removeSimCard(SimCard $simCard): static
    {
        if ($this->simCards->removeElement($simCard)) {
            // set the owning side to null (unless already changed)
            if ($simCard->getPackage() === $this) {
                $simCard->setPackage(null);
            }
        }

        return $this;
    }

    public function getOperator(): ?Supplier
    {
        return $this->operator;
    }

    public function setOperator(?Supplier $operator): static
    {
        $this->operator = $operator;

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
