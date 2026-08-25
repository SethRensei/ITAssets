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

    #[ORM\Column(length: 50, unique: true)]
    #[Assert\NotBlank(message: 'L\'ICCID est obligatoire.')]
    #[Assert\Regex(
        pattern: '/^[0-9]{19,22}$/',
        message: 'Format invalide. L\'ICCID doit contenir 19 ou 22 chiffres.'
    )]
    private ?string $iccid = null; // Integrated Circuit Card ID = numéro de série de la puce/circuit intégré

    #[ORM\Column(enumType: SimStatutEnum::class)]
    #[Assert\NotBlank(message: 'Le statut de la SIM est obligatoire.')]
    private ?SimStatutEnum $sim_status = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Regex(
        pattern: '/^[0-9]{4}$/',
        message: 'Format invalide. Le code PIN doit contenir 4 chiffres.'
    )]
    private ?string $pin_code = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Regex(
        pattern: '/^[0-9]{4}$/',
        message: 'Format invalide. Le code PIN-2 doit contenir 4 chiffres.'
    )]
    private ?string $pin_code_2 = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Regex(
        pattern: '/^[0-9]{4}$/',
        message: 'Format invalide. Le code PUK doit contenir 4 chiffres.'
    )]
    private ?string $puk_code = null;

    #[ORM\Column(length: 20, nullable: true)]
    #[Assert\Regex(
        pattern: '/^[0-9]{4}$/',
        message: 'Format invalide. Le code PUK-2 doit contenir 4 chiffres.'
    )]
    private ?string $puk_code_2 = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $activate_at = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $notes = null;

    #[ORM\ManyToOne(inversedBy: 'simCards')]
    private ?Package $package = null;

    #[ORM\ManyToOne(inversedBy: 'simCards')]
    private ?Status $status = null;

    #[ORM\ManyToOne(inversedBy: 'simCards')]
    private ?Service $service = null;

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

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
        $this->assignments = new ArrayCollection();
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

    public function getIccid(): ?string
    {
        return $this->iccid;
    }

    public function setIccid(?string $iccid): static
    {
        $this->iccid = $iccid;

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

    public function getPinCode(): ?string
    {
        return $this->pin_code;
    }

    public function setPinCode(?string $pin_code): static
    {
        $this->pin_code = $pin_code;

        return $this;
    }

    public function getPinCode2(): ?string
    {
        return $this->pin_code_2;
    }

    public function setPinCode2(?string $pin_code_2): static
    {
        $this->pin_code_2 = $pin_code_2;

        return $this;
    }

    public function getPukCode(): ?string
    {
        return $this->puk_code;
    }

    public function setPukCode(?string $puk_code): static
    {
        $this->puk_code = $puk_code;

        return $this;
    }

    public function getPukCode2(): ?string
    {
        return $this->puk_code_2;
    }

    public function setPukCode2(?string $puk_code_2): static
    {
        $this->puk_code_2 = $puk_code_2;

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

    public function getPackage(): ?Package
    {
        return $this->package;
    }

    public function setPackage(?Package $package): static
    {
        $this->package = $package;

        return $this;
    }

    public function getOperator(): ?Supplier
    {
        return $this->package?->getOperator();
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
}
