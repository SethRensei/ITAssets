<?php

namespace App\Entity;

use App\Enum\SimStatutEnum;
use App\Repository\SimCardRepository;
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
    private ?string $phone = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message: 'L\'ICCID est obligatoire.')]
    #[Assert\Regex(
        pattern: '/^[0-9]{19,20}$/',
        message: 'Format invalide. L\'ICCID doit contenir 19 ou 20 chiffres.'
    )]
    private ?string $iccid = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Assert\Regex(
        pattern: '/^[0-9]{15}$/',
        message: 'Format invalide. L\'IMSI doit contenir 15 chiffres.'
    )]
    private ?string $imsi = null;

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

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $created_at = null;

    public function __construct()
    {
        $this->created_at = new \DateTimeImmutable();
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

    public function getImsi(): ?string
    {
        return $this->imsi;
    }

    public function setImsi(?string $imsi): static
    {
        $this->imsi = $imsi;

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
}
