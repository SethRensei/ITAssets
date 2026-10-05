<?php

namespace App\Entity;

use App\Repository\SupplierRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SupplierRepository::class)]
#[UniqueEntity(fields: ['code'], message: "Le type d'actif existe déjà.")]
#[UniqueEntity(fields: ['email'], message: "Le type d'actif existe déjà.")]
#[UniqueEntity(fields: ['phone'], message: "Le type d'actif existe déjà.")]
#[UniqueEntity(fields: ['alt_email'], message: "Le type d'actif existe déjà.")]
class Supplier
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank(message: "Le code fournisseur est obligatoire.")]
    private ?string $code = null;

    #[ORM\Column(length: 200)]
    #[Assert\NotBlank(message: "Le nom du fournisseur est obligatoire.")]
    private ?string $name = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank(message: "L'e-mail du fournisseur est obligatoire.")]
    #[Assert\Email(message: 'L\'adresse "{{ value }}" n\'est pas une adresse email valide.')]
    private ?string $email = null;

    #[ORM\Column(length: 25, nullable: true)]
    #[Assert\NotBlank(message: "Le N° téléphone du fournisseur est obligatoire.")]
    #[Assert\Regex(
        pattern: '/^\+?(?=[0-9 ]{9,20}$)(?:[0-9]+(?: [0-9]+)*)$/',
        message: 'Format invalide. Le numéro de téléphone doit contenir entre 9 et 20 chiffres, avec un préfixe optionnel + et des espaces optionnels entre les groupes.'
    )]
    private ?string $phone = null;

    #[ORM\Column(length: 200, nullable: true)]
    private ?string $address = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: "Le nom du contact est obligatoire.")]
    private ?string $contact_name = null;

    #[ORM\Column(length: 120, nullable: true)]
    #[Assert\Email(message: 'L\'adresse "{{ value }}" n\'est pas une adresse email valide.')]
    private ?string $alt_email = null;

    #[ORM\Column(length: 150, nullable: true)]
    private ?string $alt_contact = null;

    #[ORM\Column(type: 'boolean', options: ['default' => true])]
    private ?bool $status = null;

    #[ORM\ManyToOne(inversedBy: 'suppliers')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    /**
     * @var Collection<int, Asset>
     */
    #[ORM\OneToMany(targetEntity: Asset::class, mappedBy: 'supplier')]
    private Collection $assets;

    /**
     * @var Collection<int, SimBundle>
     */
    #[ORM\OneToMany(targetEntity: SimBundle::class, mappedBy: 'operator')]
    private Collection $simBundles;

    /**
     * @var Collection<int, SimCard>
     */
    #[ORM\OneToMany(targetEntity: SimCard::class, mappedBy: 'operator')]
    private Collection $simCards;

    /**
     * @var Collection<int, MonthlyUsage>
     */
    #[ORM\OneToMany(targetEntity: MonthlyUsage::class, mappedBy: 'supplier')]
    private Collection $monthlyUsages;

    /**
     * @var Collection<int, Contract>
     */
    #[ORM\OneToMany(targetEntity: Contract::class, mappedBy: 'supplier')]
    private Collection $contracts;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->assets = new ArrayCollection();
        $this->simBundles = new ArrayCollection();
        $this->simCards = new ArrayCollection();
        $this->monthlyUsages = new ArrayCollection();
        $this->contracts = new ArrayCollection();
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getAddress(): ?string
    {
        return $this->address;
    }

    public function setAddress(?string $address): static
    {
        $this->address = $address;

        return $this;
    }

    public function getContactName(): ?string
    {
        return $this->contact_name;
    }

    public function setContactName(string $contact_name): static
    {
        $this->contact_name = $contact_name;

        return $this;
    }

    public function getAltEmail(): ?string
    {
        return $this->alt_email;
    }

    public function setAltEmail(?string $alt_email): static
    {
        $this->alt_email = $alt_email;

        return $this;
    }

    public function getAltContact(): ?string
    {
        return $this->alt_contact;
    }

    public function setAltContact(string $alt_contact): static
    {
        $this->alt_contact = $alt_contact;

        return $this;
    }

    public function isStatus(): ?bool
    {
        return $this->status;
    }

    public function setStatus(bool $status): static
    {
        $this->status = $status;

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
     * @return Collection<int, Contract>
     */
    public function getContracts(): Collection
    {
        return $this->contracts;
    }

    public function addContracts(Contract $contracts): static
    {
        if (!$this->contracts->contains($contracts)) {
            $this->contracts->add($contracts);
            $contracts->setSupplier($this);
        }

        return $this;
    }

    public function removeContracts(Contract $contracts): static
    {
        if ($this->contracts->removeElement($contracts)) {
            // set the owning side to null (unless already changed)
            if ($contracts->getSupplier() === $this) {
                $contracts->setSupplier(null);
            }
        }

        return $this;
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
            $asset->setSupplier($this);
        }

        return $this;
    }

    public function removeAsset(Asset $asset): static
    {
        if ($this->assets->removeElement($asset)) {
            // set the owning side to null (unless already changed)
            if ($asset->getSupplier() === $this) {
                $asset->setSupplier(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, SimBundle>
     */
    public function getSimBundles(): Collection
    {
        return $this->simBundles;
    }

    public function addSimBundle(SimBundle $simBundle): static
    {
        if (!$this->simBundles->contains($simBundle)) {
            $this->simBundles->add($simBundle);
            $simBundle->setOperator($this);
        }

        return $this;
    }

    public function removeSimBundle(SimBundle $simBundle): static
    {
        if ($this->simBundles->removeElement($simBundle)) {
            // set the owning side to null (unless already changed)
            if ($simBundle->getOperator() === $this) {
                $simBundle->setOperator(null);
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
            $simCard->setOperator($this);
        }

        return $this;
    }

    public function removeSimCard(SimCard $simCard): static
    {
        if ($this->simCards->removeElement($simCard)) {
            // set the owning side to null (unless already changed)
            if ($simCard->getOperator() === $this) {
                $simCard->setOperator(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, MonthlyUsage>
     */
    public function getMonthlyUsages(): Collection
    {
        return $this->monthlyUsages;
    }

    public function addMonthlyUsage(MonthlyUsage $monthlyUsage): static
    {
        if (!$this->monthlyUsages->contains($monthlyUsage)) {
            $this->monthlyUsages->add($monthlyUsage);
            $monthlyUsage->setSupplier($this);
        }

        return $this;
    }

    public function removeMonthlyUsage(MonthlyUsage $monthlyUsage): static
    {
        if ($this->monthlyUsages->removeElement($monthlyUsage)) {
            // set the owning side to null (unless already changed)
            if ($monthlyUsage->getSupplier() === $this) {
                $monthlyUsage->setSupplier(null);
            }
        }

        return $this;
    }
}
