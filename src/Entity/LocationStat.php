<?php

namespace App\Entity;

use App\Repository\LocationStatRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: LocationStatRepository::class)]
class LocationStat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?int $location_id = null;

    #[ORM\Column(length: 170, nullable: true)]
    private ?string $location_name = null;

    #[ORM\Column(nullable: true)]
    private ?int $year = null;

    #[ORM\Column(nullable: true)]
    private ?int $month = null;

    #[ORM\Column(nullable: true)]
    private ?int $totalImpressions = null;

    #[ORM\Column(nullable: true)]
    private ?int $eniTotalMonth = null;

    #[ORM\Column(nullable: true)]
    private ?float $percentage = null;

    #[ORM\Column(nullable: true)]
    private ?int $printerCount = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLocationId(): ?int
    {
        return $this->location_id;
    }

    public function setLocationId(?int $location_id): static
    {
        $this->location_id = $location_id;

        return $this;
    }

    public function getLocationName(): ?string
    {
        return $this->location_name;
    }

    public function setLocationName(?string $location_name): static
    {
        $this->location_name = $location_name;

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(?int $year): static
    {
        $this->year = $year;

        return $this;
    }

    public function getMonth(): ?int
    {
        return $this->month;
    }

    public function setMonth(?int $month): static
    {
        $this->month = $month;

        return $this;
    }

    public function getTotalImpressions(): ?int
    {
        return $this->totalImpressions;
    }

    public function setTotalImpressions(?int $totalImpressions): static
    {
        $this->totalImpressions = $totalImpressions;

        return $this;
    }

    public function getEniTotalMonth(): ?int
    {
        return $this->eniTotalMonth;
    }

    public function setEniTotalMonth(?int $eniTotalMonth): static
    {
        $this->eniTotalMonth = $eniTotalMonth;

        return $this;
    }

    public function getPercentage(): ?float
    {
        return $this->percentage;
    }

    public function setPercentage(?float $percentage): static
    {
        $this->percentage = $percentage;

        return $this;
    }

    public function getPrinterCount(): ?int
    {
        return $this->printerCount;
    }

    public function setPrinterCount(?int $printerCount): static
    {
        $this->printerCount = $printerCount;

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

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }
}
