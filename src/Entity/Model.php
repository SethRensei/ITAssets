<?php

namespace App\Entity;

use App\Repository\ModelRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ModelRepository::class)]
class Model
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: "Le nom du model est obligatoire.")]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne(inversedBy: 'models')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotBlank(message: "La marque est obligatoire.")]
    private ?Brand $brand = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'models')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    /**
     * @var Collection<int, Asset>
     */
    #[ORM\OneToMany(targetEntity: Asset::class, mappedBy: 'model')]
    private Collection $assets;

    #[ORM\ManyToOne(inversedBy: 'models')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotBlank(message: "Le type d'asset est obligatoire.")]
    private ?AssetType $assetType = null;

    /**
     * @var Collection<int, AssetNetwork>
     */
    #[ORM\OneToMany(targetEntity: AssetNetwork::class, mappedBy: 'model')]
    private Collection $id_model;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->assets = new ArrayCollection();
        $this->id_model = new ArrayCollection();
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

    public function getBrand(): ?Brand
    {
        return $this->brand;
    }

    public function setBrand(?Brand $brand): static
    {
        $this->brand = $brand;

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

    public function addAsset(Asset $asset): static
    {
        if (!$this->assets->contains($asset)) {
            $this->assets->add($asset);
            $asset->setModel($this);
        }

        return $this;
    }

    public function removeAsset(Asset $asset): static
    {
        if ($this->assets->removeElement($asset)) {
            // set the owning side to null (unless already changed)
            if ($asset->getModel() === $this) {
                $asset->setModel(null);
            }
        }

        return $this;
    }

    public function getAssetType(): ?AssetType
    {
        return $this->assetType;
    }

    public function setAssetType(?AssetType $assetType): static
    {
        $this->assetType = $assetType;

        return $this;
    }

    /**
     * @return Collection<int, AssetNetwork>
     */
    public function getIdModel(): Collection
    {
        return $this->id_model;
    }

    public function addIdModel(AssetNetwork $idModel): static
    {
        if (!$this->id_model->contains($idModel)) {
            $this->id_model->add($idModel);
            $idModel->setModel($this);
        }

        return $this;
    }

    public function removeIdModel(AssetNetwork $idModel): static
    {
        if ($this->id_model->removeElement($idModel)) {
            // set the owning side to null (unless already changed)
            if ($idModel->getModel() === $this) {
                $idModel->setModel(null);
            }
        }

        return $this;
    }
}
