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
     */
    #[Route('', name: 'api_report_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $reports = $this->repository->findAll();

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $reports,
                null,
                ['groups' => ['report:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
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
            return $this->json([
                'error' => 'Report not found',
                'code' => 404,
                'request_id' => $requestId,
            ], 404);
        }

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $report,
                null,
                ['groups' => ['report:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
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

        $content = $request->getContent();

        if ($content === '') {
            return $this->json([
                'error' => 'Request body is empty',
                'code' => 400,
                'request_id' => $requestId,
            ], 400);
        }

        try {
            $data = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $e) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
                'request_id' => $requestId,
            ], 400);
        }

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
                'request_id' => $requestId,
            ], 400);
        }

        $report = new Report();

        $report->setName(
            isset($data['name'])
                ? (string) $data['name']
                : ''
        );

        $report->setType(
            isset($data['type'])
                ? strtoupper((string) $data['type'])
                : 'MONTHLY'
        );

        $report->setYear(
            isset($data['year'])
                ? (int) $data['year']
                : (int) date('Y')
        );

        $report->setMonth(
            isset($data['month']) && $data['month'] !== null
                ? (int) $data['month']
                : null
        );

        $report->setFilePath(
            isset($data['filePath'])
                ? (string) $data['filePath']
                : ''
        );

        $report->setStatus(
            isset($data['status'])
                ? strtoupper((string) $data['status'])
                : 'DRAFT'
        );

        $report->setGeneratedAt(
            new \DateTimeImmutable()
        );

        try {
            $em->persist($report);
            $em->flush();
        } catch (\Throwable $e) {
            return $this->json([
                'error' => 'Unable to create report',
                'code' => 500,
                'request_id' => $requestId,
            ], 500);
        }

        $response = $this->json([
            'message' => 'Report created successfully',
            'data' => $this->normalizer->normalize(
                $report,
                null,
                ['groups' => ['report:read']]
            ),
        ], 201);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    /**
     * DELETE /api/reports/{id}
     */
    #[Route('/{id}', name: 'api_report_delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $report = $this->repository->find($id);

        if (!$report) {
            return $this->json([
                'error' => 'Report not found',
                'code' => 404,
                'request_id' => $requestId,
            ], 404);
        }

        try {
            $em->remove($report);
            $em->flush();
        } catch (\Throwable $e) {
            return $this->json([
                'error' => 'Unable to delete report',
                'code' => 500,
                'request_id' => $requestId,
            ], 500);
        }

        $response = $this->json([
            'message' => 'Report deleted successfully',
            'request_id' => $requestId,
        ], 200);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }
}

