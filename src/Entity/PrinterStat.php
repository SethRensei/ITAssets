<?php

namespace App\Entity;

use App\Repository\PrinterStatRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PrinterStatRepository::class)]
class PrinterStat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'printerStats')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Printer $printer = null;

    #[ORM\Column(nullable: true)]
    private ?int $year = null;

    #[ORM\Column(nullable: true)]
    private ?int $month = null;

    #[ORM\Column(nullable: true)]
    private ?int $bwImpressions = null;

    #[ORM\Column(nullable: true)]
    private ?int $colorImpressions = null;

    #[ORM\Column(nullable: true)]
    private ?int $totalImpressions = null;

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $sourceType = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPrinter(): ?Printer
    {
        return $this->printer;
    }

    public function setPrinter(?Printer $printer): self
    {
        $this->printer = $printer;

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(?int $year): self
    {
        $this->year = $year;

        return $this;
    }

    public function getMonth(): ?int
    {
        return $this->month;
    }

    public function setMonth(?int $month): self
    {
        $this->month = $month;

        return $this;
    }

    public function getBwImpressions(): ?int
    {
        return $this->bwImpressions;
    }

    public function setBwImpressions(?int $bwImpressions): self
    {
        $this->bwImpressions = $bwImpressions;

        return $this;
    }

    public function getColorImpressions(): ?int
    {
        return $this->colorImpressions;
    }

    public function setColorImpressions(?int $colorImpressions): self
    {
        $this->colorImpressions = $colorImpressions;

        return $this;
    }

    public function getTotalImpressions(): ?int
    {
        return $this->totalImpressions;
    }

    public function setTotalImpressions(?int $totalImpressions): self
    {
        $this->totalImpressions = $totalImpressions;

        return $this;
    }

    public function getSourceType(): ?string
    {
        return $this->sourceType;
    }

    public function setSourceType(?string $sourceType): self
    {
        $this->sourceType = $sourceType;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): self
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}