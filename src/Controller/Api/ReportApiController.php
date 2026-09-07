<?php

namespace App\Controller\Api;

use App\Entity\Report;
use App\Repository\ReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/reports')]
final class ReportApiController extends AbstractController
{
    public function __construct(
        private readonly ReportRepository $repository,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    /**
     * GET /api/reports
     *
     * Retourne tous les rapports,
     * du plus récent au plus ancien.
     */
    #[Route('', name: 'api_report_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        try {
            $reports = $this->repository->findAllOrdered();

            $data = $this->normalizer->normalize(
                $reports,
                null,
                ['groups' => ['report:read']]
            );

            $response = $this->json([
                'data' => $data,
                'count' => count($reports),
            ]);

            $response->headers->set(
                'x-request-id',
                $requestId
            );

            return $response;

        } catch (\Throwable $e) {
            return $this->errorResponse(
                'Unable to retrieve reports',
                500,
                $requestId
            );
        }
    }

    /**
     * GET /api/reports/{id}
     */
    #[Route('/{id}', name: 'api_report_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $report = $this->repository->find($id);

        if (!$report) {
            return $this->errorResponse(
                'Report not found',
                404,
                $requestId
            );
        }

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $report,
                null,
                ['groups' => ['report:read']]
            ),
        ]);

        $response->headers->set(
            'x-request-id',
            $requestId
        );

        return $response;
    }

    /**
     * GET /api/reports/period/{year}/{month}
     *
     * Exemple :
     * /api/reports/period/2026/9
     */
    #[Route(
        '/period/{year}/{month}',
        name: 'api_report_period',
        methods: ['GET']
    )]
    public function byPeriod(
        int $year,
        int $month
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        if (!$this->isValidYear($year)) {
            return $this->errorResponse(
                'Invalid year',
                400,
                $requestId
            );
        }

        if (!$this->isValidMonth($month)) {
            return $this->errorResponse(
                'Month must be between 1 and 12',
                400,
                $requestId
            );
        }

        $report = $this->repository->findByPeriod(
            $year,
            $month
        );

        if (!$report) {
            return $this->errorResponse(
                'Report not found for this period',
                404,
                $requestId
            );
        }

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $report,
                null,
                ['groups' => ['report:read']]
            ),
        ]);

        $response->headers->set(
            'x-request-id',
            $requestId
        );

        return $response;
    }

    /**
     * GET /api/reports/year/{year}
     */
    #[Route(
        '/year/{year}',
        name: 'api_report_year',
        methods: ['GET']
    )]
    public function byYear(int $year): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        if (!$this->isValidYear($year)) {
            return $this->errorResponse(
                'Invalid year',
                400,
                $requestId
            );
        }

        try {
            $reports = $this->repository->findByYear($year);

            $response = $this->json([
                'data' => $this->normalizer->normalize(
                    $reports,
                    null,
                    ['groups' => ['report:read']]
                ),
                'count' => count($reports),
                'year' => $year,
            ]);

            $response->headers->set(
                'x-request-id',
                $requestId
            );

            return $response;

        } catch (\Throwable $e) {
            return $this->errorResponse(
                'Unable to retrieve reports',
                500,
                $requestId
            );
        }
    }

    /**
     * POST /api/reports
     */
    #[Route('', name: 'api_report_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $data = $this->decodeJson($request);

        if ($data instanceof JsonResponse) {
            $data->headers->set(
                'x-request-id',
                $requestId
            );

            return $data;
        }

        /*
         * YEAR
         */
        $year = isset($data['year'])
            ? (int) $data['year']
            : (int) date('Y');

        if (!$this->isValidYear($year)) {
            return $this->errorResponse(
                'Invalid year',
                400,
                $requestId
            );
        }

        /*
         * MONTH
         */
        $month = array_key_exists('month', $data)
            ? ($data['month'] === null
                ? null
                : (int) $data['month'])
            : null;

        if (
            $month !== null &&
            !$this->isValidMonth($month)
        ) {
            return $this->errorResponse(
                'Month must be between 1 and 12',
                400,
                $requestId
            );
        }

        /*
         * TYPE
         */
        $type = strtoupper(
            trim((string) ($data['type'] ?? 'MONTHLY'))
        );

        if (!$this->isValidType($type)) {
            return $this->errorResponse(
                'Invalid report type',
                400,
                $requestId
            );
        }

        /*
         * MONTHLY doit avoir un mois.
         */
        if ($type === 'MONTHLY' && $month === null) {
            return $this->errorResponse(
                'Month is required for a monthly report',
                400,
                $requestId
            );
        }

        /*
         * YEARLY ne nécessite pas de mois.
         */
        if ($type === 'YEARLY') {
            $month = null;
        }

        /*
         * STATUS
         */
        $status = strtoupper(
            trim((string) ($data['status'] ?? 'DRAFT'))
        );

        if (!$this->isValidStatus($status)) {
            return $this->errorResponse(
                'Invalid report status',
                400,
                $requestId
            );
        }

        /*
         * NAME
         */
        $name = trim(
            (string) ($data['name'] ?? '')
        );

        if ($name === '') {
            $name = $this->generateReportName(
                $type,
                $year,
                $month
            );
        }

        /*
         * Vérification doublon.
         */
        if ($this->repository->existsForPeriod(
            $year,
            $month
        )) {
            return $this->errorResponse(
                'A report already exists for this period',
                409,
                $requestId
            );
        }

        /*
         * CREATE
         */
        $report = new Report();

        $report
            ->setName($name)
            ->setType($type)
            ->setYear($year)
            ->setMonth($month)
            ->setStatus($status);

        if (
            array_key_exists('filePath', $data) &&
            $data['filePath'] !== null
        ) {
            $report->setFilePath(
                trim((string) $data['filePath'])
            );
        }

        try {
            $em->persist($report);
            $em->flush();

        } catch (\Throwable $e) {
            return $this->errorResponse(
                'Unable to create report',
                500,
                $requestId
            );
        }

        $response = $this->json([
            'message' => 'Report created successfully',
            'data' => $this->normalizer->normalize(
                $report,
                null,
                ['groups' => ['report:read']]
            ),
        ], 201);

        $response->headers->set(
            'x-request-id',
            $requestId
        );

        return $response;
    }

    /**
     * PUT/PATCH /api/reports/{id}
     */
    #[Route(
        '/{id}',
        name: 'api_report_update',
        methods: ['PUT', 'PATCH']
    )]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $report = $this->repository->find($id);

        if (!$report) {
            return $this->errorResponse(
                'Report not found',
                404,
                $requestId
            );
        }

        $data = $this->decodeJson($request);

        if ($data instanceof JsonResponse) {
            $data->headers->set(
                'x-request-id',
                $requestId
            );

            return $data;
        }

        /*
         * NAME
         */
        if (array_key_exists('name', $data)) {
            $name = trim((string) $data['name']);

            if ($name === '') {
                return $this->errorResponse(
                    'Name cannot be empty',
                    400,
                    $requestId
                );
            }

            $report->setName($name);
        }

        /*
         * TYPE
         */
        if (array_key_exists('type', $data)) {
            $type = strtoupper(
                trim((string) $data['type'])
            );

            if (!$this->isValidType($type)) {
                return $this->errorResponse(
                    'Invalid report type',
                    400,
                    $requestId
                );
            }

            $report->setType($type);

            if ($type === 'YEARLY') {
                $report->setMonth(null);
            }
        }

        /*
         * YEAR
         */
        if (array_key_exists('year', $data)) {
            $year = (int) $data['year'];

            if (!$this->isValidYear($year)) {
                return $this->errorResponse(
                    'Invalid year',
                    400,
                    $requestId
                );
            }

            $report->setYear($year);
        }

        /*
         * MONTH
         */
        if (array_key_exists('month', $data)) {
            $month = $data['month'] === null
                ? null
                : (int) $data['month'];

            if (
                $month !== null &&
                !$this->isValidMonth($month)
            ) {
                return $this->errorResponse(
                    'Month must be between 1 and 12',
                    400,
                    $requestId
                );
            }

            if ($report->getType() === 'MONTHLY' && $month === null) {
                return $this->errorResponse(
                    'Month is required for a monthly report',
                    400,
                    $requestId
                );
            }

            $report->setMonth($month);
        }

        /*
         * STATUS
         */
        if (array_key_exists('status', $data)) {
            $status = strtoupper(
                trim((string) $data['status'])
            );

            if (!$this->isValidStatus($status)) {
                return $this->errorResponse(
                    'Invalid report status',
                    400,
                    $requestId
                );
            }

            $report->setStatus($status);
        }

        /*
         * FILE PATH
         */
        if (array_key_exists('filePath', $data)) {
            $report->setFilePath(
                $data['filePath'] === null
                    ? null
                    : trim((string) $data['filePath'])
            );
        }

        try {
            $em->flush();

        } catch (\Throwable $e) {
            return $this->errorResponse(
                'Unable to update report',
                500,
                $requestId
            );
        }

        $response = $this->json([
            'message' => 'Report updated successfully',
            'data' => $this->normalizer->normalize(
                $report,
                null,
                ['groups' => ['report:read']]
            ),
        ]);

        $response->headers->set(
            'x-request-id',
            $requestId
        );

        return $response;
    }

    /**
     * DELETE /api/reports/{id}
     */
    #[Route(
        '/{id}',
        name: 'api_report_delete',
        methods: ['DELETE']
    )]
    public function delete(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $report = $this->repository->find($id);

        if (!$report) {
            return $this->errorResponse(
                'Report not found',
                404,
                $requestId
            );
        }

        try {
            $em->remove($report);
            $em->flush();

        } catch (\Throwable $e) {
            return $this->errorResponse(
                'Unable to delete report',
                500,
                $requestId
            );
        }

        $response = $this->json([
            'message' => 'Report deleted successfully',
            'request_id' => $requestId,
        ]);

        $response->headers->set(
            'x-request-id',
            $requestId
        );

        return $response;
    }

    /**
     * Decode JSON body.
     */
    private function decodeJson(
        Request $request
    ): array|JsonResponse {
        $content = trim($request->getContent());

        if ($content === '') {
            return $this->json([
                'error' => 'Request body is empty',
                'code' => 400,
            ], 400);
        }

        try {
            $data = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
            ], 400);
        }

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
            ], 400);
        }

        return $data;
    }

    /**
     * Validate year.
     */
    private function isValidYear(int $year): bool
    {
        return $year >= 2000 && $year <= 2100;
    }

    /**
     * Validate month.
     */
    private function isValidMonth(int $month): bool
    {
        return $month >= 1 && $month <= 12;
    }

    /**
     * Validate report type.
     */
    private function isValidType(string $type): bool
    {
        return in_array(
            $type,
            ['MONTHLY', 'YEARLY'],
            true
        );
    }

    /**
     * Validate report status.
     */
    private function isValidStatus(string $status): bool
    {
        return in_array(
            $status,
            [
                'DRAFT',
                'GENERATED',
                'VALIDATED',
            ],
            true
        );
    }

    /**
     * Generate default report name.
     */
    private function generateReportName(
        string $type,
        int $year,
        ?int $month
    ): string {
        if ($type === 'YEARLY') {
            return sprintf(
                'Rapport annuel %d',
                $year
            );
        }

        return sprintf(
            'Rapport mensuel %02d/%d',
            $month,
            $year
        );
    }

    /**
     * Standard error response.
     */
    private function errorResponse(
        string $message,
        int $status,
        string $requestId
    ): JsonResponse {
        $response = $this->json([
            'error' => $message,
            'code' => $status,
            'request_id' => $requestId,
        ], $status);

        $response->headers->set(
            'x-request-id',
            $requestId
        );

        return $response;
    }
}

