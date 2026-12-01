<?php

namespace App\Entity;

use App\Enum\AssetState;
use App\Enum\SimStatutEnum;
use App\Repository\AssetNetworkRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AssetNetworkRepository::class)]
class AssetNetwork
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    private ?string $hostname = null;

    #[ORM\Column(length: 15, nullable: true)]
    private ?string $ipAddress = null;

    #[ORM\ManyToOne(inversedBy: 'id_model')]
    private ?Model $model = null;

    #[ORM\Column(length: 35, nullable: true)]
    private ?string $serialNumber = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $IOSVersion = null;

    #[ORM\Column(enumType: AssetState::class)]
    private ?AssetState $status = null;

    #[ORM\Column(length: 120)]
    private ?string $site = null;

    #[ORM\Column(length: 120, nullable: true)]
    private ?string $subSite = null;

    #[ORM\Column(nullable: true, enumType: SimStatutEnum::class)]
    private ?SimStatutEnum $statusSmartNet = null;

    #[ORM\ManyToOne(inversedBy: 'assetNetworks')]
    #[ORM\JoinColumn(nullable: false)]
    private ?AssetType $equipmentType = null;

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $macAddress = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $endOfLife = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTime $endOfSupport = null;

    #[ORM\Column(length: 15, nullable: true)]
    private ?string $underWarranty = null;

    #[ORM\Column(length: 15, nullable: true)]
    private ?string $warrantyExpired = null;

    #[ORM\Column(length: 15, nullable: true)]
    private ?string $warrantyType = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Brand $brand = null;

    #[ORM\ManyToOne(inversedBy: 'assetNetworks')]
    private ?User $createdBy = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $acquiredAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHostname(): ?string
    {
        return $this->hostname;
    }

    public function setHostname(string $hostname): static
    {
        $this->hostname = $hostname;

        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): static
    {
        $this->ipAddress = $ipAddress;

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

    public function getSerialNumber(): ?string
    {
        return $this->serialNumber;
    }

    public function setSerialNumber(?string $serialNumber): static
    {
        $this->serialNumber = $serialNumber;

        return $this;
    }

    public function getIOSVersion(): ?string
    {
        return $this->IOSVersion;
    }

    public function setIOSVersion(?string $IOSVersion): static
    {
        $this->IOSVersion = $IOSVersion;

        return $this;
    }

    public function getStatus(): ?AssetState
    {
        return $this->status;
    }

    public function setStatus(AssetState $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getSite(): ?string
    {
        return $this->site;
    }

    public function setSite(string $site): static
    {
        $this->site = $site;

        return $this;
    }

    public function getSubSite(): ?string
    {
        return $this->subSite;
    }

    public function setSubSite(?string $subSite): static
    {
        $this->subSite = $subSite;

        return $this;
    }

    public function getStatusSmartNet(): ?SimStatutEnum
    {
        return $this->statusSmartNet;
    }

    public function setStatusSmartNet(?SimStatutEnum $statusSmartNet): static
    {
        $this->statusSmartNet = $statusSmartNet;

        return $this;
    }

    public function getEquipmentType(): ?AssetType
    {
        return $this->equipmentType;
    }

    public function setEquipmentType(?AssetType $equipmentType): static
    {
        $this->equipmentType = $equipmentType;

        return $this;
    }

    public function getMacAddress(): ?string
    {
        return $this->macAddress;
    }

    public function setMacAddress(?string $macAddress): static
    {
        $this->macAddress = $macAddress;

        return $this;
    }

    public function getEndOfLife(): ?\DateTime
    {
        return $this->endOfLife;
    }

    public function setEndOfLife(?\DateTime $endOfLife): static
    {
        $this->endOfLife = $endOfLife;

        return $this;
    }

    public function getEndOfSupport(): ?\DateTime
    {
        return $this->endOfSupport;
    }

    public function setEndOfSupport(?\DateTime $endOfSupport): static
    {
        $this->endOfSupport = $endOfSupport;

        return $this;
    }

    public function getUnderWarranty(): ?string
    {
        return $this->underWarranty;
    }

    public function setUnderWarranty(?string $underWarranty): static
    {
        $this->underWarranty = $underWarranty;

        return $this;
    }

    public function getWarrantyExpired(): ?string
    {
        return $this->warrantyExpired;
    }

    public function setWarrantyExpired(?string $warrantyExpired): static
    {
        $this->warrantyExpired = $warrantyExpired;

        return $this;
    }

    public function getWarrantyType(): ?string
    {
        return $this->warrantyType;
    }

    public function setWarrantyType(?string $warrantyType): static
    {
        $this->warrantyType = $warrantyType;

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

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getAcquiredAt(): ?\DateTimeImmutable
    {
        return $this->acquiredAt;
    }

    public function setAcquiredAt(?\DateTimeImmutable $acquiredAt): static
    {
        $this->acquiredAt = $acquiredAt;

        return $this;
    }
}
