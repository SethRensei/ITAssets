<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Serializer\Attribute\Groups;


#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_USERNAME', fields: ['username'])]
#[UniqueEntity(fields: ['username'], message: "L'utilisateur existe déjà.")]
#[UniqueEntity(fields: ['email'], message: "L'adresse email existe déjà.")]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
     #[Groups(['user:read'])]
    #[Assert\NotBlank(message: "L'identifiant est obligatoire.")]
    private ?string $username = null;

    #[ORM\Column(length: 255)]
    #[Groups(['user:read'])]
    #[Assert\NotBlank(message: "Le nom complet est obligatoire.")]
    private ?string $fullname = null;

    #[ORM\Column(length: 120, unique: true, nullable: true)]
    #[Groups(['user:read'])]
    #[Assert\NotBlank(message: "L'adresse email est obligatoire.")]
    #[Assert\Email(message: "L'adresse email n'est pas valide.")]
    #[Assert\Length(
        max: 120,
        
        maxMessage: "L'adresse email ne doit pas dépasser {{ limit }} caractères."
    )]
    private ?string $email = null;

    /**
     * @var Collection<int, Role>
     */
    #[ORM\ManyToMany(targetEntity: Role::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_role')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'role_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $assignedRoles;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $tag = null;

    #[ORM\Column]
    private ?string $password = null;

    #[ORM\Column]
    private ?bool $status = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $defaultPassword = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $updated_at = null;

    /**
     * @var Collection<int, AssetType>
     */
    #[ORM\OneToMany(targetEntity: AssetType::class, mappedBy: 'created_by')]
    private Collection $asset_types;

    /**
     * @var Collection<int, Model>
     */
    #[ORM\OneToMany(targetEntity: Model::class, mappedBy: 'created_by')]
    private Collection $models;

    /**
     * @var Collection<int, Status>
     */
    #[ORM\OneToMany(targetEntity: Status::class, mappedBy: 'created_by')]
    private Collection $statuses;

    /**
     * @var Collection<int, Asset>
     */
    #[ORM\OneToMany(targetEntity: Asset::class, mappedBy: 'created_by')]
    private Collection $assets;

    /**
     * @var Collection<int, Service>
     */
    #[ORM\OneToMany(targetEntity: Service::class, mappedBy: 'created_by')]
    private Collection $services;

    /**
     * @var Collection<int, Supplier>
     */
    #[ORM\OneToMany(targetEntity: Supplier::class, mappedBy: 'created_by')]
    private Collection $suppliers;

    #[ORM\ManyToOne(inversedBy: 'users')]
    #[Assert\NotBlank(message: "Le service est obligatoire.")]
    private ?Service $service = null;

    /**
     * @var Collection<int, SimCard>
     */
    #[ORM\OneToMany(targetEntity: SimCard::class, mappedBy: 'created_by')]
    private Collection $simCards;

    /**
     * @var Collection<int, Assignment>
     */
    #[ORM\OneToMany(targetEntity: Assignment::class, mappedBy: 'created_by')]
    private Collection $assignments;

    /**
     * @var Collection<int, SimBundle>
     */
    #[ORM\OneToMany(targetEntity: SimBundle::class, mappedBy: 'created_by')]
    private Collection $simBundles;

    /**
     * @var Collection<int, MonthlyUsage>
     */
    #[ORM\OneToMany(targetEntity: MonthlyUsage::class, mappedBy: 'created_by')]
    private Collection $monthlyUsages;

    /**
     * @var Collection<int, AssetNetwork>
     */
    #[ORM\OneToMany(targetEntity: AssetNetwork::class, mappedBy: 'createdBy')]
    private Collection $assetNetworks;

    /**
     * @var Collection<int, ConnectedApps>
     */
    #[ORM\OneToMany(targetEntity: ConnectedApps::class, mappedBy: 'created_by')]
    private Collection $connectedApps;

    /**
     * @var Collection<int, UserAppAccess>
     */
    #[ORM\OneToMany(targetEntity: UserAppAccess::class, mappedBy: 'account')]
    private Collection $userAppAccesses;

    /**
     * @var Collection<int, UserAppAccess>
     */
    #[ORM\OneToMany(targetEntity: UserAppAccess::class, mappedBy: 'created_by')]
    private Collection $createAppAccesses;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->updated_at = new \DateTimeImmutable();
        $this->assignedRoles = new ArrayCollection();
        $this->asset_types = new ArrayCollection();
        $this->models = new ArrayCollection();
        $this->statuses = new ArrayCollection();
        $this->assets = new ArrayCollection();
        $this->services = new ArrayCollection();
        $this->suppliers = new ArrayCollection();
        $this->simCards = new ArrayCollection();
        $this->assignments = new ArrayCollection();
        $this->simBundles = new ArrayCollection();
        $this->monthlyUsages = new ArrayCollection();
        $this->assetNetworks = new ArrayCollection();
        $this->connectedApps = new ArrayCollection();
        $this->userAppAccesses = new ArrayCollection();
        $this->createAppAccesses = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updated_at = new \DateTimeImmutable();
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->username;
    }

    public function getFullname(): ?string
    {
        return $this->fullname;
    }

    public function setFullname(string $fullname): static
    {
        $this->fullname = $fullname;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
    {
        $this->email = $email;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function getRoles(): array
    {
        $roles = array_map(
            static fn (Role $role): string => (string) $role->getName(),
            $this->assignedRoles->toArray(),
        );
        // guarantee every user at least has ROLE_USER
        $roles[] = 'ROLE_USER';

        return array_unique($roles);
    }

    /**
     * @return Collection<int, Role>
     */
    public function getAssignedRoles(): Collection
    {
        return $this->assignedRoles;
    }

    public function addAssignedRole(Role $role): static
    {
        if (!$this->assignedRoles->contains($role)) {
            $this->assignedRoles->add($role);
        }

        return $this;
    }

    /**
     * @return $this
     */
    public function removeAssignedRole(Role $role): static
    {
        $this->assignedRoles->removeElement($role);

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

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;
        return $this;
    }

    public function isDefaultPassword(): bool
    {
        return $this->defaultPassword;
    }

    public function setDefaultPassword(bool $defaultPassword): static
    {
        $this->defaultPassword = $defaultPassword;

        return $this;
    }

    /**
     * Ensure the session doesn't contain actual password hashes by CRC32C-hashing them, as supported since Symfony 7.3.
     */
    public function __serialize(): array
    {
        $data = (array) $this;
        $data["\0" . self::class . "\0password"] = hash('crc32c', $this->password);
        
        return $data;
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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    #[\Deprecated]
    public function eraseCredentials(): void
    {
        // @deprecated, to be removed when upgrading to Symfony 8
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updated_at;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updated_at): static
    {
        $this->updated_at = $updated_at;

        return $this;
    }

    /**
     * @return Collection<int, AssetType>
     */
    public function getAssetTypes(): Collection
    {
        return $this->asset_types;
    }

    public function addAssetType(AssetType $assetType): static
    {
        if (!$this->asset_types->contains($assetType)) {
            $this->asset_types->add($assetType);
            $assetType->setCreatedBy($this);
        }

        return $this;
    }

    public function removeAssetType(AssetType $assetType): static
    {
        if ($this->asset_types->removeElement($assetType)) {
            // set the owning side to null (unless already changed)
            if ($assetType->getCreatedBy() === $this) {
                $assetType->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Model>
     */
    public function getModels(): Collection
    {
        return $this->models;
    }

    public function addModel(Model $model): static
    {
        if (!$this->models->contains($model)) {
            $this->models->add($model);
            $model->setCreatedBy($this);
        }

        return $this;
    }

    public function removeModel(Model $model): static
    {
        if ($this->models->removeElement($model)) {
            // set the owning side to null (unless already changed)
            if ($model->getCreatedBy() === $this) {
                $model->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Status>
     */
    public function getStatuses(): Collection
    {
        return $this->statuses;
    }

    public function addStatus(Status $status): static
    {
        if (!$this->statuses->contains($status)) {
            $this->statuses->add($status);
            $status->setCreatedBy($this);
        }

        return $this;
    }

    public function removeStatus(Status $status): static
    {
        if ($this->statuses->removeElement($status)) {
            // set the owning side to null (unless already changed)
            if ($status->getCreatedBy() === $this) {
                $status->setCreatedBy(null);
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
            $asset->setCreatedBy($this);
        }

        return $this;
    }

    public function removeAsset(Asset $asset): static
    {
        if ($this->assets->removeElement($asset)) {
            // set the owning side to null (unless already changed)
            if ($asset->getCreatedBy() === $this) {
                $asset->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Service>
     */
    public function getServices(): Collection
    {
        return $this->services;
    }

    public function addService(Service $service): static
    {
        if (!$this->services->contains($service)) {
            $this->services->add($service);
            $service->setCreatedBy($this);
        }

        return $this;
    }

    public function removeService(Service $service): static
    {
        if ($this->services->removeElement($service)) {
            // set the owning side to null (unless already changed)
            if ($service->getCreatedBy() === $this) {
                $service->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Supplier>
     */
    public function getSuppliers(): Collection
    {
        return $this->suppliers;
    }

    public function addSupplier(Supplier $supplier): static
    {
        if (!$this->suppliers->contains($supplier)) {
            $this->suppliers->add($supplier);
            $supplier->setCreatedBy($this);
        }

        return $this;
    }

    public function removeSupplier(Supplier $supplier): static
    {
        if ($this->suppliers->removeElement($supplier)) {
            // set the owning side to null (unless already changed)
            if ($supplier->getCreatedBy() === $this) {
                $supplier->setCreatedBy(null);
            }
        }

        return $this;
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
            $simCard->setCreatedBy($this);
        }

        return $this;
    }

    public function removeSimCard(SimCard $simCard): static
    {
        if ($this->simCards->removeElement($simCard)) {
            // set the owning side to null (unless already changed)
            if ($simCard->getCreatedBy() === $this) {
                $simCard->setCreatedBy(null);
            }
        }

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
            $assignment->setCreatedBy($this);
        }

        return $this;
    }

    public function removeAssignment(Assignment $assignment): static
    {
        if ($this->assignments->removeElement($assignment)) {
            // set the owning side to null (unless already changed)
            if ($assignment->getCreatedBy() === $this) {
                $assignment->setCreatedBy(null);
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
            $simBundle->setCreatedBy($this);
        }

        return $this;
    }

    public function removeSimBundle(SimBundle $simBundle): static
    {
        if ($this->simBundles->removeElement($simBundle)) {
            // set the owning side to null (unless already changed)
            if ($simBundle->getCreatedBy() === $this) {
                $simBundle->setCreatedBy(null);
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
            $monthlyUsage->setCreatedBy($this);
        }

        return $this;
    }

    public function removeMonthlyUsage(MonthlyUsage $monthlyUsage): static
    {
        if ($this->monthlyUsages->removeElement($monthlyUsage)) {
            // set the owning side to null (unless already changed)
            if ($monthlyUsage->getCreatedBy() === $this) {
                $monthlyUsage->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, AssetNetwork>
     */
    public function getAssetNetworks(): Collection
    {
        return $this->assetNetworks;
    }

    public function addAssetNetwork(AssetNetwork $assetNetwork): static
    {
        if (!$this->assetNetworks->contains($assetNetwork)) {
            $this->assetNetworks->add($assetNetwork);
            $assetNetwork->setCreatedBy($this);
        }

        return $this;
    }

    public function removeAssetNetwork(AssetNetwork $assetNetwork): static
    {
        if ($this->assetNetworks->removeElement($assetNetwork)) {
            // set the owning side to null (unless already changed)
            if ($assetNetwork->getCreatedBy() === $this) {
                $assetNetwork->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, ConnectedApps>
     */
    public function getconnectedApps(): Collection
    {
        return $this->connectedApps;
    }

    public function addCreatedApp(ConnectedApps $createdApp): static
    {
        if (!$this->connectedApps->contains($createdApp)) {
            $this->connectedApps->add($createdApp);
            $createdApp->setCreatedBy($this);
        }

        return $this;
    }

    public function removeCreatedApp(ConnectedApps $createdApp): static
    {
        if ($this->connectedApps->removeElement($createdApp)) {
            // set the owning side to null (unless already changed)
            if ($createdApp->getCreatedBy() === $this) {
                $createdApp->setCreatedBy(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, UserAppAccess>
     */
    public function getUserAppAccesses(): Collection
    {
        return $this->userAppAccesses;
    }

    public function addUserAppAccess(UserAppAccess $userAppAccess): static
    {
        if (!$this->userAppAccesses->contains($userAppAccess)) {
            $this->userAppAccesses->add($userAppAccess);
            $userAppAccess->setAccount($this);
        }

        return $this;
    }

    public function removeUserAppAccess(UserAppAccess $userAppAccess): static
    {
        if ($this->userAppAccesses->removeElement($userAppAccess)) {
            // set the owning side to null (unless already changed)
            if ($userAppAccess->getAccount() === $this) {
                $userAppAccess->setAccount(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, UserAppAccess>
     */
    public function getCreateAppAccesses(): Collection
    {
        return $this->createAppAccesses;
    }

    public function addCreateAppAccess(UserAppAccess $createAppAccess): static
    {
        if (!$this->createAppAccesses->contains($createAppAccess)) {
            $this->createAppAccesses->add($createAppAccess);
            $createAppAccess->setCreatedBy($this);
        }

        return $this;
    }

    public function removeCreateAppAccess(UserAppAccess $createAppAccess): static
    {
        if ($this->createAppAccesses->removeElement($createAppAccess)) {
            // set the owning side to null (unless already changed)
            if ($createAppAccess->getCreatedBy() === $this) {
                $createAppAccess->setCreatedBy(null);
            }
        }

        return $this;
    }
}
