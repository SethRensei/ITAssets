<?php

namespace App\Service;

use App\DTO\ImportResult;
use App\Entity\Assignment;
use App\Entity\SimBundle;
use App\Entity\SimCard;
use App\Entity\Status;
use App\Entity\Supplier;
use App\Entity\User;
use App\Enum\DeliveryMode;
use App\Enum\PackageType;
use App\Enum\SimStatutEnum;
use App\Exception\IncompatibleImportFormatException;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;

use function Symfony\Component\String\u;

final class SimCardImportService
{
    private const BATCH_SIZE = 200;
    private const NUMERO_COLUMN_LABEL = 'NUMEROS';
    private const MTN_PREFIX = '06';
    private const AIRTEL_PREFIX = '05';
    private const BUNDLE_DEFAULT = 'POSTpaid-CG1616';

    /** @var array<string, string> */
    private const ASSIGNMENT_COLUMNS = [
        'phone' => 'NUMEROS',
        'bundle' => 'Compte',
        'user' => 'Nom & Prenom',
        'department' => 'Departement',
    ];

    /** @var array<string, string> */
    private const KNOWN_BUNDLES = [
        'BUNDLEOPERATION' => 'BundleOperation',
        'BUNDLESTANDARD' => 'BundleStandard',
    ];

    /** @var array<string, SimBundle> */
    private array $bundles = [];

    /** @var array<string, ?Supplier> */
    private array $operatorCache = [];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function importFromFile(string $filePath, ?User $createdBy): ImportResult
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $rows = $reader->load($filePath)->getActiveSheet()->toArray(null, true, false, false);
        $header = array_shift($rows) ?? [];

        $assignmentColumns = $this->mapAssignmentColumns($header);
        $hasAssignmentColumns = count($assignmentColumns) > 1;

        if ($hasAssignmentColumns) {
            $missing = array_diff(array_keys(self::ASSIGNMENT_COLUMNS), array_keys($assignmentColumns));
            if ($missing !== []) {
                throw new IncompatibleImportFormatException(
                    'Colonnes Airtel manquantes : ' . implode(', ', array_map(
                        fn (string $key): string => self::ASSIGNMENT_COLUMNS[$key],
                        $missing
                    ))
                );
            }

            return $this->importAirtelAssignments($rows, $assignmentColumns, $createdBy);
        }

        $numeroColumn = $this->findColumn($header, self::NUMERO_COLUMN_LABEL);
        if ($numeroColumn === null) {
            throw new IncompatibleImportFormatException(sprintf(
                'La colonne "%s" est introuvable.',
                self::NUMERO_COLUMN_LABEL
            ));
        }

