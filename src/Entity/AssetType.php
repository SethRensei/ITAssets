<?php

namespace App\Entity;

use App\Repository\AssetTypeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: AssetTypeRepository::class)]
#[UniqueEntity(fields: ['name'], message: "Le type d'actif existe déjà.")]
class AssetType
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank(message: "Le nom du type d'actif est obligatoire.")]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'asset_types')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    /**
     * @var Collection<int, Asset>
     */
    #[ORM\OneToMany(targetEntity: Asset::class, mappedBy: 'assetType')]
    private Collection $assets;

    /**
     * @var Collection<int, Model>
     */
    #[ORM\OneToMany(targetEntity: Model::class, mappedBy: 'assetType', orphanRemoval: true)]
    private Collection $models;

    /**
     * @var Collection<int, AssetNetwork>
     */
    #[ORM\OneToMany(targetEntity: AssetNetwork::class, mappedBy: 'equipmentType')]
    private Collection $assetNetworks;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->assets = new ArrayCollection();
        $this->models = new ArrayCollection();
        $this->assetNetworks = new ArrayCollection();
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

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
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

    /**
     * @return Collection<int, Asset>
     */
    public function getAssets(): Collection
    {
        return $this->assets;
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
            $model->setAssetType($this);
        }

        return $this;
    }

    public function removeModel(Model $model): static
    {
        if ($this->models->removeElement($model)) {
            // set the owning side to null (unless already changed)
            if ($model->getAssetType() === $this) {
                $model->setAssetType(null);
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
            $assetNetwork->setEquipmentType($this);
        }

        return $this;
    }

    public function removeAssetNetwork(AssetNetwork $assetNetwork): static
    {
        if ($this->assetNetworks->removeElement($assetNetwork)) {
            // set the owning side to null (unless already changed)
            if ($assetNetwork->getEquipmentType() === $this) {
                $assetNetwork->setEquipmentType(null);
            }
        }

        return $this;
    }
}
