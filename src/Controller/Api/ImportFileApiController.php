<?php

namespace App\Controller\Api;

use App\Entity\ImportFile;
use App\Entity\LocationStat;
use App\Entity\Report;
use App\Repository\ImportFileRepository;
use App\Repository\LocationStatRepository;
use App\Repository\ReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/import-files')]
final class ImportFileApiController extends AbstractController
{
    private const ALLOWED_EXTENSIONS = [
        'xlsx',
        'xls',
        'csv',
    ];

    private const ALLOWED_MIME_TYPES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel',
        'text/csv',
        'application/csv',
        'text/plain',
    ];

    public function __construct(
        private readonly ImportFileRepository $repository,
        private readonly LocationStatRepository $locationStatRepository,
        private readonly ReportRepository $reportRepository,
        private readonly EntityManagerInterface $em,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    /**
     * GET /api/import-files
     */
    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $imports = $this->repository->findAllOrdered();

        return $this->json([
            'data' => $this->normalizer->normalize(
                $imports,
                null,
                ['groups' => ['import_file:read']]
            ),
            'count' => count($imports),
        ]);
    }

    /**
     * GET /api/import-files/{id}
     */
    #[Route(
        '/{id}',
        methods: ['GET'],
        requirements: ['id' => '\d+']
    )]
    public function show(int $id): JsonResponse
    {
        $import = $this->repository->find($id);

        if (!$import) {
            return $this->json([
                'error' => 'Import file not found',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'data' => $this->normalizer->normalize(
                $import,
                null,
                ['groups' => ['import_file:read']]
            ),
        ]);
    }

    /**
     * GET /api/import-files/period/{year}/{month}
     */
    #[Route(
        '/period/{year}/{month}',
        methods: ['GET'],
        requirements: [
            'year' => '\d{4}',
            'month' => '\d{1,2}',
        ]
    )]
    public function byPeriod(
        int $year,
        int $month
    ): JsonResponse {
        if (!$this->isValidYear($year)) {
            return $this->json([
                'error' => 'Invalid year',
            ], Response::HTTP_BAD_REQUEST);
        }

        if (!$this->isValidMonth($month)) {
            return $this->json([
                'error' => 'Month must be between 1 and 12',
            ], Response::HTTP_BAD_REQUEST);
        }

        $imports = $this->repository->findByPeriod(
            $year,
            $month
        );

        return $this->json([
            'data' => $this->normalizer->normalize(
                $imports,
                null,
                ['groups' => ['import_file:read']]
            ),
            'count' => count($imports),
            'year' => $year,
            'month' => $month,
        ]);
    }

    /**
     * GET /api/import-files/recent
     */
    #[Route('/recent', methods: ['GET'])]
    public function recent(Request $request): JsonResponse
    {
        $limit = (int) $request->query->get('limit', 20);

        $limit = max(1, min($limit, 100));

        $imports = $this->repository->findRecent($limit);

        return $this->json([
            'data' => $this->normalizer->normalize(
                $imports,
                null,
                ['groups' => ['import_file:read']]
            ),
            'count' => count($imports),
        ]);
    }

    /**
     * POST /api/import-files/upload
     *
     * Import du reporting mensuel.
     *
     * FormData:
     *
     * file         => Excel/CSV
     * year         => 2026
     * month        => 9
     *
     * locationMap  => JSON facultatif
     *
     * Exemple:
     *
     * {
     *   "NENE-MARINE": 1,
     *   "LITCHINDJILI": 2,
     *   "PNR-ECOLE-ITALIENNE": 3
     * }
     *
     * Si le fichier contient directement une colonne
     * "Location ID", cette colonne est prioritaire.
     */
    #[Route('/upload', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        /** @var UploadedFile|null $file */
        $file = $request->files->get('file');

        if (!$file) {
            return $this->errorResponse(
                'Aucun fichier n\'a été envoyé.',
                Response::HTTP_BAD_REQUEST,
                $requestId
            );
        }

        $year = (int) $request->request->get(
            'year',
            date('Y')
        );

        $month = (int) $request->request->get(
            'month',
            date('n')
        );

        /*
         * ---------------------------------------------------------
         * VALIDATION PERIODE
         * ---------------------------------------------------------
         */

        if (!$this->isValidYear($year)) {
            return $this->errorResponse(
                'Année invalide.',
                Response::HTTP_BAD_REQUEST,
                $requestId
            );
        }

        if (!$this->isValidMonth($month)) {
            return $this->errorResponse(
                'Le mois doit être compris entre 1 et 12.',
                Response::HTTP_BAD_REQUEST,
                $requestId
            );
        }

        /*
         * ---------------------------------------------------------
         * VALIDATION FICHIER
         * ---------------------------------------------------------
         */

        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        if (!in_array(
            $extension,
            self::ALLOWED_EXTENSIONS,
            true
        )) {
            return $this->errorResponse(
                'Format de fichier non supporté. Formats acceptés : XLSX, XLS, CSV.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $requestId
            );
        }

        $mimeType = (string) $file->getMimeType();

        if (
            $mimeType !== ''
            && !in_array(
                $mimeType,
                self::ALLOWED_MIME_TYPES,
                true
            )
        ) {
            return $this->errorResponse(
                'Type MIME du fichier non supporté.',
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $requestId
            );
        }

        /*
         * ---------------------------------------------------------
         * LOCATION MAP
         * ---------------------------------------------------------
         *
         * Le fichier Excel contient les noms des locations.
         *
         * LocationStat contient uniquement locationId.
         *
         * On accepte donc:
         *
         * locationMap = JSON
         *
         * {
         *   "NENE-MARINE": 1,
         *   "LITCHINDJILI": 2
         * }
         */

        $locationMap = $this->decodeLocationMap(
            $request->request->get('locationMap')
        );

        /*
         * ---------------------------------------------------------
         * NOM DU FICHIER
         * ---------------------------------------------------------
         */

        $originalName = $file->getClientOriginalName();

        $safeFileName = sprintf(
            '%s_%s.%s',
            date('Ymd_His'),
            bin2hex(random_bytes(8)),
            $extension
        );

        $uploadDirectory = $this->getParameter(
            'kernel.project_dir'
        ) . '/var/uploads/imports';

        if (!is_dir($uploadDirectory)) {
            if (
                !mkdir(
                    $uploadDirectory,
                    0775,
                    true
                )
                && !is_dir($uploadDirectory)
            ) {
                return $this->errorResponse(
                    'Impossible de créer le dossier d\'upload.',
                    Response::HTTP_INTERNAL_SERVER_ERROR,
                    $requestId
                );
            }
        }

        /*
         * ---------------------------------------------------------
         * CREATION IMPORT FILE
         * ---------------------------------------------------------
         */

        $import = new ImportFile();

        $import
            ->setFileName($safeFileName)
            ->setOriginalName($originalName)
            ->setFileType($extension)
            ->setFileSize($file->getSize())
            ->setYear($year)
            ->setMonth($month)
            ->setStatus('PENDING');

        $this->em->persist($import);

        try {
            /*
             * -----------------------------------------------------
             * MOVE FILE
             * -----------------------------------------------------
             */

            $file->move(
                $uploadDirectory,
                $safeFileName
            );

            $filePath = 'var/uploads/imports/' . $safeFileName;

            $import->setFilePath($filePath);

            /*
             * -----------------------------------------------------
             * LECTURE EXCEL
             * -----------------------------------------------------
             */

            $absolutePath = $uploadDirectory . '/' . $safeFileName;

            $spreadsheet = IOFactory::load($absolutePath);

            /*
             * On utilise la première feuille.
             *
             * Ton fichier actuel contient:
             *
             * Reporting Mensuel
             *
             * Si plus tard tu veux une feuille "Impressions",
             * on peut facilement la sélectionner.
             */

            $worksheet = $spreadsheet->getSheet(0);

            $rows = $worksheet
                ->toArray(
                    null,
                    true,
                    true,
                    true
                );

            if (count($rows) < 2) {
                throw new \RuntimeException(
                    'Le fichier Excel ne contient aucune donnée.'
                );
            }

            /*
             * -----------------------------------------------------
             * LECTURE DES HEADERS
             * -----------------------------------------------------
             */

            $headerRow = array_shift($rows);

            $headers = [];

            foreach ($headerRow as $column => $value) {
                if ($value === null) {
                    continue;
                }

                $headers[
                    $this->normalizeHeader((string) $value)
                ] = $column;
            }

            /*
             * Colonnes attendues:
             *
             * Location
             * Total Impressions
             * ENI Total Month
             * Percentage
             * Printer Count
             *
             * On accepte également des variantes.
             */

            $locationColumn = $this->findColumn(
                $headers,
                [
                    'location',
                    'locations',
                    'site',
                    'nom location',
                    'nom localisation',
                ]
            );

            $locationIdColumn = $this->findColumn(
                $headers,
                [
                    'location id',
                    'locationid',
                    'id location',
                    'idlocation',
                    'id',
                ]
            );

            $totalColumn = $this->findColumn(
                $headers,
                [
                    'total impressions',
                    'totalimpressions',
                    'impressions',
                    'total',
                ]
            );

            $eniColumn = $this->findColumn(
                $headers,
                [
                    'eni total month',
                    'enitotalmonth',
                    'total eni',
                    'eni total',
                    'eni',
                ]
            );

            $percentageColumn = $this->findColumn(
                $headers,
                [
                    'percentage',
                    'pourcentage',
                    '%',
                ]
            );

            $printerColumn = $this->findColumn(
                $headers,
                [
                    'printer count',
                    'printercount',
                    'nombre imprimantes',
                    'nombre imprimante',
                    'imprimantes',
                ]
            );

            if ($locationColumn === null && $locationIdColumn === null) {
                throw new \RuntimeException(
                    'Impossible de trouver la colonne Location ou Location ID.'
                );
            }

            if ($totalColumn === null) {
                throw new \RuntimeException(
                    'Impossible de trouver la colonne Total Impressions.'
                );
            }

            if ($eniColumn === null) {
                throw new \RuntimeException(
                    'Impossible de trouver la colonne ENI Total Month.'
                );
            }

            /*
             * -----------------------------------------------------
             * IMPORT DES LOCATIONS
             * -----------------------------------------------------
             */

            $created = 0;
            $updated = 0;
            $skipped = 0;

            $warnings = [];

            foreach ($rows as $rowNumber => $row) {
                /*
                 * Ignore ligne vide.
                 */

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                /*
                 * -----------------------------------------------
                 * LOCATION NAME
                 * -----------------------------------------------
                 */

                $locationName = null;

                if ($locationColumn !== null) {
                    $locationName = trim(
                        (string) ($row[$locationColumn] ?? '')
                    );
                }

                /*
                 * -----------------------------------------------
                 * LOCATION ID
                 * -----------------------------------------------
                 *
                 * Priorité:
                 *
                 * 1. colonne Location ID
                 * 2. locationMap
                 */

                $locationId = null;

                if ($locationIdColumn !== null) {
                    $value = $row[$locationIdColumn] ?? null;

                    if (
                        $value !== null
                        && is_numeric($value)
                        && (int) $value > 0
                    ) {
                        $locationId = (int) $value;
                    }
                }

                if (
                    $locationId === null
                    && $locationName !== null
                ) {
                    $normalizedLocation = $this->normalizeLocationName(
                        $locationName
                    );

                    $locationId =
                        $locationMap[$normalizedLocation]
                        ?? null;
                }

                /*
                 * Si on ne connaît pas l'ID:
                 * on ne crée PAS une LocationStat incorrecte.
                 */

                if ($locationId === null) {
                    $skipped++;

                    $warnings[] = sprintf(
                        'Ligne %d : location "%s" non trouvée dans le mapping.',
                        $rowNumber + 2,
                        $locationName ?: 'inconnue'
                    );

                    continue;
                }

                /*
                 * -----------------------------------------------
                 * VALEURS
                 * -----------------------------------------------
                 */

                $totalImpressions = $this->toInteger(
                    $row[$totalColumn] ?? 0
                );

                $eniTotalMonth = $this->toInteger(
                    $row[$eniColumn] ?? 0
                );

                $printerCount = 0;

                if ($printerColumn !== null) {
                    $printerCount = $this->toInteger(
                        $row[$printerColumn] ?? 0
                    );
                }

                /*
                 * -----------------------------------------------
                 * RECHERCHE EXISTANTE
                 * -----------------------------------------------
                 *
                 * C'est ici que le comportement UPDATE intervient.
                 *
                 * locationId + year + month
                 */

                $locationStat =
                    $this->locationStatRepository->findOneByPeriod(
                        $locationId,
                        $year,
                        $month
                    );

                if ($locationStat === null) {
                    /*
                     * -------------------------------------------
                     * CREATE
                     * -------------------------------------------
                     */

                    $locationStat = new LocationStat();

                    $locationStat
                        ->setLocationId($locationId)
                        ->setYear($year)
                        ->setMonth($month);

                    $this->em->persist($locationStat);

                    $created++;
                } else {
                    /*
                     * -------------------------------------------
                     * UPDATE
                     * -------------------------------------------
                     */

                    $updated++;
                }

                /*
                 * -----------------------------------------------
                 * UPDATE VALUES
                 * -----------------------------------------------
                 */

                $locationStat
                    ->setTotalImpressions(
                        $totalImpressions
                    )
                    ->setEniTotalMonth(
                        $eniTotalMonth
                    )
                    ->setPrinterCount(
                        $printerCount
                    );

                /*
                 * Percentage est calculé automatiquement
                 * par LocationStat.
                 *
                 * Donc on NE prend pas la valeur Excel.
                 */
            }

            /*
             * -----------------------------------------------------
             * RAPPORT MONTHLY
             * -----------------------------------------------------
             *
             * On crée le Report s'il n'existe pas.
             *
             * S'il existe déjà:
             * UPDATE.
             *
             * Cela évite les doublons lors d'un second import.
             */

            $report = $this->reportRepository->findByPeriod(
                $year,
                $month
            );

            if ($report === null) {
                $report = new Report();

                $report
                    ->setName(
                        sprintf(
                            'Rapport mensuel %02d/%d',
                            $month,
                            $year
                        )
                    )
                    ->setType('MONTHLY')
                    ->setYear($year)
                    ->setMonth($month)
                    ->setStatus('GENERATED');

                $this->em->persist($report);
            } else {
                $report
                    ->setStatus('GENERATED');

                /*
                 * On ne crée pas un deuxième rapport.
                 */
            }

            /*
             * -----------------------------------------------------
             * FILE IMPORT SUCCESS
             * -----------------------------------------------------
             */

            $processed = $created + $updated;

            $import->markAsSuccess($processed);

            /*
             * -----------------------------------------------------
             * FLUSH
             * -----------------------------------------------------
             */

            $this->em->flush();

            /*
             * Libérer la mémoire PhpSpreadsheet.
             */

            $spreadsheet->disconnectWorksheets();
            unset($spreadsheet);

            /*
             * -----------------------------------------------------
             * RESPONSE
             * -----------------------------------------------------
             */

            $response = $this->json([
                'message' => 'Reporting mensuel importé avec succès.',

                'request_id' => $requestId,

                'data' => [
                    'year' => $year,
                    'month' => $month,

                    'created' => $created,
                    'updated' => $updated,
                    'skipped' => $skipped,
                    'processed' => $processed,

                    'warnings' => $warnings,

                    'report' => [
                        'id' => $report->getId(),
                        'type' => $report->getType(),
                        'status' => $report->getStatus(),
                    ],

                    'import' => $this->normalizer->normalize(
                        $import,
                        null,
                        ['groups' => ['import_file:read']]
                    ),
                ],
            ], Response::HTTP_CREATED);

            $response->headers->set(
                'X-Request-Id',
                $requestId
            );

            return $response;

        } catch (\Throwable $e) {
            /*
             * -----------------------------------------------------
             * ERROR
             * -----------------------------------------------------
             */

            $this->em->clear();

            /*
             * On essaie de remettre l'import en FAILED.
             */

            try {
                $failedImport = $this->repository->find(
                    $import->getId()
                );

                if ($failedImport) {
                    $failedImport->markAsFailed(
                        $e->getMessage()
                    );

                    $this->em->flush();
                }
            } catch (\Throwable) {
                // Ne pas masquer l'erreur originale.
            }

            return $this->errorResponse(
                'Erreur lors de l\'importation du reporting mensuel.',
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $requestId,
                $e->getMessage()
            );
        }
    }

    /**
     * DELETE /api/import-files/{id}
     */
    #[Route(
        '/{id}',
        methods: ['DELETE'],
        requirements: ['id' => '\d+']
    )]
    public function delete(int $id): JsonResponse
    {
        $import = $this->repository->find($id);

        if (!$import) {
            return $this->json([
                'error' => 'Import file not found',
            ], Response::HTTP_NOT_FOUND);
        }

        $filePath = $import->getFilePath();

        if ($filePath) {
            $absolutePath = $this->getParameter(
                'kernel.project_dir'
            ) . '/' . $filePath;

            if (is_file($absolutePath)) {
                @unlink($absolutePath);
            }
        }

        $this->em->remove($import);
        $this->em->flush();

        return $this->json([
            'message' => 'Import supprimé avec succès.',
            'id' => $id,
        ]);
    }

    /*
     * ============================================================
     * HELPERS
     * ============================================================
     */

    /**
     * Normalise un header Excel.
     */
    private function normalizeHeader(string $value): string
    {
        $value = trim($value);

        $value = mb_strtolower(
            $value,
            'UTF-8'
        );

        /*
         * Supprimer accents.
         */

        $value = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $value
        ) ?: $value;

        $value = preg_replace(
            '/[^a-z0-9]+/',
            ' ',
            $value
        );

        return trim($value);
    }

    /**
     * Normalise un nom de location.
     */
    private function normalizeLocationName(
        string $value
    ): string {
        $value = trim($value);

        $value = mb_strtoupper(
            $value,
            'UTF-8'
        );

        $value = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $value
        ) ?: $value;

        $value = preg_replace(
            '/[^A-Z0-9]+/',
            ' ',
            $value
        );

        return trim($value);
    }

    /**
     * Trouve une colonne parmi plusieurs variantes.
     */
    private function findColumn(
        array $headers,
        array $possibleNames
    ): ?string {
        foreach ($possibleNames as $name) {
            $normalized = $this->normalizeHeader($name);

            if (isset($headers[$normalized])) {
                return $headers[$normalized];
            }
        }

        return null;
    }

    /**
     * Transforme une valeur Excel en entier.
     */
    private function toInteger(mixed $value): int
    {
        if ($value === null || $value === '') {
            return 0;
        }

        if (is_int($value)) {
            return max(0, $value);
        }

        if (is_float($value)) {
            return max(0, (int) round($value));
        }

        $value = trim((string) $value);

        /*
         * Supprimer espaces normaux et espaces insécables.
         */

        $value = str_replace(
            [
                ' ',
                "\u{00A0}",
                "\u{202F}",
            ],
            '',
            $value
        );

        /*
         * Exemple:
         *
         * 16,715
         * 16.715
         * 16715
         */

        if (
            str_contains($value, ',')
            && !str_contains($value, '.')
        ) {
            /*
             * Si c'est un nombre entier avec séparateur de milliers:
             *
             * 16,715 -> 16715
             */
            $value = str_replace(',', '', $value);
        }

        $value = preg_replace(
            '/[^0-9\-]/',
            '',
            $value
        );

        if ($value === '' || $value === '-') {
            return 0;
        }

        return max(
            0,
            (int) $value
        );
    }

    /**
     * Vérifie si une ligne est vide.
     */
    private function isEmptyRow(array $row): bool
    {
        foreach ($row as $value) {
            if (
                $value !== null
                && trim((string) $value) !== ''
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Décode locationMap envoyé en FormData.
     *
     * Exemple:
     *
     * {
     *   "NENE-MARINE": 1,
     *   "LITCHINDJILI": 2
     * }
     */
    private function decodeLocationMap(
        mixed $value
    ): array {
        if ($value === null || $value === '') {
            return [];
        }

        if (is_array($value)) {
            $rawMap = $value;
        } else {
            $rawMap = json_decode(
                (string) $value,
                true
            );
        }

        if (!is_array($rawMap)) {
            throw new \InvalidArgumentException(
                'locationMap doit être un JSON valide.'
            );
        }

        $map = [];

        foreach ($rawMap as $name => $id) {
            if (
                !is_numeric($id)
                || (int) $id <= 0
            ) {
                continue;
            }

            $map[
                $this->normalizeLocationName(
                    (string) $name
                )
            ] = (int) $id;
        }

        return $map;
    }

    private function isValidYear(int $year): bool
    {
        return $year >= 2000 && $year <= 2100;
    }

    private function isValidMonth(int $month): bool
    {
        return $month >= 1 && $month <= 12;
    }

    private function errorResponse(
        string $message,
        int $status,
        string $requestId,
        ?string $details = null
    ): JsonResponse {
        $data = [
            'error' => $message,
            'request_id' => $requestId,
        ];

        if ($details !== null) {
            $data['details'] = $details;
        }

        $response = $this->json(
            $data,
            $status
        );

        $response->headers->set(
            'X-Request-Id',
            $requestId
        );

        return $response;
    }
}