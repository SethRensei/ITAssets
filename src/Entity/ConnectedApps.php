<?php

namespace App\Entity;

use App\Repository\ConnectedAppsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ConnectedAppsRepository::class)]
#[UniqueEntity(fields: ['name'], message: "Une application avec ce nom existe déjà.")]
class ConnectedApps
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: "Le nom est obligatoire.")]
    #[Assert\Length(max: 120)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 5000)]
    private ?string $description = null;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank(message: "L'URL est obligatoire.")]
    #[Assert\Length(max: 500)]
    #[Assert\Url(
        protocols: ['http', 'https'],
        message: "L'URL doit être une adresse HTTP ou HTTPS valide."
    )]
    private ?string $url = null;

    #[ORM\Column]
    private bool $is_active = true;

    #[ORM\Column]
    private ?\DateTimeImmutable $created_at = null;

    #[ORM\ManyToOne(inversedBy: 'connectedApps')]
    #[ORM\JoinColumn(name: 'created_by')]
    private ?User $created_by = null;

    /**
     * @var Collection<int, UserAppAccess>
     */
    #[ORM\OneToMany(targetEntity: UserAppAccess::class, mappedBy: 'application')]
    private Collection $userAppAccesses;

    public function __construct()
    {
        $this->userAppAccesses = new ArrayCollection();
        $this->created_at = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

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

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(string $url): static
    {
        $this->url = $url;

        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->is_active;
    }

    public function setIsActive(bool $is_active): static
    {
        $this->is_active = $is_active;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->created_at;
    }

    public function setCreatedAt(\DateTimeImmutable $created_at): static
    {
        $this->created_at = $created_at;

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

    /**
     * @return Collection<int, UserAppAccess>
     */
    public function getUserAppAccesses(): Collection
    {
        return $this->userAppAccesses;
    }

    public function addUserAppAccess(UserAppAccess $userAppAccess): static
    {
        if (!$this->userAppAccesses->contains($userAppAccess)) {
            $this->userAppAccesses->add($userAppAccess);
            $userAppAccess->setApplication($this);
        }

        return $this;
    }

    public function removeUserAppAccess(UserAppAccess $userAppAccess): static
    {
        if ($this->userAppAccesses->removeElement($userAppAccess)) {
            // set the owning side to null (unless already changed)
            if ($userAppAccess->getApplication() === $this) {
                $userAppAccess->setApplication(null);
            }
        }

        return $this;
    }
}
