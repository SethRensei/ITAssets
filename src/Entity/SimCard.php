<?php

namespace App\Entity;

use App\Enum\SimStatutEnum;
use App\Repository\SimCardRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: SimCardRepository::class)]
#[UniqueEntity(fields: ['phone'], message: "Ce numéro de téléphone existe déjà.")]
class SimCard
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 25, unique: true)]
    #[Assert\NotBlank(message: 'Le numéro de téléphone est obligatoire.')]
    #[Assert\Regex(
        pattern: '/^\+?(?=[0-9 ]{9,20}$)(?:[0-9]+(?: [0-9]+)*)$/',
        message: 'Format invalide. Le numéro de téléphone doit contenir entre 9 et 20 chiffres, avec un préfixe optionnel + et des espaces optionnels entre les groupes.'
    )]
    private ?string $phone = null; // (MSISDN)

    #[ORM\Column(enumType: SimStatutEnum::class)]
    #[Assert\NotBlank(message: 'Le statut de la SIM est obligatoire.')]
    private ?SimStatutEnum $sim_status = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $activate_at = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $notes = null;

    #[ORM\ManyToOne(inversedBy: 'simCards')]
    private ?Status $status = null;

    #[ORM\ManyToOne(inversedBy: 'simCards')]
    private ?Service $service = null;

    #[ORM\ManyToOne(inversedBy: 'simCards')]
    #[ORM\JoinColumn(name: 'operator')]
    private ?Supplier $operator = null;

    #[ORM\ManyToOne(inversedBy: 'simCards')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, options: ["default" => "CURRENT_TIMESTAMP"])]
    private ?\DateTimeImmutable $created_at = null;

    /**
     * @var Collection<int, Assignment>
     */
    #[ORM\OneToMany(targetEntity: Assignment::class, mappedBy: 'simCard')]
    #[ORM\OrderBy(['assigned_at' => 'DESC'])]
    private Collection $assignments;

    /**
     * @var Collection<int, SimBundle>
     */
    #[ORM\ManyToMany(targetEntity: SimBundle::class, mappedBy: 'sims')]
    private Collection $simBundles;

    /**
     * @var Collection<int, MonthlyUsage>
     */
    #[ORM\OneToMany(targetEntity: MonthlyUsage::class, mappedBy: 'simCard')]
    private Collection $monthlyUsages;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->assignments = new ArrayCollection();
        $this->simBundles = new ArrayCollection();
        $this->monthlyUsages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = trim($phone);

        return $this;
    }

    public function getSimStatus(): ?SimStatutEnum
    {
        return $this->sim_status;
    }

    public function setSimStatus(?SimStatutEnum $sim_status): static
    {
        $this->sim_status = $sim_status;

        return $this;
    }

    public function getActivateAt(): ?\DateTimeImmutable
    {
        return $this->activate_at;
    }

    public function setActivateAt(?\DateTimeImmutable $activate_at): static
    {
        $this->activate_at = $activate_at;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }

    public function getStatus(): ?Status
    {
        return $this->status;
    }

    public function setStatus(?Status $status): static
    {
        $this->status = $status;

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

    public function getOperator(): ?Supplier
    {
        return $this->operator;
    }

    public function setOperator(?Supplier $operator): static
    {
        $this->operator = $operator;

        return $this;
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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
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
            $assignment->setSimCard($this);
        }

        return $this;
    }

    public function removeAssignment(Assignment $assignment): static
    {
        if ($this->assignments->removeElement($assignment)) {
            // set the owning side to null (unless already changed)
            if ($assignment->getSimCard() === $this) {
                $assignment->setSimCard(null);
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
            $simBundle->addSim($this);
        }

        return $this;
    }

    public function removeSimBundle(SimBundle $simBundle): static
    {
        if ($this->simBundles->removeElement($simBundle)) {
            $simBundle->removeSim($this);
        }

        return $this;
    }
    /* Récupérer le bundle actuel pour déterminer  lequel est actif 
                Une Sim peut avoir plusieurs bundles, seul l'actif est pris en compte
        */
    public function getCurrentBundle(): ?SimBundle
    {
        foreach ($this->simBundles as $bundle) {
            if ($bundle->isStatus()) {
                return $bundle;
            }
        }

        return $this->simBundles->first() ?: null;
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
            $monthlyUsage->setSimCard($this);
        }

        return $this;
    }

    public function removeMonthlyUsage(MonthlyUsage $monthlyUsage): static
    {
        if ($this->monthlyUsages->removeElement($monthlyUsage)) {
            // set the owning side to null (unless already changed)
            if ($monthlyUsage->getSimCard() === $this) {
                $monthlyUsage->setSimCard(null);
            }
        }

        return $this;
    }
    /** Pour le rapprochement massif des Sim avec status_code = ATR dans Consommation mensuelle
     * updated le 06.11.26
     */
    public const RECONCILABLE_STATUS = 'ATR';

    public function isReconcilable(): bool
    {
        return $this->status?->getCode() === self::RECONCILABLE_STATUS;
    }
}
