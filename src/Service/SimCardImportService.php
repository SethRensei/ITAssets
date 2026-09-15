<?php

namespace App\Service;

use App\DTO\ImportResult;
use App\Entity\SimCard;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\SimStatutEnum;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;

class SimCardImportService
{
    private const BATCH_SIZE = 200;
    private const NUMERO_COLUMN_LABEL = 'NUMEROS';

    /**
     * Maps a normalized phone number prefix to a keyword used to search
     * the Supplier by name. Extend this array if new operators/prefixes
     * are introduced later.
     *
     * @var array<string, string>
     */
    private const PREFIX_OPERATOR_MAP = [
        '06' => 'mtn',
        '05' => 'airtel',
    ];

    /**
     * In-memory cache to avoid re-querying the same operator keyword
     * for every single row (e.g. 5000 rows starting with "06" should
     * hit the DB once for "mtn", not 5000 times).
     *
     * @var array<string, ?Supplier>
     */
    private array $operatorCache = [];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function importFromFile(string $filePath, ?User $createdBy): ImportResult
    {
        $result = new ImportResult();
        $this->operatorCache = []; // reset cache for each import run

        $sheet = IOFactory::load($filePath)->getActiveSheet();
        $rows = $sheet->toArray(null, true, true, true); // keys A, B, C...

        $header = array_shift($rows);
        $numeroColKey = array_search(self::NUMERO_COLUMN_LABEL, $header, true);

        if ($numeroColKey === false) {
            $result->errors[] = sprintf('Colonne "%s" introuvable dans le fichier.', self::NUMERO_COLUMN_LABEL);
            return $result;
        }

        // Preload existing phone numbers to avoid an N+1 query per row
        $existingNumbers = array_flip(
            $this->em->createQueryBuilder()
                ->select('s.phone')
                ->from(SimCard::class, 's')
                ->getQuery()
                ->getSingleColumnResult()
        );

        $batchCounter = 0;

        foreach ($rows as $lineNumber => $row) {
            $rawNumero = trim((string) ($row[$numeroColKey] ?? ''));

            if ($rawNumero === '') {
                continue; // empty row, ignore silently
            }

            $numero = $this->normalizeNumero($rawNumero);

            if (!$this->isValidNumero($numero)) {
                $result->invalid++;
                $result->errors[] = sprintf('Ligne %d : numéro invalide "%s"', $lineNumber, $rawNumero);
                continue;
            }

            if (isset($existingNumbers[$numero])) {
                $result->skipped++;
                continue;
            }
            $existingNumbers[$numero] = true; // avoid duplicates within the file itself

            $simCard = new SimCard();
            $simCard->setPhone($numero);
            $simCard->setSimStatus(SimStatutEnum::INACTIVE);
            $simCard->setOperator($this->resolveOperator($numero));
            $simCard->setCreatedBy($createdBy);

            $this->em->persist($simCard);
            $result->inserted++;
            $batchCounter++;

            if ($batchCounter >= self::BATCH_SIZE) {
                $this->em->flush();
                $this->em->clear();
                $this->operatorCache = []; // entities in cache would be detached by clear()
                $batchCounter = 0;
            }
        }

        $this->em->flush();
        $this->em->clear();

        return $result;
    }

    private function normalizeNumero(string $numero): string
    {
        // Remove internal whitespace (e.g. "67 355 301")
        $numero = preg_replace('/\s+/', '', $numero);

        // Congo numbering convention: prepend a leading 0 unless already
        // starting with 0 or an international +
        if (!str_starts_with($numero, '0') && !str_starts_with($numero, '+')) {
            $numero = '0' . $numero;
        }

        return $numero;
    }

    private function isValidNumero(string $numero): bool
    {
        return (bool) preg_match('/^\+?[0-9]+$/', $numero);
    }

    /**
     * Resolves the Supplier matching the phone number prefix, or null
     * if no rule matches or no matching Supplier exists in DB.
     */
    private function resolveOperator(string $numero): ?Supplier
    {
        $prefix = substr($numero, 0, 2);

        $keyword = self::PREFIX_OPERATOR_MAP[$prefix] ?? null;
        if ($keyword === null) {
            return null;
        }

        // Reuse the cached result if this keyword was already resolved
        if (array_key_exists($keyword, $this->operatorCache)) {
            return $this->operatorCache[$keyword];
        }

        $supplier = $this->em->createQueryBuilder()
            ->select('s')
            ->from(Supplier::class, 's')
            ->where('LOWER(s.name) LIKE :keyword')
            ->setParameter('keyword', '%' . strtolower($keyword) . '%')
            ->setMaxResults(1) // take the first one if several match
            ->getQuery()
            ->getOneOrNullResult();

        return $this->operatorCache[$keyword] = $supplier;
    }
}