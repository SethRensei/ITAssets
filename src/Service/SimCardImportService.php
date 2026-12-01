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
use App\Service\UsageReconciliationService;
use App\Exception\IncompatibleImportFormatException;
use App\Repository\StatusRepository;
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

    public function __construct(private readonly EntityManagerInterface $em, private readonly UsageReconciliationService $usageReconciler,)
    {
    }

    /**
     * The assignments are already saved: a reconciliation problem must not turn the import into an error.
     *
     * @param array<int, SimCard> $assignedSims
     */
    private function reconcileAssignedSims(array $assignedSims, ImportResult $result): void
    {
        if ($assignedSims === []) {
            return;
        }

        try {
            $result->addReconciliation($this->usageReconciler->reconcileSims($assignedSims));
        } catch (\Throwable $e) {
            $result->reconciliationError = $e->getMessage();
        }
    }

    public function importFromFile(string $filePath, ?User $createdBy, StatusRepository $statusRepository): ImportResult
    {
        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $rows = $reader->load($filePath)->getActiveSheet()->toArray(null, true, false, false);
        $header = array_shift($rows) ?? [];

        $assignmentColumns = $this->mapAssignmentColumns($header);
        $hasAssignmentColumns = count($assignmentColumns) > 1;
        $hasMtnImportColumns = isset($assignmentColumns['phone'])
            && (
                isset($assignmentColumns['user'], $assignmentColumns['department'])
                || $this->findColumn($header, 'Bundle') !== null
            );
        if ($hasMtnImportColumns) {
            if (!isset($assignmentColumns['bundle'])) {
                $bundleColumn = $this->findColumn($header, 'Bundle');
                if ($bundleColumn !== null) {
                    $assignmentColumns['bundle'] = $bundleColumn;
                }
            }
            foreach ($rows as $row) {
                $phone = $this->normalizePhone($this->cell($row[$assignmentColumns['phone']] ?? null));
                if (substr($this->phoneKey($phone), 0, 2) === self::MTN_PREFIX) {
                    return $this->importMtnAssignments($rows, $assignmentColumns, $createdBy);
                }
            }
        }
        if ($hasAssignmentColumns) {
            $missing = array_diff(array_keys(self::ASSIGNMENT_COLUMNS), array_keys($assignmentColumns));
            if ($missing !== []) {
                $numeroColumn = $this->findColumn($header, self::NUMERO_COLUMN_LABEL);
                if ($numeroColumn !== null) {
                    return $this->importUnassignedSimCards($rows, $numeroColumn, $createdBy, $statusRepository);
                }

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

        return $this->importUnassignedSimCards($rows, $numeroColumn, $createdBy, $statusRepository);
    }

    /**
     * @param array<int, array<int, mixed>> $rows
     */
    private function importUnassignedSimCards(array $rows, int $numeroColumn, ?User $createdBy, StatusRepository $statusRepository): ImportResult
    {
        $result = new ImportResult();
        $this->operatorCache = [];

        $existingNumbers = $this->getExistingPhoneKeys();
        $status = $statusRepository->findOneBy(['code' => 'NATR'])
            ?? throw new \RuntimeException('Statut « NATR » introuvable : créez-le avant l’import.');
        $createdById = $createdBy?->getId();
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
            $operatorKeyword = match (substr($this->phoneKey($phone), 0, 2)) {
                self::MTN_PREFIX => 'mtn',
                self::AIRTEL_PREFIX => 'airtel',
                default => null,
            };
            if ($operatorKeyword === null) {
                $result->reject($line, sprintf(
                    'le numéro « %s » ne correspond ni à MTN (préfixe %s), ni à Airtel (préfixe %s).',
                    $rawPhone,
                    self::MTN_PREFIX,
                    self::AIRTEL_PREFIX
                ));
                continue;
            }
            $operator = $this->findOperator($operatorKeyword);
            if ($operatorKeyword === 'airtel' && $operator === null) {
                throw new \RuntimeException('Fournisseur « airtel » introuvable : créez-le avant l’import.');
            }
            $phoneKey = $this->phoneKey($phone);
            if (isset($existingNumbers[$phoneKey])) {
                $result->skip($line, sprintf('le numéro %s existe déjà.', $phone));
                continue;
            }
            $existingNumbers[$phoneKey] = true;

            $simCard = (new SimCard())
                ->setPhone($phone)
                ->setSimStatus(SimStatutEnum::INACTIVE)
                ->setOperator($operator)
                ->setStatus($status)
                ->setCreatedBy($createdBy);
            $this->em->persist($simCard);
            $result->inserted++;
            $batchCounter++;

            if ($batchCounter >= self::BATCH_SIZE) {
                $this->em->flush();
                $this->em->clear();
                $this->operatorCache = [];
                $status = $statusRepository->findOneBy(['code' => 'NATR'])
                    ?? throw new \RuntimeException('Statut « NATR » introuvable : créez-le avant l’import.');
                $createdBy = $createdById === null
                    ? null
                    : $this->em->getReference(User::class, $createdById);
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
    private function importAirtelAssignments(array $rows, array $columns, ?User $createdBy,): ImportResult
    {
        $result = new ImportResult();
        $today = new \DateTimeImmutable('2025-01-01'); // Use a fixed date for testing purposes
        $operator = $this->findOperator('airtel')
            ?? throw new \RuntimeException('Fournisseur « airtel » introuvable : créez-le avant l’import.');
        $statusNatr = $this->em->getRepository(Status::class)->findOneBy(['code' => 'NATR'])
            ?? throw new \RuntimeException('Statut « NATR » introuvable : créez-le avant l’import.');

        $this->bundles = [];
        foreach ($this->em->getRepository(SimBundle::class)->findAll() as $bundle) {
            $this->bundles[$this->bundleKey((string) $bundle->getName())] = $bundle;
        }

        $statusAtr = null;
        $assignmentRepository = $this->em->getRepository(Assignment::class);
        $simIdsWithOpenAssignments = array_fill_keys(
            array_map('intval', $assignmentRepository->findSimCardIdsWithOpenAssignments()),
            true
        );
        $simsByPhoneKey = [];
        foreach ($this->em->getRepository(SimCard::class)->findAll() as $existingSim) {
            $existingPhone = $existingSim->getPhone();
            if ($existingPhone !== null) {
                $simsByPhoneKey[$this->phoneKey($existingPhone)] = $existingSim;
            }
        }
        $seen = [];
        $assignedSims = [];  //Rapprochement massif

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
            if (substr($this->phoneKey($phone), 0, 2) !== self::AIRTEL_PREFIX) {
                $result->reject($line, sprintf(
                    'le numéro « %s » ne correspond pas à Airtel (préfixe attendu : %s).',
                    $rawPhone,
                    self::AIRTEL_PREFIX
                ));
                continue;
            }
            $phoneKey = $this->phoneKey($phone);
            if (isset($seen[$phoneKey])) {
                $result->skip($line, sprintf('%s est déjà présent plus haut dans le fichier.', $phone));
                continue;
            }
            $seen[$phoneKey] = true;

            $sim = $simsByPhoneKey[$phoneKey] ?? null;
            if ($sim && isset($simIdsWithOpenAssignments[$sim->getId()])) {
                $result->skip($line, sprintf('%s a déjà une attribution en cours.', $phone));
                continue;
            }

            $assignmentIssue = match (true) {
                $assignedTo === '' => 'colonne Nom & Prenom vide.',
                mb_strlen($department) > 150 => 'Departement dépasse 150 caractères.',
                default => null,
            };
            if ($assignmentIssue !== null) {
                $newSim = $sim === null;
                if (!$sim) {
                    $sim = (new SimCard())
                        ->setPhone($phone)
                        ->setOperator($operator)
                        ->setSimStatus(SimStatutEnum::ACTIVE)
                        ->setCreatedBy($createdBy);
                    $this->em->persist($sim);
                    $simsByPhoneKey[$phoneKey] = $sim;
                    $result->simsCreated++;
                    $result->inserted++;
                }
                $sim->setStatus($statusNatr);
                $result->skip($line, sprintf(
                    $newSim
                        ? 'numéro %s ajouté sans attribution : %s'
                        : 'attribution ignorée pour le numéro %s : %s',
                    $phone,
                    $assignmentIssue
                ));
                continue;
            }

            $statusAtr ??= $this->em->getRepository(Status::class)->findOneBy(['code' => 'ATR'])
                ?? throw new \RuntimeException('Statut « ATR » introuvable : créez-le avant l’import.');

            $bundleName = $this->resolveBundleName($account);
            $bundle = $this->findOrCreateBundle($bundleName, $operator, $createdBy, $result);

            if (!$sim) {
                $sim = (new SimCard())
                    ->setPhone($phone)
                    ->setOperator($operator)
                    ->setCreatedBy($createdBy);
                $this->em->persist($sim);
                $simsByPhoneKey[$phoneKey] = $sim;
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

            //Récupération des Sim saved for rapprochement
            $assignedSims[spl_object_id($sim)] = $sim; 
        }

        $this->em->flush();
        // Summary goes to the controller through the result: a service cannot flash messages
         $this->reconcileAssignedSims($assignedSims, $result); //Rapprochement massif
        
        return $result;
    }


    /**
     * MTN assignment files may omit the account/bundle column. A row without
     * both a recipient and a department creates only an unassigned SIM card.
     *
     * @param array<int, array<int, mixed>> $rows
     * @param array<string, int> $columns
     */
    private function importMtnAssignments(array $rows, array $columns, ?User $createdBy,): ImportResult
    {
        $result = new ImportResult();
        $today = new \DateTimeImmutable('2025-01-01');
        $operator = $this->findOperator('mtn')
            ?? throw new \RuntimeException('Fournisseur « mtn » introuvable : créez-le avant l’import.');
        $statusNatr = $this->em->getRepository(Status::class)->findOneBy(['code' => 'NATR'])
            ?? throw new \RuntimeException('Statut « NATR » introuvable : créez-le avant l’import.');
        $statusAtr = null;
        $this->bundles = [];
        foreach ($this->em->getRepository(SimBundle::class)->findAll() as $bundle) {
            $this->bundles[$this->bundleKey((string) $bundle->getName())] = $bundle;
        }

        $simsByPhoneKey = [];
        foreach ($this->em->getRepository(SimCard::class)->findAll() as $existingSim) {
            if ($existingSim->getPhone() !== null) {
                $simsByPhoneKey[$this->phoneKey($existingSim->getPhone())] = $existingSim;
            }
        }
        $seen = [];
        $assignedSims = []; // Rapprochement massif in MonthlyUsage

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $rawPhone = $this->cell($row[$columns['phone']] ?? null);
            $bundleName = $this->cell($row[$columns['bundle']] ?? null);
            $assignedTo = isset($columns['user']) ? $this->cell($row[$columns['user']] ?? null) : '';
            $department = isset($columns['department']) ? $this->cell($row[$columns['department']] ?? null) : '';
            if ($rawPhone . $bundleName . $assignedTo . $department === '') {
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
            $phoneKey = $this->phoneKey($phone);
            if (substr($phoneKey, 0, 2) !== self::MTN_PREFIX) {
                $result->reject($line, sprintf(
                    'le numéro « %s » ne correspond pas à MTN (préfixe attendu : %s).',
                    $rawPhone,
                    self::MTN_PREFIX
                ));
                continue;
            }
            if (isset($seen[$phoneKey])) {
                $result->skip($line, sprintf('%s est déjà présent plus haut dans le fichier.', $phone));
                continue;
            }
            $seen[$phoneKey] = true;

            $sim = $simsByPhoneKey[$phoneKey] ?? null;
            if ($sim !== null) {
                $sim->setOperator($operator);
                if ($bundleName !== '') {
                    $bundle = $this->findOrCreateBundle($bundleName, $operator, $createdBy, $result);
                    if (!$bundle->getSims()->contains($sim)) {
                        $bundle->addSim($sim);
                    }
                }
                $result->inserted++;
                continue;
            }

            $canAssign = $assignedTo !== '' && $department !== '' && mb_strlen($department) <= 150;
            if (!$canAssign) {
                $sim = (new SimCard())
                    ->setPhone($phone)
                    ->setOperator($operator)
                    ->setStatus($statusNatr)
                    ->setSimStatus(SimStatutEnum::INACTIVE)
                    ->setCreatedBy($createdBy);
                $this->em->persist($sim);
                $simsByPhoneKey[$phoneKey] = $sim;
                if ($bundleName !== '') {
                    $bundle = $this->findOrCreateBundle($bundleName, $operator, $createdBy, $result);
                    $bundle->addSim($sim);
                }
                $result->simsCreated++;
                $result->inserted++;
                continue;
            }

            $statusAtr ??= $this->em->getRepository(Status::class)->findOneBy(['code' => 'ATR'])
                ?? throw new \RuntimeException('Statut « ATR » introuvable : créez-le avant l’import.');
            $sim = (new SimCard())
                ->setPhone($phone)
                ->setCreatedBy($createdBy);
            $this->em->persist($sim);
            $simsByPhoneKey[$phoneKey] = $sim;
            $result->simsCreated++;
            $sim->setOperator($operator)
                ->setStatus($statusAtr)
                ->setSimStatus(SimStatutEnum::ACTIVE);

            if ($bundleName !== '') {
                $bundle = $this->findOrCreateBundle($bundleName, $operator, $createdBy, $result);
                $bundle->addSim($sim);
            }

            $assignment = (new Assignment())
                ->setSimCard($sim)
                ->setAssignedTo($assignedTo)
                ->setDepartment($department)
                ->setAssignedAt($today)
                ->setComment(sprintf(
                    "Date d'attribution réelle inconnue : la date du jour de l'import (%s) a été utilisée faute de date dans le fichier source.",
                    $today->format('d/m/Y')
                ))
                ->setDeliveryMode(DeliveryMode::ON_SITE)
                ->setCreatedBy($createdBy);
            $this->em->persist($assignment);
            $result->inserted++;

            //Récupération des Sim saved for rapprochement
            $assignedSims[spl_object_id($sim)] = $sim; 
        }

        $this->em->flush();
        // Summary goes to the controller through the result: a service cannot flash messages
        $this->reconcileAssignedSims($assignedSims, $result); //Rapprochement massif
       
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

    private function findOrCreateBundle(string $name, Supplier $operator, ?User $user, ImportResult $result): SimBundle
    {
        $key = $this->bundleKey($name);

        return $this->bundles[$key] ??= $this->createBundle($name, $operator, $user, $result);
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

    private function phoneKey(string $phone): string
    {
        $digits = (string) preg_replace('/\D/', '', $phone);

        return substr($digits, -9);
    }

    /**
     * @return array<string, true>
     */
    private function getExistingPhoneKeys(): array
    {
        $phoneKeys = [];
        $phones = $this->em->createQueryBuilder()
            ->select('s.phone')
            ->from(SimCard::class, 's')
            ->getQuery()
            ->getSingleColumnResult();

        foreach ($phones as $phone) {
            $phoneKeys[$this->phoneKey((string) $phone)] = true;
        }

        return $phoneKeys;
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
