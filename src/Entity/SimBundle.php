<?php

namespace App\Entity;

use App\Enum\PackageType;
use App\Repository\SimBundleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SimBundleRepository::class)]
#[UniqueEntity(fields: ['name'], message: "Ce type d'offre existe déjà.")]
class SimBundle
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom du forfait ou bundle est obligatoire.')]
    private ?string $name = null;

    #[ORM\Column(enumType: PackageType::class)]
    #[Assert\NotBlank(message: 'Le type de forfait est obligatoire.')]
    private ?PackageType $type = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 18, scale: 2)]
    #[Assert\PositiveOrZero(message: 'Le prix ne peut pas être négatif.')]
    private ?string $price = null;

    #[ORM\Column(nullable: true, options: ['default' => true])]
    private ?bool $status = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $description = null;

    /**
     * @var Collection<int, SimCard>
     */
    #[ORM\ManyToMany(targetEntity: SimCard::class, inversedBy: 'simBundles')]
    private Collection $sims;

    #[ORM\ManyToOne(inversedBy: 'simBundles')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'simBundles')]
    #[ORM\JoinColumn(name: 'operator')]
    private ?Supplier $operator = null;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->sims = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getType(): ?PackageType
    {
        return $this->type;
    }

    public function setType(PackageType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(string $price): static
    {
        $this->price = $price;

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

    /**
     * @return Collection<int, SimCard>
     */
    public function getSims(): Collection
    {
        return $this->sims;
    }

    public function addSim(SimCard $sim): static
    {
        if (!$this->sims->contains($sim)) {
            $this->sims->add($sim);
        }

        return $this;
    }

    public function removeSim(SimCard $sim): static
    {
        $this->sims->removeElement($sim);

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

    public function getOperator(): ?Supplier
    {
        return $this->operator;
    }

    public function setOperator(?Supplier $operator): static
    {
        $this->operator = $operator;

        return $this;
    }
}
