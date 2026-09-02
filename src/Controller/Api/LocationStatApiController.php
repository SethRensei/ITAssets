<?php

namespace App\Controller\Api;

use App\Entity\LocationStat;
use App\Repository\LocationStatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/location-stats')]
final class LocationStatApiController extends AbstractController
{
    public function __construct(
        private readonly LocationStatRepository $repository,
        private readonly NormalizerInterface $normalizer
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
                ['groups' => ['location_stat:read']]
            )
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $entity = $this->repository->find($id);

        if (!$entity) {
            return $this->json([
                'error' => 'Location statistic not found',
                'code' => 404,
                'request_id' => $requestId
            ], 404);
        }

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $entity,
                null,
                ['groups' => ['location_stat:read']]
            )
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
                'request_id' => $requestId
            ], 400);
        }

        $stat = new LocationStat();

        $stat->setLocationId(
            (int) ($data['locationId'] ?? 0)
        );

        $stat->setLocationName(
            $data['locationName'] ?? ''
        );

        $stat->setYear(
            (int) ($data['year'] ?? date('Y'))
        );

        $stat->setMonth(
            (int) ($data['month'] ?? date('n'))
        );

        $stat->setTotalImpressions(
            (int) ($data['totalImpressions'] ?? 0)
        );

        $stat->setEniTotalMonth(
            (int) ($data['eniTotalMonth'] ?? 0)
        );

        $stat->setPrinterCount(
            (int) ($data['printerCount'] ?? 0)
        );

        $percentage = 0;

        if ($stat->getEniTotalMonth() > 0) {
            $percentage = round(
                (
                    $stat->getTotalImpressions()
                    /
                    $stat->getEniTotalMonth()
                ) * 100,
                2
            );
        }

        $stat->setPercentageOfEni(
            $percentage
        );

        $stat->setCreatedAt(
            new \DateTimeImmutable()
        );

        $stat->setUpdatedAt(
            new \DateTimeImmutable()
        );

        $em->persist($stat);
        $em->flush();

        $response = $this->json([
            'message' => 'Location statistic created',
            'data' => $this->normalizer->normalize(
                $stat,
                null,
                ['groups' => ['location_stat:read']]
            )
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

        $stat = $this->repository->find($id);

        if (!$stat) {
            return $this->json([
                'error' => 'Location statistic not found',
                'code' => 404,
                'request_id' => $requestId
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
                'request_id' => $requestId
            ], 400);
        }

        if (isset($data['locationName'])) {
            $stat->setLocationName($data['locationName']);
        }

        if (isset($data['totalImpressions'])) {
            $stat->setTotalImpressions(
                (int) $data['totalImpressions']
            );
        }

        if (isset($data['eniTotalMonth'])) {
            $stat->setEniTotalMonth(
                (int) $data['eniTotalMonth']
            );
        }

        if (isset($data['printerCount'])) {
            $stat->setPrinterCount(
                (int) $data['printerCount']
            );
        }

        $percentage = 0;

        if ($stat->getEniTotalMonth() > 0) {
            $percentage = round(
                (
                    $stat->getTotalImpressions()
                    /
                    $stat->getEniTotalMonth()
                ) * 100,
                2
            );
        }

        $stat->setPercentageOfEni(
            $percentage
        );

        $stat->setUpdatedAt(
            new \DateTimeImmutable()
        );

        $em->flush();

        $response = $this->json([
            'message' => 'Location statistic updated',
            'data' => $this->normalizer->normalize(
                $stat,
                null,
                ['groups' => ['location_stat:read']]
                ),
                ]);
                return $this->json($response);
    }
}