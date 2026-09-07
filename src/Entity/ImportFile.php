<?php

namespace App\Entity;

use App\Repository\ImportFileRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: ImportFileRepository::class)]
#[ORM\Table(name: 'import_file')]
#[ORM\HasLifecycleCallbacks]
class ImportFile
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['import_file:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['import_file:read'])]
    private ?string $fileName = null;

    #[ORM\Column(length: 255)]
    #[Groups(['import_file:read'])]
    private ?string $originalName = null;

    #[ORM\Column(length: 20)]
    #[Groups(['import_file:read'])]
    private ?string $fileType = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Groups(['import_file:read'])]
    private ?string $filePath = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['import_file:read'])]
    private ?int $fileSize = null;

    #[ORM\Column]
    #[Groups(['import_file:read'])]
    private ?int $year = null;

    #[ORM\Column]
    #[Groups(['import_file:read'])]
    private ?int $month = null;

    #[ORM\Column(length: 20)]
    #[Groups(['import_file:read'])]
    private ?string $status = 'PENDING';

    #[ORM\Column]
    #[Groups(['import_file:read'])]
    private int $rowsCount = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['import_file:read'])]
    private ?string $errorMessage = null;

    #[ORM\Column]
    #[Groups(['import_file:read'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    #[Groups(['import_file:read'])]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->status = 'PENDING';
        $this->rowsCount = 0;

        $now = new \DateTimeImmutable();

        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();

        if ($this->createdAt === null) {
            $this->createdAt = $now;
        }

        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFileName(): ?string
    {
        return $this->fileName;
    }

    public function setFileName(string $fileName): static
    {
        $this->fileName = $fileName;

        return $this;
    }

    public function getOriginalName(): ?string
    {
        return $this->originalName;
    }

    public function setOriginalName(string $originalName): static
    {
        $this->originalName = $originalName;

        return $this;
    }

    public function getFileType(): ?string
    {
        return $this->fileType;
    }

    public function setFileType(string $fileType): static
    {
        $this->fileType = strtoupper($fileType);

        return $this;
    }

    public function getFilePath(): ?string
    {
        return $this->filePath;
    }

    public function setFilePath(?string $filePath): static
    {
        $this->filePath = $filePath;

        return $this;
    }

    public function getFileSize(): ?int
    {
        return $this->fileSize;
    }

    public function setFileSize(?int $fileSize): static
    {
        $this->fileSize = $fileSize;

        return $this;
    }

    public function getYear(): ?int
    {
        return $this->year;
    }

    public function setYear(int $year): static
    {
        $this->year = $year;

        return $this;
    }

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

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $status = strtoupper(trim($status));

        $allowedStatuses = [
            'PENDING',
            'SUCCESS',
            'FAILED',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Statut d import invalide : %s. Valeurs autorisées : %s',
                    $status,
                    implode(', ', $allowedStatuses)
                )
            );
        }

        $this->status = $status;

        return $this;
    }

    public function getRowsCount(): int
    {
        return $this->rowsCount;
    }

    public function setRowsCount(int $rowsCount): static
    {
        $this->rowsCount = max(0, $rowsCount);

        return $this;
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }

    public function setErrorMessage(?string $errorMessage): static
    {
        $this->errorMessage = $errorMessage;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(\DateTimeImmutable $updatedAt): static
    {
        $this->updatedAt = $updatedAt;

        return $this;
    }

    public function isPending(): bool
    {
        return $this->status === 'PENDING';
    }

    public function isSuccess(): bool
    {
        return $this->status === 'SUCCESS';
    }

    public function isFailed(): bool
    {
        return $this->status === 'FAILED';
    }

    public function markAsSuccess(int $rowsCount = 0): static
    {
        $this->status = 'SUCCESS';
        $this->rowsCount = max(0, $rowsCount);
        $this->errorMessage = null;

        return $this;
    }

    public function markAsFailed(string $message): static
    {
        $this->status = 'FAILED';
        $this->errorMessage = $message;

        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'fileName' => $this->fileName,
            'originalName' => $this->originalName,
            'fileType' => $this->fileType,
            'filePath' => $this->filePath,
            'fileSize' => $this->fileSize,
            'year' => $this->year,
            'month' => $this->month,
            'status' => $this->status,
            'rowsCount' => $this->rowsCount,
            'errorMessage' => $this->errorMessage,
            'createdAt' => $this->createdAt?->format(\DateTimeInterface::ATOM),
            'updatedAt' => $this->updatedAt?->format(\DateTimeInterface::ATOM),
        ];
    }
}

