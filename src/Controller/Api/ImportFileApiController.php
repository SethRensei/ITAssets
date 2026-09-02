<?php

namespace App\Controller\Api;

use App\Entity\ImportFile;
use App\Repository\ImportFileRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/import-files')]
final class ImportFileApiController extends AbstractController
{
    public function __construct(
        private readonly ImportFileRepository $repository,
        private readonly NormalizerInterface $normalizer
    ) {
    }

    #[Route('', name: 'api_import_file_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $this->repository->findAll(),
                null,
                ['groups' => ['import_file:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_import_file_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $entity = $this->repository->find($id);

        if (!$entity) {
            return $this->json([
                'error' => 'Import file not found',
                'code' => 404,
                'request_id' => $requestId
            ], 404);
        }

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $entity,
                null,
                ['groups' => ['import_file:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('', name: 'api_import_file_create', methods: ['POST'])]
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

        $entity = new ImportFile();

        $entity->setFileName(
            $data['fileName'] ?? ''
        );

        $entity->setFileType(
            strtoupper(
                $data['fileType'] ?? 'PDF'
            )
        );

        $entity->setStatus(
            strtoupper(
                $data['status'] ?? 'PENDING'
            )
        );

        $entity->setYear(
            isset($data['year'])
                ? (int)$data['year']
                : null
        );

        $entity->setMonth(
            isset($data['month'])
                ? (int)$data['month']
                : null
        );

        $entity->setRecordsImported(
            (int)($data['recordsImported'] ?? 0)
        );

        $entity->setErrorMessage(
            $data['errorMessage'] ?? null
        );

        $entity->setUploadedAt(
            new \DateTimeImmutable()
        );

        $em->persist($entity);
        $em->flush();

        $response = $this->json([
            'message' => 'Import registered successfully',
            'data' => $this->normalizer->normalize(
                $entity,
                null,
                ['groups' => ['import_file:read']]
            ),
        ], 201);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_import_file_delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $entity = $this->repository->find($id);

        if (!$entity) {
            return $this->json([
                'error' => 'Import file not found',
                'code' => 404,
                'request_id' => $requestId
            ], 404);
        }

        $em->remove($entity);
        $em->flush();

        $response = $this->json([
            'message' => 'Import deleted successfully'
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }
}