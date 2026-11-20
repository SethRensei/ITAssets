<?php

namespace App\Service;

use App\DTO\ImportResult;
use App\Entity\Asset;
use App\Entity\AssetType;
use App\Entity\Assignment;
use App\Entity\Brand;
use App\Entity\Model;
use App\Entity\Status;
use App\Entity\User;
use App\Enum\AssetState;
use App\Enum\DeliveryMode;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as SpreadsheetDate;

final class AssignmentAssetImportService
{
    /** À adapter : valeur de asset.state pour les assets créés par l'import */
    private const DEFAULT_STATE = AssetState::USED;

    private const ON_SITE_LOCATIONS = ['HQ', 'COMPLEXE BUREAU'];
    private const REQUIRED = ['TypeName', 'Brand', 'ModelName', 'SerialNumber', 'Assigned User'];

    /** @var array<string, object> */
    private array $cache = [];
    /** @var array<string, ?Asset> */
    private array $assets = [];
    /** @var array<string, bool> */
    private array $tags = [];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function importFromFile(string $path, User $user): ImportResult
    {
        $result = new ImportResult();
        $today = new \DateTimeImmutable('today');
        $comment = null;

        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $rows = $reader->load($path)->getActiveSheet()->toArray(null, true, false, false);

        $headers = array_flip(array_map(fn($h) => trim((string) $h), array_shift($rows) ?? []));
        foreach (self::REQUIRED as $h) {
            if (!isset($headers[$h])) {
                throw new \RuntimeException("Colonne obligatoire absente du fichier : $h");
            }
        }

        $status = $this->em->getRepository(Status::class)->findOneBy(['code' => 'ATR'])
            ?? throw new \RuntimeException("Le statut 'ATR' est introuvable.");
        $assignmentRepo = $this->em->getRepository(Assignment::class);

        foreach ($rows as $i => $row) {
            $line = $i + 2; // numéro de ligne Excel
            $get = fn(string $h): string => isset($headers[$h]) ? trim((string) ($row[$headers[$h]] ?? '')) : '';

            if ($get('TypeName') . $get('Brand') . $get('ModelName') . $get('SerialNumber') === '') {
                continue; // ligne vide
            }

            $typeName = $get('TypeName');
            $brandName = $get('Brand');
            $modelName = mb_strtoupper($get('ModelName'));
            $serial = $get('SerialNumber');
            $tag = $get('AssetTag') ?: null;
            $assignedTo = $get('Assigned User');
            $department = $get('Department') ?: null;
            $acquired_at = $this->parseDateAt(
                isset($headers['Acquired At']) ? ($row[$headers['Acquired At']] ?? null) : null
            );

            // --- Validation avant toute création ---
            $missing = [];
            foreach (self::REQUIRED as $h) {
                if ($get($h) === '')
                    $missing[] = $h;
            }
            if ($missing) {
                $result->reject($line, 'donnée(s) obligatoire(s) manquante(s) : ' . implode(', ', $missing));
                continue;
            }
            foreach ([
                ['TypeName', $typeName, 120],
                ['ModelName', $modelName, 100],
                ['SerialNumber', $serial, 35],
                ['AssetTag', $tag, 50],
                ['Department', $department, 150]
            ] as [$label, $value, $max]) {
                if (mb_strlen((string) $value) > $max) {
                    $result->reject($line, "$label dépasse $max caractères.");
                    continue 2;
                }
            }

            $asset = $this->findAsset($serial);
            if (!$asset && $tag !== null && $this->tagIsTaken($tag)) {
                $result->reject($line, "le tag « $tag » est déjà utilisé par un autre asset.");
                continue;
            }

            // --- 1. type / brand ---
            $type = $this->resolve(AssetType::class, $typeName, function () use ($typeName, $user, $result) {
                $result->typesCreated++;
                return (new AssetType())->setName($typeName)->setCreatedBy($user);
            });
            $brand = $this->resolve(Brand::class, $brandName, function () use ($brandName, $result) {
                $result->brandsCreated++;
                return (new Brand())->setName($brandName);
            });

            // --- 2. model ---
            $model = $this->resolve(Model::class, $modelName, function () use ($modelName, $brand, $type, $user, $result) {
                $result->modelsCreated++;
                return (new Model())->setName($modelName)->setBrand($brand)->setAssetType($type)
                    ->setCreatedBy($user);
            });

            // --- 3. asset ---
            if (!$asset) {
                $asset = (new Asset())
                    ->setName($modelName)            // à adapter si tu veux un autre nom
                    ->setSerialNumber($serial)
                    ->setTag($tag)
                    ->setState(self::DEFAULT_STATE)
                    ->setAcquiredAt($acquired_at)
                    ->setModel($model)
                    ->setStatus($status)
                    ->setCreatedBy($user)
                    ;
                $this->em->persist($asset);
                $this->assets[mb_strtolower($serial)] = $asset;
                if ($tag !== null)
                    $this->tags[mb_strtolower($tag)] = true;
                $result->assetsCreated++;
            } elseif ($asset->getId()) {
                if ($assignmentRepo->findOneBy(['asset' => $asset, 'returned_at' => null])) {
                    $result->skip($line, "l'asset $serial a déjà une attribution en cours.");
                    continue;
                }
                $lastReturn = $assignmentRepo->findLastReturnedAt($asset);
                if ($lastReturn && $today < $lastReturn) {
                    $result->reject($line, "attribution antérieure au dernier retour ({$lastReturn->format('d/m/Y')}).");
                    continue;
                }
            } else {
                // même serial déjà traité plus haut dans le fichier
                $result->skip($line, "l'asset $serial est déjà attribué dans ce fichier.");
                continue;
            }

            // --- 4. assignment ---
            $comment = trim($get('Description') . "\n"
                . "Date d'attribution réelle inconnue : la date de l'import ("
                . $today->format('d/m/Y') . ") a été utilisée comme date d'attribution.");

            $onSite = in_array(mb_strtoupper($get('Location')), self::ON_SITE_LOCATIONS, true);

            $assignment = (new Assignment())
                ->setAsset($asset)
                ->setAssignedTo($assignedTo)
                ->setDepartment($department)
                ->setAssignedAt($today)
                ->setComment($comment)
                ->setDeliveryMode($onSite ? DeliveryMode::ON_SITE : DeliveryMode::SHIPPING)
                ->setCreatedBy($user)
                ;

            $asset->setStatus($status);
            $this->em->persist($assignment);
            $result->inserted++;
        }

        $this->em->flush(); // une seule transaction : tout ou rien en cas d'erreur technique

        return $result;
    }

