<?php

namespace App\Entity;

use App\Repository\ReportingPeriodRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ReportingPeriodRepository::class)]
class ReportingPeriod
{
    #[Groups(['reporting_period:read'])]
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Groups(['reporting_period:read'])]
    #[ORM\Column]
    private ?int $year = null;

    /**
     * Mois de 1 à 12.
     * null = période annuelle.
     */
    #[Groups(['reporting_period:read'])]
    #[ORM\Column(nullable: true)]
    private ?int $month = null;

    #[Groups(['reporting_period:read'])]
    #[ORM\Column(length: 50)]
    private ?string $status = 'OPEN';

    #[Groups(['reporting_period:read'])]
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $validatedAt = null;

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(?string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getValidatedAt(): ?\DateTimeImmutable
    {
        return $this->validatedAt;
    }

    public function setValidatedAt(?\DateTimeImmutable $validatedAt): static
    {
        $this->validatedAt = $validatedAt;

        return $this;
    }
}

