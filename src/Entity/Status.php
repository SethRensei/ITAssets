<?php

namespace App\Entity;

use App\Repository\StatusRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: StatusRepository::class)]
// #[UniqueEntity(fields: ['name'], message: "Ce statut existe déjà.")]
#[UniqueEntity(fields: ['code'], message: "Ce code de statut existe déjà.")]
class Status
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 8, unique: true)]
    #[Assert\NotBlank(message: "Le code du statut est obligatoire.")]
    #[Assert\Length(
        min: 3,
        max: 8,
        minMessage: "Le code du statut doit contenir au moins {{ limit }} caractères.",
        maxMessage: "Le code du statut ne peut pas dépasser {{ limit }} caractères."
    )]
    private ?string $code = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: "Le libellé du statut est obligatoire.")]
    private ?string $label = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'statuses')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    /**
     * @var Collection<int, Asset>
     */
    #[ORM\OneToMany(targetEntity: Asset::class, mappedBy: 'status', orphanRemoval: true)]
    private Collection $assets;

    /**
     * @var Collection<int, SimCard>
     */
    #[ORM\OneToMany(targetEntity: SimCard::class, mappedBy: 'status')]
    private Collection $simCards;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->assets = new ArrayCollection();
        $this->simCards = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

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

    /**
     * @return Collection<int, Asset>
     */
    public function getAssets(): Collection
    {
        return $this->assets;
    }

    public function addAsset(Asset $asset): static
    {
        if (!$this->assets->contains($asset)) {
            $this->assets->add($asset);
            $asset->setStatus($this);
        }

        return $this;
    }

    public function removeAsset(Asset $asset): static
    {
        if ($this->assets->removeElement($asset)) {
            // set the owning side to null (unless already changed)
            if ($asset->getStatus() === $this) {
                $asset->setStatus(null);
            }
        }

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
            $simCard->setStatus($this);
        }

        return $this;
    }

    public function removeSimCard(SimCard $simCard): static
    {
        if ($this->simCards->removeElement($simCard)) {
            // set the owning side to null (unless already changed)
            if ($simCard->getStatus() === $this) {
                $simCard->setStatus(null);
            }
        }

        return $this;
    }
}