    /** Récupère l'entité par son name (unique) ou la crée ; mise en cache pour tout l'import. */
    private function resolve(string $class, string $name, \Closure $create): object
    {
        $key = $class . '|' . mb_strtolower($name);
        if (!isset($this->cache[$key])) {
            $entity = $this->em->getRepository($class)->findOneBy(['name' => $name]);
            if (!$entity) {
                $entity = $create();
                $this->em->persist($entity);
            }
            $this->cache[$key] = $entity;
        }
        return $this->cache[$key];
    }

    private function findAsset(string $serial): ?Asset
    {
        $key = mb_strtolower($serial);
        if (!array_key_exists($key, $this->assets)) {
            $this->assets[$key] = $this->em->getRepository(Asset::class)->findOneBy(['serial_number' => $serial]);
        }
        return $this->assets[$key];
    }

    private function tagIsTaken(string $tag): bool
    {
        $key = mb_strtolower($tag);
        if (!isset($this->tags[$key])) {
            $this->tags[$key] = (bool) $this->em->getRepository(Asset::class)->findOneBy(['tag' => $tag]);
        }
        return $this->tags[$key];
    }

    private function parseDateAt(mixed $value): ?\DateTimeImmutable
    {
        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value);
        }

        if (is_int($value) || is_float($value)) {
            try {
                return \DateTimeImmutable::createFromInterface(
                    SpreadsheetDate::excelToDateTimeObject((float) $value)
                );
            } catch (\Throwable) {
                return null;
            }
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        foreach (['d/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat('!' . $format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date;
            }
        }

        return null;
    }
}