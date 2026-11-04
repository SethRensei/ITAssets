<?php

namespace App\Controller\Api;

use App\Entity\Printer;
use App\Entity\PrinterStat;
use App\Repository\PrinterRepository;
use App\Repository\PrinterStatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/printer-stats')]
final class PrinterStatApiController extends AbstractController
{
    public function __construct(
        private readonly PrinterStatRepository $repository,
        private readonly PrinterRepository $printerRepository,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    private function requestId(): string
    {
        return Uuid::v4()->toRfc4122();
    }

    private function normalizeKey(mixed $value): string
    {
        $value = trim((string) $value);
        $value = preg_replace('/^\xEF\xBB\xBF/', '', $value);

        $value = str_replace(
            ["’", "'", '"', "\xc2\xa0"],
            ['', '', '', ' '],
            $value
        );

        $value = mb_strtolower($value, 'UTF-8');

        $value = iconv(
            'UTF-8',
            'ASCII//TRANSLIT//IGNORE',
            $value
        ) ?: $value;

        return preg_replace('/[^a-z0-9]+/', '', $value);
    }

    private function normalizeRow(array $row): array
    {
        $normalized = [];

        foreach ($row as $key => $value) {
            $normalized[$this->normalizeKey($key)] = $value;
        }

        return $normalized;
    }

    private function getValue(
        array $row,
        array $aliases,
        mixed $default = null
    ): mixed {
        foreach ($aliases as $alias) {
            $key = $this->normalizeKey($alias);

            if (array_key_exists($key, $row)) {
                return $row[$key];
            }
        }

        return $default;
    }

    private function toInteger(mixed $value): int
    {
        if (is_int($value)) {
            return $value;
        }

        if (is_float($value)) {
            return (int) $value;
        }

        $value = str_replace(
            [',', ' ', "\xc2\xa0"],
            '',
            trim((string) ($value ?? ''))
        );

        return is_numeric($value) ? (int) $value : 0;
    }

    private function normalizeStat(PrinterStat $stat): array
    {
        return $this->normalizer->normalize(
            $stat,
            null,
            ['groups' => ['printer_stat:read']]
        );
    }

    private function setUserOrganization(
        PrinterStat $stat,
        array $data
    ): void {
        if (array_key_exists('serviceName', $data)) {
            $stat->setServiceName(
                $data['serviceName'] !== null
                    ? trim((string) $data['serviceName'])
                    : null
            );
        }

        if (array_key_exists('departmentName', $data)) {
            $stat->setdepartmentName(
                $data['departmentName'] !== null
                    ? trim((string) $data['departmentName'])
                    : null
            );
        }

        if (array_key_exists('divisionName', $data)) {
            $stat->setdivisionName(
                $data['divisionName'] !== null
                    ? trim((string) $data['divisionName'])
                    : null
            );
        }
    }

    private function setImpressions(
        PrinterStat $stat,
        int $bw,
        int $color,
        int $total
    ): void {
        $stat->setBwImpressions($bw);
        $stat->setColorImpressions($color);
        $stat->setTotalImpressions($total);
    }

    private function setUser(
        PrinterStat $stat,
        string $fullname,
        string $username
    ): void {
        $stat->setFullname($fullname);
        $stat->setUsername($username);
    }

    private function setSourceType(
        PrinterStat $stat,
        mixed $sourceType,
        string $default = 'MANUAL'
    ): void {
        $source = strtoupper(trim((string) ($sourceType ?? $default)));

        $stat->setSourceType($source !== '' ? $source : $default);
    }

    #[Route('', name: 'api_printer_stat_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requestId = $this->requestId();

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $this->repository->findAll(),
                null,
                ['groups' => ['printer_stat:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_printer_stat_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $requestId = $this->requestId();
        $stat = $this->repository->find($id);

        if (!$stat) {
            return $this->json([
                'error' => 'Printer statistic not found',
                'code' => 404,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $response = $this->json([
            'data' => $this->normalizeStat($stat),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('', name: 'api_printer_stat_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = $this->requestId();
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $printer = $this->printerRepository->find(
            (int) ($data['printerId'] ?? 0)
        );

        if (!$printer) {
            return $this->json([
                'error' => 'Printer not found',
                'code' => 404,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $year = (int) ($data['year'] ?? date('Y'));
        $month = (int) ($data['month'] ?? date('n'));

        if ($year < 2000 || $year > 2100) {
            return $this->json([
                'error' => 'Invalid year',
                'request_id' => $requestId,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        if ($month < 1 || $month > 12) {
            return $this->json([
                'error' => 'Month must be between 1 and 12',
                'request_id' => $requestId,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $fullname = trim((string) ($data['fullname'] ?? ''));
        $username = trim((string) ($data['username'] ?? $data['user'] ?? ''));

        $bw = $this->toInteger($data['bwImpressions'] ?? 0);
        $color = $this->toInteger($data['colorImpressions'] ?? 0);
        $total = $this->toInteger(
            $data['totalImpressions'] ?? ($bw + $color)
        );

        $existing = $this->repository->findOneBy([
            'printer' => $printer,
            'year' => $year,
            'month' => $month,
            'fullname' => $fullname,
            'username' => $username,
        ]);

        if ($existing) {
            $sameData =
                ($existing->getBwImpressions() ?? 0) === $bw &&
                ($existing->getColorImpressions() ?? 0) === $color &&
                ($existing->getTotalImpressions() ?? 0) === $total;

            if ($sameData) {
                $response = $this->json([
                    'message' => 'Printer statistic already exists',
                    'created' => false,
                    'updated' => false,
                    'ignored' => true,
                    'data' => $this->normalizeStat($existing),
                ]);

                $response->headers->set('x-request-id', $requestId);

                return $response;
            }

            $this->setImpressions($existing, $bw, $color, $total);
            $this->setUser($existing, $fullname, $username);
            $this->setSourceType($existing, $data['sourceType'] ?? null);
            $this->setUserOrganization($existing, $data);
            $existing->setUpdatedAt(new \DateTimeImmutable());

            $em->flush();

            $response = $this->json([
                'message' => 'Printer statistic updated',
                'created' => false,
                'updated' => true,
                'ignored' => false,
                'data' => $this->normalizeStat($existing),
            ]);

            $response->headers->set('x-request-id', $requestId);

            return $response;
        }

        $stat = new PrinterStat();

        $stat->setPrinter($printer);
        $stat->setYear($year);
        $stat->setMonth($month);

        $this->setImpressions($stat, $bw, $color, $total);
        $this->setUser($stat, $fullname, $username);
        $this->setSourceType($stat, $data['sourceType'] ?? null);
        $this->setUserOrganization($stat, $data);

        $now = new \DateTimeImmutable();

        $stat->setCreatedAt($now);
        $stat->setUpdatedAt($now);

        $em->persist($stat);
        $em->flush();

        $response = $this->json([
            'message' => 'Printer statistic created',
            'created' => true,
            'updated' => false,
            'ignored' => false,
            'data' => $this->normalizeStat($stat),
        ], JsonResponse::HTTP_CREATED);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_printer_stat_update', requirements: ['id' => '\d+'], methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = $this->requestId();
        $stat = $this->repository->find($id);

        if (!$stat) {
            return $this->json([
                'error' => 'Printer statistic not found',
                'code' => 404,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (isset($data['printerId'])) {
            $printer = $this->printerRepository->find(
                (int) $data['printerId']
            );

            if (!$printer) {
                return $this->json([
                    'error' => 'Printer not found',
                    'code' => 404,
                    'request_id' => $requestId,
                ], JsonResponse::HTTP_NOT_FOUND);
            }

            $stat->setPrinter($printer);
        }

        if (array_key_exists('year', $data)) {
            $year = (int) $data['year'];

            if ($year < 2000 || $year > 2100) {
                return $this->json([
                    'error' => 'Invalid year',
                    'request_id' => $requestId,
                ], JsonResponse::HTTP_BAD_REQUEST);
            }

            $stat->setYear($year);
        }

        if (array_key_exists('month', $data)) {
            $month = (int) $data['month'];

            if ($month < 1 || $month > 12) {
                return $this->json([
                    'error' => 'Month must be between 1 and 12',
                    'request_id' => $requestId,
                ], JsonResponse::HTTP_BAD_REQUEST);
            }

            $stat->setMonth($month);
        }

        $bw = $stat->getBwImpressions() ?? 0;
        $color = $stat->getColorImpressions() ?? 0;

        if (array_key_exists('bwImpressions', $data)) {
            $bw = $this->toInteger($data['bwImpressions']);
        }

        if (array_key_exists('colorImpressions', $data)) {
            $color = $this->toInteger($data['colorImpressions']);
        }

        $total = array_key_exists('totalImpressions', $data)
            ? $this->toInteger($data['totalImpressions'])
            : $bw + $color;

        $this->setImpressions($stat, $bw, $color, $total);

        if (array_key_exists('sourceType', $data)) {
            $this->setSourceType($stat, $data['sourceType']);
        }

        if (array_key_exists('fullname', $data)) {
            $stat->setFullname(trim((string) $data['fullname']));
        }

        if (array_key_exists('username', $data)) {
            $stat->setUsername(trim((string) $data['username']));
        }

        $this->setUserOrganization($stat, $data);

        $duplicate = $this->repository->findOneBy([
            'printer' => $stat->getPrinter(),
            'year' => $stat->getYear(),
            'month' => $stat->getMonth(),
            'fullname' => $stat->getFullname(),
            'username' => $stat->getUsername(),
        ]);

        if ($duplicate && $duplicate->getId() !== $stat->getId()) {
            return $this->json([
                'error' => 'A printer statistic with the same printer, period and user already exists',
                'code' => 409,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_CONFLICT);
        }

        $stat->setUpdatedAt(new \DateTimeImmutable());

        $em->flush();

        $response = $this->json([
            'message' => 'Printer statistic updated',
            'data' => $this->normalizeStat($stat),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_printer_stat_delete', requirements: ['id' => '\d+'], methods: ['DELETE'])]
    public function delete(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = $this->requestId();
        $stat = $this->repository->find($id);

        if (!$stat) {
            return $this->json([
                'error' => 'Printer statistic not found',
                'code' => 404,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $em->remove($stat);
        $em->flush();

        $response = $this->json([
            'message' => 'Printer statistic deleted',
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/bulk-upsert', name: 'api_printer_stat_bulk_upsert', methods: ['POST'])]
    public function bulkUpsert(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = $this->requestId();
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'success' => false,
                'error' => 'Invalid JSON payload',
                'request_id' => $requestId,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        /*
         * Accept both payload formats:
         *
         * 1. { "rows": [...] }
         * 2. [...]
         */
        $rows = isset($data['rows']) ? $data['rows'] : $data;

        if (!is_array($rows)) {
            return $this->json([
                'success' => false,
                'error' => 'Rows must be an array',
                'request_id' => $requestId,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $received = count($rows);
        $created = 0;
        $updated = 0;
        $ignored = 0;
        $invalid = 0;

        $printersCreated = 0;
        $printersExisting = 0;

        $notFound = [];
        $errors = [];

        /*
         * Cache printers and statistics during this import.
         * This also prevents duplicates inside the same batch.
         */
        $printerCache = [];
        $statCache = [];

        foreach ($rows as $index => $originalRow) {
            try {
                if (!is_array($originalRow)) {
                    $invalid++;

                    $errors[] = [
                        'row' => $index + 1,
                        'reason' => 'Invalid row',
                    ];

                    continue;
                }

                $row = $this->normalizeRow($originalRow);

                $printerId = (int) $this->getValue(
                    $row,
                    ['printerId', 'printer_id'],
                    0
                );

                if ($printerId <= 0) {
                    $invalid++;

                    $errors[] = [
                        'row' => $index + 1,
                        'reason' => 'Printer ID is missing',
                    ];

                    continue;
                }

                /*
                 * Find printer using the cache.
                 */
                if (!array_key_exists($printerId, $printerCache)) {
                    $printerCache[$printerId] =
                        $this->printerRepository->find($printerId);
                }

                $printer = $printerCache[$printerId];

                if (!$printer instanceof Printer) {
                    $invalid++;
                    $notFound[] = $printerId;

                    $errors[] = [
                        'row' => $index + 1,
                        'printerId' => $printerId,
                        'reason' => 'Printer not found',
                    ];

                    continue;
                }

                $printersExisting++;

                /*
                 * Period
                 */
                $year = (int) $this->getValue(
                    $row,
                    ['year'],
                    date('Y')
                );

                $month = (int) $this->getValue(
                    $row,
                    ['month'],
                    date('n')
                );

                if ($year < 2000 || $year > 2100) {
                    $invalid++;

                    $errors[] = [
                        'row' => $index + 1,
                        'printerId' => $printerId,
                        'reason' => 'Invalid year',
                    ];

                    continue;
                }

                if ($month < 1 || $month > 12) {
                    $invalid++;

                    $errors[] = [
                        'row' => $index + 1,
                        'printerId' => $printerId,
                        'reason' => 'Invalid month',
                    ];

                    continue;
                }

                /*
                 * User identity
                 */
                $fullname = trim((string) $this->getValue(
                    $row,
                    ['fullname', 'fullName', 'nom complet', 'nom complet utilisateur'],
                    ''
                ));

                $username = trim((string) $this->getValue(
                    $row,
                    ['username', 'user', 'login', 'user name', 'nom utilisateur'],
                    ''
                ));

                /*
                 * Impressions
                 *
                 * Accepts both frontend property names and CSV headers.
                 */
                $color = $this->toInteger($this->getValue(
                    $row,
                    [
                        'colorImpressions',
                        'pages couleur',
                        'pages couleurs',
                        'color pages',
                        'pages color',
                        'color',
                        'couleur',
                    ],
                    0
                ));

                $bw = $this->toInteger($this->getValue(
                    $row,
                    [
                        'bwImpressions',
                        'bw',
                        'pages noir et blanc',
                        'black and white pages',
                        'black & white',
                        'black white pages',
                        'n&b',
                        'bw pages',
                    ],
                    0
                ));

                $totalValue = $this->getValue(
                    $row,
                    [
                        'totalImpressions',
                        'total de pages',
                        'total des pages',
                        'total pages',
                        'total',
                    ]
                );

                $total = ($totalValue !== null && $totalValue !== '')
                    ? $this->toInteger($totalValue)
                    : $bw + $color;

                /*
                 * User organization.
                 */
                $serviceName = $this->getValue(
                    $row,
                    ['serviceName', 'service']
                );

                $departmentName = $this->getValue(
                    $row,
                    ['departmentName', 'department', 'departement']
                );

                $divisionName = $this->getValue(
                    $row,
                    ['divisionName', 'division']
                );

                $sourceType = $this->getValue(
                    $row,
                    ['sourceType', 'source'],
                    'PAPERCUT'
                );

                /*
                 * Logical identity:
                 *
                 * printer + year + month + fullname + username
                 *
                 * Do not use printer ID alone because one printer
                 * can have several users.
                 */
                $identity = implode('|', [
                    $printerId,
                    $year,
                    $month,
                    $this->normalizeKey($fullname),
                    $this->normalizeKey($username),
                ]);

                /*
                 * Check current batch cache first.
                 * Then check the database.
                 */
                if (!array_key_exists($identity, $statCache)) {
                    $statCache[$identity] = $this->repository->findOneBy([
                        'printer' => $printer,
                        'year' => $year,
                        'month' => $month,
                        'fullname' => $fullname,
                        'username' => $username,
                    ]);
                }

                $stat = $statCache[$identity];

                /*
                 * Existing statistic: update only if values changed.
                 */
                if ($stat instanceof PrinterStat) {
                    $sameData =
                        ($stat->getBwImpressions() ?? 0) === $bw &&
                        ($stat->getColorImpressions() ?? 0) === $color &&
                        ($stat->getTotalImpressions() ?? 0) === $total;

                    $sameOrganization =
                        ($stat->getServiceName() ?? null) === $serviceName &&
                        ($stat->getdepartmentName() ?? null) === $departmentName &&
                        ($stat->getdivisionName() ?? null) === $divisionName;

                    if ($sameData && $sameOrganization) {
                        $ignored++;
                        continue;
                    }

                    /*
                     * Replace values; do not add to existing counters.
                     */
                    $this->setImpressions($stat, $bw, $color, $total);
                    $this->setUser($stat, $fullname, $username);
                    $this->setSourceType($stat, $sourceType, 'PAPERCUT');

                    $stat->setServiceName(
                        $serviceName !== null
                            ? trim((string) $serviceName)
                            : null
                    );

                    $stat->setdepartmentName(
                        $departmentName !== null
                            ? trim((string) $departmentName)
                            : null
                    );

                    $stat->setdivisionName(
                        $divisionName !== null
                            ? trim((string) $divisionName)
                            : null
                    );

                    $stat->setUpdatedAt(new \DateTimeImmutable());

                    $updated++;
                    continue;
                }

                /*
                 * New statistic.
                 */
                $stat = new PrinterStat();

                $stat->setPrinter($printer);
                $stat->setYear($year);
                $stat->setMonth($month);

                $this->setImpressions($stat, $bw, $color, $total);
                $this->setUser($stat, $fullname, $username);
                $this->setSourceType($stat, $sourceType, 'PAPERCUT');

                $stat->setServiceName(
                    $serviceName !== null
                        ? trim((string) $serviceName)
                        : null
                );

                $stat->setdepartmentName(
                    $departmentName !== null
                        ? trim((string) $departmentName)
                        : null
                );

                $stat->setdivisionName(
                    $divisionName !== null
                        ? trim((string) $divisionName)
                        : null
                );

                $now = new \DateTimeImmutable();

                $stat->setCreatedAt($now);
                $stat->setUpdatedAt($now);

                $em->persist($stat);

                /*
                 * Store the new entity immediately in the cache.
                 * A duplicate row later in this same batch will update it.
                 */
                $statCache[$identity] = $stat;

                $created++;
            } catch (\Throwable $e) {
                $invalid++;

                $errors[] = [
                    'row' => $index + 1,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        /*
         * One flush after processing the complete batch.
         */
        try {
            $em->flush();
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'received' => $received,
                'created' => $created,
                'updated' => $updated,
                'ignored' => $ignored,
                'invalid' => $invalid,
                'printersCreated' => $printersCreated,
                'printersExisting' => $printersExisting,
                'error' => 'Import failed during database flush',
                'details' => $e->getMessage(),
                'request_id' => $requestId,
                'errors' => $errors,
            ], JsonResponse::HTTP_INTERNAL_SERVER_ERROR);
        }

        $response = $this->json([
            'success' => true,
            'received' => $received,
            'created' => $created,
            'updated' => $updated,
            'ignored' => $ignored,
            'invalid' => $invalid,
            'printersCreated' => $printersCreated,
            'printersExisting' => $printersExisting,
            'notFoundPrinters' => array_values(array_unique($notFound)),
            'errors' => $errors,
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }
}
