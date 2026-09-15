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

#[Route('/api/import-files')]
final class ImportFileApiController extends AbstractController
{
    public function __construct(
        private readonly ImportFileRepository $repository,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /* ============================================================
       LIST
    ============================================================ */

    #[Route('', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $files = $this->repository->findBy(
            [],
            ['createdAt' => 'DESC']
        );

        return $this->json([
            'data' => array_map(
                fn (ImportFile $file) => $this->serializeImportFile($file),
                $files
            ),
        ]);
    }

    /* ============================================================
       SHOW
    ============================================================ */

    #[Route('/{id}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $file = $this->repository->find($id);

        if (!$file) {
            return $this->json([
                'error' => 'Import file not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'data' => $this->serializeImportFile($file),
        ]);
    }

    /* ============================================================
       DELETE
    ============================================================ */

    #[Route('/{id}', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $file = $this->repository->find($id);

        if (!$file) {
            return $this->json([
                'error' => 'Import file not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($file);
        $this->em->flush();

        return $this->json([
            'success' => true,
        ]);
    }

    /* ============================================================
       SERIALIZER
    ============================================================ */

    private function serializeImportFile(ImportFile $file): array
    {
        return [
            'id' => $file->getId(),
            'fileName' => $file->getFileName(),
            'mimeType' => $file->getMimeType(),
            'status' => $file->getStatus(),
            'year' => $file->getYear(),
            'month' => $file->getMonth(),
            'rawText' => $file->getRawText(),
            'rows' => $file->getRows(),
            'errorMessage' => $file->getErrorMessage(),
            'createdAt' => $file->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $file->getUpdatedAt()?->format('Y-m-d H:i:s'),
        ];
    }
}