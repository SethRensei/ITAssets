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

    /** Items added pour le rapprochement massif des SIMs ayant statut INEXISTENT 
     * lors de l'import du file for assignation
    */
    /** @var array{linked: int, not_attributed: int, ambiguous: int, conflicts: int, messages: string[]}|null */
    public ?array $reconciliation = null;

    /** Set when the automatic reconciliation failed after the assignments were saved. */
    public ?string $reconciliationError = null;

    /** Accumulates the summaries when an import calls the reconciliation more than once. */
    public function addReconciliation(array $summary): void
    {
        if ($this->reconciliation === null) {
            $this->reconciliation = $summary;

            return;
        }

        foreach (['linked', 'not_attributed', 'ambiguous', 'conflicts'] as $key) {
            $this->reconciliation[$key] += $summary[$key];
        }
        array_push($this->reconciliation['messages'], ...$summary['messages']);
    }
}