<?php

namespace App\Entity;

use App\Repository\PrinterStatRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PrinterStatRepository::class)]
#[ORM\HasLifecycleCallbacks]
class PrinterStat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['printer_stat:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'printerStats')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['printer_stat:read'])]
    private ?Printer $printer = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?int $year = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?int $month = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?int $bwImpressions = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?int $colorImpressions = null;



    #[ORM\Column(nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?int $totalImpressions = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?string $sourceType = null;

    #[ORM\Column(name: 'dept_id', nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?int $deptId = null;

    #[ORM\Column(name: 'dept_name', length: 255, nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?string $deptName = null;
    #[ORM\Column(name: 'dep_code', length: 50, nullable: true)]
    #[Groups(['printer_stat:read'])]
    private ?string $depCode = null;

    

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $updatedAt = null;

    #[Groups(['printer_stat:read'])]
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fullname = null;

    public function __construct()
    {
        $now = new \DateTimeImmutable();

        $this->createdAt = $now;
        $this->updatedAt = $now;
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

    public function getDeptId(): ?int
    {
        return $this->deptId;
    }

    public function setDeptId(?int $deptId): self
    {
        $this->deptId = $deptId;

        return $this;
    }

    public function getDeptName(): ?string
    {
        return $this->deptName;
    }

    public function setDeptName(?string $deptName): self
    {
        $this->deptName = $deptName;

        return $this;
    }

    public function getDepCode(): ?string
    {
        return $this->depCode;
    }

    public function setDepCode(?string $depCode): self
    {
        $this->depCode = $depCode;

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

    public function getFullname(): ?string
    {
        return $this->fullname;
    }

    public function setFullname(?string $fullname): static
    {
        $this->fullname = $fullname;

        return $this;
    }
}