        return $this->importMtnSimCards($rows, $numeroColumn, $createdBy);
    }

    /**
     * @param array<int, array<int, mixed>> $rows
     */
    private function importMtnSimCards(array $rows, int $numeroColumn, ?User $createdBy): ImportResult
    {
        $result = new ImportResult();
        $this->operatorCache = [];

        $existingNumbers = array_flip(
            $this->em->createQueryBuilder()
                ->select('s.phone')
                ->from(SimCard::class, 's')
                ->getQuery()
                ->getSingleColumnResult()
        );
        $batchCounter = 0;

        foreach ($rows as $index => $row) {
            $rawPhone = $this->cell($row[$numeroColumn] ?? null);
            if ($rawPhone === '') {
                continue;
            }

            $phone = $this->normalizePhone($rawPhone);
            $line = $index + 2;
            if (!preg_match('/^\+?[0-9]{9,20}$/', $phone)) {
                $result->reject($line, sprintf('numéro invalide « %s ».', $rawPhone));
                continue;
            }
            if (substr($phone, 0, 2) !== self::MTN_PREFIX) {
                $result->reject($line, sprintf(
                    'le numéro « %s » ne correspond pas à MTN (préfixe attendu : %s).',
                    $rawPhone,
                    self::MTN_PREFIX
                ));
                continue;
            }
            if (isset($existingNumbers[$phone])) {
                $result->skip($line, sprintf('%s existe déjà.', $phone));
                continue;
            }
            $existingNumbers[$phone] = true;

            $simCard = (new SimCard())
                ->setPhone($phone)
                ->setSimStatus(SimStatutEnum::INACTIVE)
                ->setOperator($this->findOperator('mtn'))
                ->setCreatedBy($createdBy);
            $this->em->persist($simCard);
            $result->inserted++;
            $batchCounter++;

            if ($batchCounter >= self::BATCH_SIZE) {
                $this->em->flush();
                $this->em->clear();
                $this->operatorCache = [];
                $batchCounter = 0;
            }
        }

        $this->em->flush();
        $this->em->clear();

        return $result;
    }

    /**
     * @param array<int, array<int, mixed>> $rows
     * @param array<string, int> $columns
     */
    private function importAirtelAssignments(array $rows, array $columns, ?User $createdBy): ImportResult
    {
        $result = new ImportResult();
        $today = new \DateTimeImmutable('today');
        $operator = $this->findOperator('airtel')
            ?? throw new \RuntimeException('Fournisseur « airtel » introuvable : créez-le avant l’import.');

        $this->bundles = [];
        foreach ($this->em->getRepository(SimBundle::class)->findAll() as $bundle) {
            $this->bundles[$this->bundleKey((string) $bundle->getName())] = $bundle;
        }

        $statusAtr = $this->em->getRepository(Status::class)->findOneBy(['code' => 'ATR'])
            ?? throw new \RuntimeException('Statut « ATR » introuvable : créez-le avant l’import.');
        $simRepository = $this->em->getRepository(SimCard::class);
        $assignmentRepository = $this->em->getRepository(Assignment::class);
        $seen = [];

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $rawPhone = $this->cell($row[$columns['phone']] ?? null);
            $account = $this->cell($row[$columns['bundle']] ?? null);
            $assignedTo = $this->cell($row[$columns['user']] ?? null);
            $department = $this->cell($row[$columns['department']] ?? null);

            if ($rawPhone . $account . $assignedTo . $department === '') {
                continue;
            }
            if ($rawPhone === '') {
                $result->reject($line, 'numéro manquant.');
                continue;
            }

            $phone = $this->normalizePhone($rawPhone);
            if (!preg_match('/^\+?[0-9]{9,20}$/', $phone)) {
                $result->reject($line, sprintf('numéro invalide « %s ».', $rawPhone));
                continue;
            }
            if (substr($phone, 0, 2) !== self::AIRTEL_PREFIX) {
                $result->reject($line, sprintf(
                    'le numéro « %s » ne correspond pas à Airtel (préfixe attendu : %s).',
                    $rawPhone,
                    self::AIRTEL_PREFIX
                ));
                continue;
            }
            if ($assignedTo === '') {
                $result->reject($line, 'colonne Nom & Prenom vide.');
                continue;
            }
            if (mb_strlen($department) > 150) {
                $result->reject($line, 'Departement dépasse 150 caractères.');
                continue;
            }
            if (isset($seen[$phone])) {
                $result->skip($line, sprintf('%s est déjà présent plus haut dans le fichier.', $phone));
                continue;
            }
            $seen[$phone] = true;

            $sim = $simRepository->findOneBy(['phone' => $phone]);
            if ($sim && $assignmentRepository->findOneBy(['simCard' => $sim, 'returned_at' => null])) {
                $result->skip($line, sprintf('%s a déjà une attribution en cours.', $phone));
                continue;
            }

            $bundleName = $this->resolveBundleName($account);
            $bundleKey = $this->bundleKey($bundleName);
            $bundle = $this->bundles[$bundleKey] ??= $this->createBundle($bundleName, $operator, $createdBy, $result);

            if (!$sim) {
                $sim = (new SimCard())
                    ->setPhone($phone)
                    ->setOperator($operator)
                    ->setCreatedBy($createdBy);
                $this->em->persist($sim);
                $result->simsCreated++;
            }
            $sim->setStatus($statusAtr)
                ->setSimStatus(SimStatutEnum::ACTIVE);
            if (!$bundle->getSims()->contains($sim)) {
                $bundle->addSim($sim);
            }

            $assignment = (new Assignment())
                ->setSimCard($sim)
                ->setAssignedTo($assignedTo)
                ->setDepartment($department ?: null)
                ->setAssignedAt($today)
                ->setComment(sprintf(
                    "Date d'attribution réelle inconnue : la date du jour de l'import (%s) a été utilisée faute de date dans le fichier source.",
                    $today->format('d/m/Y')
                ))
                ->setDeliveryMode(DeliveryMode::ON_SITE)
                ->setCreatedBy($createdBy);
            $this->em->persist($assignment);
            $result->inserted++;
        }

        $this->em->flush();

        return $result;
    }

    private function createBundle(string $name, Supplier $operator, ?User $user, ImportResult $result): SimBundle
    {
        $bundle = (new SimBundle())
            ->setName($name)
            ->setType(PackageType::MIXTE)
            ->setPrice('0.00')
            ->setStatus(true)
            ->setOperator($operator)
            ->setCreatedBy($user);
        $this->em->persist($bundle);
        $result->bundlesCreated++;

        return $bundle;
    }

    private function resolveBundleName(string $account): string
    {
        return self::KNOWN_BUNDLES[$this->bundleKey($account)] ?? self::BUNDLE_DEFAULT;
    }

    private function bundleKey(string $name): string
    {
        return mb_strtoupper((string) preg_replace('/\s+/u', '', $name));
    }

    private function normalizePhone(string $phone): string
    {
        $phone = (string) preg_replace('/\s+/', '', $phone);

        return (!str_starts_with($phone, '0') && !str_starts_with($phone, '+')) ? '0' . $phone : $phone;
    }

    private function cell(mixed $value): string
    {
        if (is_float($value)) {
            $value = sprintf('%.0f', $value);
        }

        return trim((string) preg_replace('/\s+/u', ' ', (string) $value));
    }

    /**
     * @param array<int, mixed> $header
     * @return array<string, int>
     */
    private function mapAssignmentColumns(array $header): array
    {
        $wanted = [];
        foreach (self::ASSIGNMENT_COLUMNS as $key => $label) {
            $wanted[$this->normalizeHeader($label)] = $key;
        }

        $columns = [];
        foreach ($header as $index => $label) {
            $normalized = $this->normalizeHeader((string) $label);
            if (isset($wanted[$normalized]) && !isset($columns[$wanted[$normalized]])) {
                $columns[$wanted[$normalized]] = $index;
            }
        }

        return $columns;
    }

    /**
     * @param array<int, mixed> $header
     */
    private function findColumn(array $header, string $label): ?int
    {
        $wanted = $this->normalizeHeader($label);
        foreach ($header as $index => $value) {
            if ($this->normalizeHeader((string) $value) === $wanted) {
                return $index;
            }
        }

        return null;
    }

    private function normalizeHeader(string $header): string
    {
        return u($header)->ascii()->lower()->collapseWhitespace()->trim()->toString();
    }

    private function findOperator(string $keyword): ?Supplier
    {
        if (array_key_exists($keyword, $this->operatorCache)) {
            return $this->operatorCache[$keyword];
        }

        return $this->operatorCache[$keyword] = $this->em->createQueryBuilder()
            ->select('s')
            ->from(Supplier::class, 's')
            ->where('LOWER(s.name) LIKE :keyword')
            ->setParameter('keyword', '%' . strtolower($keyword) . '%')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
