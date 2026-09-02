<?php

namespace App\Controller\Api;

use App\Entity\ReportingPeriod;
use App\Repository\ReportingPeriodRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/reporting-periods')]
final class ReportingPeriodApiController extends AbstractController
{
    public function __construct(
        private readonly ReportingPeriodRepository $repository,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $this->repository->findAll(),
                null,
                ['groups' => ['reporting_period:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $period = $this->repository->find($id);

        if (!$period) {
            return $this->json([
                'error' => 'Reporting period not found',
                'code' => 404,
                'request_id' => $requestId,
            ], 404);
        }

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $period,
                null,
                ['groups' => ['reporting_period:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $data = json_decode(
            $request->getContent(),
            true
        );

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
                'request_id' => $requestId,
            ], 400);
        }

        $period = new ReportingPeriod();

        $period->setYear(
            (int) ($data['year'] ?? date('Y'))
        );

        $period->setMonth(
            (int) ($data['month'] ?? date('n'))
        );

        $period->setStatus(
            strtoupper(
                $data['status'] ?? 'OPEN'
            )
        );

        if (
            strtoupper($data['status'] ?? 'OPEN')
            === 'CLOSED'
        ) {
            $period->setValidatedAt(
                new \DateTimeImmutable()
            );
        }

        $period->setCreatedAt(
            new \DateTimeImmutable()
        );

        $period->setUpdatedAt(
            new \DateTimeImmutable()
        );

        $em->persist($period);
        $em->flush();

        $response = $this->json([
            'message' => 'Reporting period created',
            'data' => $this->normalizer->normalize(
                $period,
                null,
                ['groups' => ['reporting_period:read']]
            ),
        ], 201);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $period = $this->repository->find($id);

        if (!$period) {
            return $this->json([
                'error' => 'Reporting period not found',
                'code' => 404,
                'request_id' => $requestId,
            ], 404);
        }

        $data = json_decode(
            $request->getContent(),
            true
        );

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
                'request_id' => $requestId,
            ], 400);
        }

        if (isset($data['year'])) {
            $period->setYear(
                (int) $data['year']
            );
        }

        if (isset($data['month'])) {
            $period->setMonth(
                (int) $data['month']
            );
        }

        if (isset($data['status'])) {

            $status = strtoupper(
                $data['status']
            );

            $period->setStatus($status);

            if ($status === 'CLOSED') {
                $period->setValidatedAt(
                    new \DateTimeImmutable()
                );
            }
        }

        $period->setUpdatedAt(
            new \DateTimeImmutable()
        );

        $em->flush();

        $response = $this->json([
            'message' => 'Reporting period updated',
            'data' => $this->normalizer->normalize(
                $period,
                null,
                ['groups' => ['reporting_period:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $period = $this->repository->find($id);

        if (!$period) {
            return $this->json([
                'error' => 'Reporting period not found',
                'code' => 404,
                'request_id' => $requestId,
            ], 404);
        }

        $em->remove($period);
        $em->flush();

        $response = $this->json([
            'message' => 'Reporting period deleted',
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }
}