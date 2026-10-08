<?php

namespace App\Controller\Api;

use App\Entity\Printer;
use App\Repository\PrinterRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route('/api/printers')]
final class PrinterApiController extends AbstractController
{
    public function __construct(
        private readonly PrinterRepository $repository,
        private readonly NormalizerInterface $normalizer
    ) {
    }

    #[Route('', name: 'api_printer_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $printers = $this->repository->findAll();

        return $this->json([
            'data' => $this->normalizer->normalize(
                $printers,
                null,
                ['groups' => ['printer:read']]
            ),
        ]);
    }

    #[Route('/{id}', name: 'api_printer_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $printer = $this->repository->find($id);

        if (!$printer) {
            return $this->json([
                'error' => 'Printer not found',
                'code' => 404,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        return $this->json([
            'data' => $this->normalizer->normalize(
                $printer,
                null,
                ['groups' => ['printer:read']]
            ),
        ]);
    }

    #[Route('', name: 'api_printer_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $printer = new Printer();

        $printer->setName(
            isset($data['name'])
            ? (string) $data['name']
            : null
        );

        $printer->setIpAddress(
            isset($data['ipAddress'])
            ? (string) $data['ipAddress']
            : null
        );

        $printer->setModel(
            isset($data['model'])
            ? (string) $data['model']
            : null
        );

        $printer->setLocationId(
            isset($data['locationId'])
            ? (int) $data['locationId']
            : null
        );

        $printer->setLocationName(
            isset($data['locationName'])
            ? (string) $data['locationName']
            : null
        );
        $printer->setDeptId(
            isset($data['deptId'])
            ? (int) $data['deptId']
            : null
        );
        $printer->setDeptName(
            isset($data['deptName'])
            ? (string) $data['deptName']
            : null
        );

        $printer->setSerialNumber(
            isset($data['Serial_Number'])
            ? (string) $data['Serial_Number']
            : (
                isset($data['Serial_Number'])
                ? (string) $data['Serial_Number']
                : null
            )
        );

        $printer->setStatus(
            isset($data['status'])
            ? (bool) $data['status']
            : true
        );

        $printer->setCounterTotal(
            isset($data['counterTotal'])
            ? (int) $data['counterTotal']
            : 0
        );

        $printer->setCreatedAt(new \DateTimeImmutable());
        $printer->setUpdatedAt(new \DateTimeImmutable());

        $em->persist($printer);
        $em->flush();

        return $this->json([
            'message' => 'Printer created successfully',
            'data' => $this->normalizer->normalize(
                $printer,
                null,
                ['groups' => ['printer:read']]
            ),
        ], JsonResponse::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_printer_update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $printer = $this->repository->find($id);

        if (!$printer) {
            return $this->json([
                'error' => 'Printer not found',
                'code' => 404,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        if (array_key_exists('name', $data)) {
            $printer->setName(
                $data['name'] !== null
                ? (string) $data['name']
                : null
            );
        }

        if (array_key_exists('ipAddress', $data)) {
            $printer->setIpAddress(
                $data['ipAddress'] !== null
                ? (string) $data['ipAddress']
                : null
            );
        }

        if (array_key_exists('model', $data)) {
            $printer->setModel(
                $data['model'] !== null
                ? (string) $data['model']
                : null
            );
        }

        if (array_key_exists('locationId', $data)) {
            $printer->setLocationId(
                $data['locationId'] !== null
                ? (int) $data['locationId']
                : null
            );
        }
        if (array_key_exists('deptId', $data)) {
            $printer->setDeptId(
             $data['deptId'] !== null
            ? (int) $data['deptId']
            : null
        );
        }

        if (array_key_exists('deptName', $data)) {
            $printer->setDeptName(
                $data['deptName'] !== null
                ? (string) $data['deptName']
                : null
            );
        }

        if (array_key_exists('locationName', $data)) {
            $printer->setLocationName(
                $data['locationName'] !== null
                ? (string) $data['locationName']
                : null
            );
        }

        if (array_key_exists('status', $data)) {
            $printer->setStatus(
                (bool) $data['status']
            );
        }

        if (array_key_exists('counterTotal', $data)) {
            $printer->setCounterTotal(
                (int) $data['counterTotal']
            );
        }

        if (array_key_exists('Serial_Number', $data)) {
            $printer->setSerialNumber(
                $data['Serial_Number'] !== null
                ? (string) $data['Serial_Number']
                : null
            );
        }

        $printer->setUpdatedAt(
            new \DateTimeImmutable()
        );

        $em->flush();

        return $this->json([
            'message' => 'Printer updated successfully',
            'data' => $this->normalizer->normalize(
                $printer,
                null,
                ['groups' => ['printer:read']]
            ),
        ]);
    }

    #[Route('/{id}', name: 'api_printer_delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $printer = $this->repository->find($id);

        if (!$printer) {
            return $this->json([
                'error' => 'Printer not found',
                'code' => 404,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $em->remove($printer);
        $em->flush();

        return $this->json([
            'message' => 'Printer deleted successfully',
        ]);
    }
}