<?php

namespace App\Entity;

use App\Enum\PackageType;
use App\Repository\OfferTypeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OfferTypeRepository::class)]
#[UniqueEntity(fields: ['name'], message: "Ce type d'offre existe déjà.")]
class OfferType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom du type d\'offre est obligatoire.')]
    private ?string $name = null;

    #[ORM\Column(enumType: PackageType::class)]
    #[Assert\NotBlank(message: 'Le type de forfait est obligatoire.')]
    private ?PackageType $type = null; // voice | data | mixed

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le quota de données ne peut pas être négatif.')]
    private ?int $data_quota = null; // valeur "cible" indicative, à titre de comparaison

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'Le quota voix ne peut pas être négatif.')]
    private ?int $voice_quota = null;  // valeur "cible" indicative, à titre de comparaison

    #[ORM\Column(nullable: true, options: ['default' => true])]
    private ?bool $status = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'offerTypes')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, columnDefinition: "DATETIME2 DEFAULT CURRENT_TIMESTAMP NOT NULL")]
    private ?\DateTimeImmutable $created_at = null;

    /**
     * @var Collection<int, Package>
     */
    #[ORM\OneToMany(targetEntity: Package::class, mappedBy: 'offerType')]
    private Collection $packages;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->packages = new ArrayCollection();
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

    public function getType(): ?PackageType
    {
        return $this->type;
    }

    public function setType(?PackageType $type): static
    {
        $this->type = $type;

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

    public function isStatus(): ?bool
    {
        return $this->status;
    }

    public function setStatus(?bool $status): static
    {
        $this->status = $status;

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
     * @return Collection<int, Package>
     */
    public function getPackages(): Collection
    {
        return $this->packages;
    }

    public function addPackage(Package $package): static
    {
        if (!$this->packages->contains($package)) {
            $this->packages->add($package);
            $package->setOfferType($this);
        }

        return $this;
    }

    public function removePackage(Package $package): static
    {
        if ($this->packages->removeElement($package)) {
            // set the owning side to null (unless already changed)
            if ($package->getOfferType() === $this) {
                $package->setOfferType(null);
            }
        }

        return $this;
    }
}
