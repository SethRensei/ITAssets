<?php

namespace App\Entity;

use App\Repository\PrinterRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: PrinterRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Printer
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['printer:read', 'printer_stat:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['printer:read', 'printer_stat:read'])]
    private ?string $name = null;

    #[ORM\Column(length: 170, nullable: true)]
    #[Groups(['printer:read'])]
    private ?string $ipAddress = null;

    #[ORM\Column(length: 170, nullable: true)]
    #[Groups(['printer:read'])]
    private ?string $model = null;

    /**
     * External LocationDTO identifier.
     */
    #[ORM\Column(nullable: true)]
    #[Groups(['printer:read', 'printer_stat:read'])]
    private ?int $locationId = null;

    #[ORM\Column(length: 170, nullable: true)]
    #[Groups(['printer:read', 'printer_stat:read'])]
    private ?string $locationName = null;

    #[ORM\Column(length: 170, nullable: true)]
    #[Groups(['printer:read', 'printer_stat:read'])]
    private ?string $dep_code = null;

    /**
     * Snapshot of location name.
     */
    #[ORM\Column(length: 170, nullable: true)]
    #[Groups(['printer:read'])]
    private ?string $locationSnapshot = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['printer:read'])]
    private ?bool $status = true;

    #[ORM\Column(nullable: true)]
    #[Groups(['printer:read'])]
    private ?int $counterTotal = 0;

    #[ORM\Column]
    #[Groups(['printer:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    #[Groups(['printer:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    /**
     * @var Collection<int, PrinterStat>
     */
    #[ORM\OneToMany(
        targetEntity: PrinterStat::class,
        mappedBy: 'printer'
    )]
    private Collection $printerStats;

    #[ORM\Column(length: 200, nullable: true)]
    #[Groups(['printer:read'])]
    private ?string $Serial_Number = null;

    #[Groups(['printer:read', 'printer_stat:read'])]
    #[ORM\Column(nullable: true)]
    private ?int $dept_id = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Groups(['printer:read', 'printer_stat:read'])]
    private ?string $deptName = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
        $this->printerStats = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getIpAddress(): ?string
    {
        return $this->ipAddress;
    }

    public function setIpAddress(?string $ipAddress): self
    {
        $this->ipAddress = $ipAddress;

        return $this;
    }

    public function getModel(): ?string
    {
        return $this->model;
    }

    public function setModel(?string $model): self
    {
        $this->model = $model;

        return $this;
    }

    public function getLocationId(): ?int
    {
        return $this->locationId;
    }

    public function setLocationId(?int $locationId): self
    {
        $this->locationId = $locationId;

        return $this;
    }

    public function getLocationName(): ?string
    {
        return $this->locationName;
    }

    public function setLocationName(?string $locationName): self
    {
        $this->locationName = $locationName;

        return $this;
    }
    public function setDepCode(?string $depCode): self
    {
        $this->dep_code = $depCode;

        return $this;
    }

    public function getLocationSnapshot(): ?string
    {
        return $this->locationSnapshot;
    }

    public function setLocationSnapshot(?string $locationSnapshot): self
    {
        $this->locationSnapshot = $locationSnapshot;

        return $this;
    }

    public function isStatus(): ?bool
    {
        return $this->status;
    }

    public function setStatus(?bool $status): self
    {
        $this->status = $status;

        return $this;
    }

    public function getCounterTotal(): ?int
    {
        return $this->counterTotal;
    }

    public function setCounterTotal(?int $counterTotal): self
    {
        $this->counterTotal = $counterTotal;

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

    /**
     * @return Collection<int, PrinterStat>
     */
    public function getPrinterStats(): Collection
    {
        return $this->printerStats;
    }

    public function addPrinterStat(PrinterStat $printerStat): self
    {
        if (!$this->printerStats->contains($printerStat)) {
            $this->printerStats->add($printerStat);
            $printerStat->setPrinter($this);
        }

        return $this;
    }

    public function removePrinterStat(PrinterStat $printerStat): self
    {
        if ($this->printerStats->removeElement($printerStat)) {
            if ($printerStat->getPrinter() === $this) {
                $printerStat->setPrinter(null);
            }
        }

        return $this;
    }

    public function getSerialNumber(): ?string
    {
        return $this->Serial_Number;
    }

    public function setSerialNumber(?string $serialNumber): self
    {
        $this->Serial_Number = $serialNumber;

        return $this;
    }

    public function getDeptId(): ?int
    {
        return $this->dept_id;
    }

    public function setDeptId(?int $dept_id): static
    {
        $this->dept_id = $dept_id;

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
        return $this->dep_code;
    }

}
