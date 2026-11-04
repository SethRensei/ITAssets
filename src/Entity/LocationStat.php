<?php

namespace App\Entity;

use App\Repository\LocationStatRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: LocationStatRepository::class)]
#[ORM\Table(name: 'location_stat')]
#[ORM\UniqueConstraint(
    name: 'uniq_location_stat_period',
    columns: ['location_id', 'year', 'month']
)]
#[ORM\HasLifecycleCallbacks]
class LocationStat
{
    // ============================================================
    // ID
    // ============================================================

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private ?int $id = null;

    // ============================================================
    // LOCATION ID
    // ============================================================

    /**
     * Identifiant d'une unité organisationnelle de type Site.
     *
     * Correspond à :
     * ENI_CoreDB.dbo.org_units.org_id
     *
     * Seuls les enregistrements dont :
     *
     * unit_type = 'Site'
     *
     * peuvent être utilisés dans LocationStat.
     */
    #[ORM\Column(name: 'location_id')]
    #[Groups(['location_stat:read'])]
    private ?int $locationId = null;

    // ============================================================
    // PERIOD
    // ============================================================

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private ?int $year = null;

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private ?int $month = null;

    // ============================================================
    // STATISTICS
    // ============================================================

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private int $totalImpressions = 0;

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private int $eniTotalMonth = 0;

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private float $percentage = 0.0;

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private int $printerCount = 0;

    // ============================================================
    // DATES
    // ============================================================

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    #[Groups(['location_stat:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    // ============================================================
    // CONSTRUCTOR
    // ============================================================

    public function __construct()
    {
        $now = new \DateTimeImmutable();

        $this->totalImpressions = 0;
        $this->eniTotalMonth = 0;
        $this->percentage = 0.0;
        $this->printerCount = 0;

        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    // ============================================================
    // LIFECYCLE
    // ============================================================

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();

        if ($this->createdAt === null) {
            $this->createdAt = $now;
        }

        $this->updatedAt = $now;

        $this->calculatePercentage();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();

        $this->calculatePercentage();
    }

    // ============================================================
    // ID
    // ============================================================

    public function getId(): ?int
    {
        return $this->id;
    }

    // ============================================================
    // LOCATION ID
    // ============================================================

    public function getLocationId(): ?int
    {
        return $this->locationId;
    }

    public function setLocationId(int $locationId): static
    {
        if ($locationId <= 0) {
            throw new \InvalidArgumentException(
                'L\'ID du site doit être supérieur à 0.'
            );
        }

        $this->locationId = $locationId;

        return $this;
    }

    // ============================================================
    // YEAR
    // ============================================================

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        if ($year < 2000 || $year > 2100) {
            throw new \InvalidArgumentException(
                'L\'année doit être comprise entre 2000 et 2100.'
            );
        }

        $this->year = $year;

        return $this;
    }

    // ============================================================
    // MONTH
    // ============================================================

    public function getMonth(): ?int
    {
        return $this->month;
    }

    public function setMonth(int $month): static
    {
        if ($month < 1 || $month > 12) {
            throw new \InvalidArgumentException(
                'Le mois doit être compris entre 1 et 12.'
            );
        }

        $this->month = $month;

        return $this;
    }

    // ============================================================
    // TOTAL IMPRESSIONS
    // ============================================================

    public function getTotalImpressions(): int
    {
        return $this->totalImpressions;
    }

    public function setTotalImpressions(int $totalImpressions): static
    {
        $this->totalImpressions = max(0, $totalImpressions);

        $this->calculatePercentage();

        return $this;
    }

    // ============================================================
    // ENI TOTAL MONTH
    // ============================================================

    public function getEniTotalMonth(): int
    {
        return $this->eniTotalMonth;
    }

    public function setEniTotalMonth(int $eniTotalMonth): static
    {
        $this->eniTotalMonth = max(0, $eniTotalMonth);

        $this->calculatePercentage();

        return $this;
    }

    // ============================================================
    // PERCENTAGE
    // ============================================================

    public function getPercentage(): float
    {
        return $this->percentage;
    }

    /**
     * Le pourcentage est calculé automatiquement.
     *
     * Il ne devrait normalement pas être envoyé depuis le frontend.
     */
    public function setPercentage(float $percentage): static
    {
        $this->percentage = max(0, $percentage);

        return $this;
    }

    /**
     * Calcul :
     *
     * totalImpressions / eniTotalMonth * 100
     */
    public function calculatePercentage(): static
    {
        if ($this->eniTotalMonth <= 0) {
            $this->percentage = 0.0;

            return $this;
        }

        $this->percentage = round(
            ($this->totalImpressions / $this->eniTotalMonth) * 100,
            2
        );

        return $this;
    }

    // ============================================================
    // PRINTER COUNT
    // ============================================================

    public function getPrinterCount(): int
    {
        return $this->printerCount;
    }

    public function setPrinterCount(int $printerCount): static
    {
        $this->printerCount = max(0, $printerCount);
        $this->printerCount = max(0, $printerCount);

        return $this;
    }

    // ============================================================
    // CREATED AT
    // ============================================================

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    // ============================================================
    // UPDATED AT
    // ============================================================

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    // ============================================================
    // PERIOD
    // ============================================================

    public function isSamePeriod(int $year, int $month): bool
    {
        return $this->year === $year
            && $this->month === $month;
    }

    // ============================================================
    // ARRAY
    // ============================================================

    /**
     * Transforme la statistique en tableau.
     *
     * $locationName est fourni par le service/contrôleur
     * qui connaît les locations, car Location est un DTO
     * et non une entité Doctrine.
     */
    public function toArray(?string $locationName = null): array
    {
        return [
            'id' => $this->id,

            'locationId' => $this->locationId,
            'locationName' => $locationName,

            'year' => $this->year,
            'month' => $this->month,

            'totalImpressions' => $this->totalImpressions,
            'eniTotalMonth' => $this->eniTotalMonth,
            'percentage' => $this->percentage,
            'printerCount' => $this->printerCount,

            'createdAt' => $this->createdAt?->format(
                \DateTimeInterface::ATOM
            ),

            'updatedAt' => $this->updatedAt?->format(
                \DateTimeInterface::ATOM
            ),
        ];
    }
}

