<?php

namespace App\DTO;

final class ImportResult
{
    /** @var string[] lignes rejetées */
    public array $errors = [];

    /** @var string[] lignes ignorées */
    public array $skippedMessages = [];

    public int $inserted = 0;
    public int $skipped = 0;
    public int $invalid = 0;

    // Détail des créations (utilisé par l'import des attributions)
    public int $typesCreated = 0;
    public int $brandsCreated = 0;
    public int $modelsCreated = 0;
    public int $assetsCreated = 0;

    public int $bundlesCreated = 0;
    public int $simsCreated = 0;

    public function reject(int $line, string $message): void
    {
        $this->invalid++;
        $this->errors[] = sprintf('Ligne rejetée %d : %s', $line, $message);
    }

    public function skip(int $line, string $message): void
    {
        $this->skipped++;
        $this->skippedMessages[] = sprintf('Ligne ignorée %d : %s', $line, $message);
    }
}