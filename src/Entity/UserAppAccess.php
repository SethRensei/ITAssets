<?php

namespace App\Entity;

use App\Repository\UserAppAccessRepository;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;

#[ORM\Entity(repositoryClass: UserAppAccessRepository::class)]
#[ORM\Table(name: 'user_app_access')]
#[ORM\UniqueConstraint(name: 'UNIQ_USER_APP_ACCESS', columns: ['user_id', 'application_id'])]
class UserAppAccess
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'userAppAccesses')]
    #[ORM\JoinColumn(name: 'user_id', nullable: false)]
    private ?User $account = null;

    #[ORM\ManyToOne(inversedBy: 'userAppAccesses')]
    #[ORM\JoinColumn(nullable: false)]
    private ?ConnectedApps $application = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $notif_sent_at = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $granted_at;

    #[ORM\ManyToOne(inversedBy: 'createAppAccesses')]
    private ?User $created_by = null;

    public function __construct()
    {
        $this->granted_at = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAccount(): ?User
    {
        return $this->account;
    }

    public function setAccount(?User $account): static
    {
        $this->account = $account;

        return $this;
    }

    public function getApplication(): ?ConnectedApps
    {
        return $this->application;
    }

    public function setApplication(?ConnectedApps $application): static
    {
        $this->application = $application;

        return $this;
    }

    public function getNotifSentAt(): ?\DateTimeImmutable
    {
        return $this->notif_sent_at;
    }

    public function setNotifSentAt(?\DateTimeImmutable $notifSentAt): static
    {
        $this->notif_sent_at = $notifSentAt;

        return $this;
    }

    public function getGrantedAt(): \DateTimeImmutable
    {
        return $this->granted_at;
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
}
