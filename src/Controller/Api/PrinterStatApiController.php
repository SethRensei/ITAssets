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

    #[Route('', name: 'api_printer_stat_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $stats = $this->repository->findAll();

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $stats,
                null,
                ['groups' => ['printer_stat:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_printer_stat_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $requestId = Uuid::v4()->toRfc4122();

        $stat = $this->repository->find($id);

        if (!$stat) {
            return $this->json([
                'error' => 'Printer statistic not found',
                'code' => 404,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $response = $this->json([
            'data' => $this->normalizer->normalize(
                $stat,
                null,
                ['groups' => ['printer_stat:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('', name: 'api_printer_stat_create', methods: ['POST'])]
    public function create(
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid JSON payload',
                'code' => 400,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_BAD_REQUEST);
        }

        $printer = $this->printerRepository->find(
            $data['printerId'] ?? 0
        );

        if (!$printer) {
            return $this->json([
                'error' => 'Printer not found',
                'code' => 404,
                'request_id' => $requestId,
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        $stat = new PrinterStat();

        $stat->setPrinter($printer);

        $stat->setYear(
            (int) ($data['year'] ?? date('Y'))
        );

        $stat->setMonth(
            (int) ($data['month'] ?? date('n'))
        );

        $stat->setBwImpressions(
            (int) ($data['bwImpressions'] ?? 0)
        );

        $stat->setColorImpressions(
            (int) ($data['colorImpressions'] ?? 0)
        );

        $stat->setTotalImpressions(
            (int) ($data['totalImpressions'] ?? 0)
        );

        $stat->setSourceType(
            $data['sourceType'] ?? 'MANUAL'
        );

        $stat->setDeptId($printer->getDeptId());
        $stat->setDeptName($printer->getDeptName());
        $stat->setDepCode($printer->getDepCode());
        $stat->setFullname($data['fullname'] ?? null);


        $stat->setCreatedAt(new \DateTimeImmutable());
        $stat->setUpdatedAt(new \DateTimeImmutable());

        $em->persist($stat);
        $em->flush();

        $response = $this->json([
            'message' => 'Printer statistic created',
            'data' => $this->normalizer->normalize(
                $stat,
                null,
                ['groups' => ['printer_stat:read']]
            ),
        ], JsonResponse::HTTP_CREATED);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_printer_stat_update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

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
                $data['printerId']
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
            $stat->setYear((int) $data['year']);
        }

        if (array_key_exists('month', $data)) {
            $stat->setMonth((int) $data['month']);
        }

        if (array_key_exists('bwImpressions', $data)) {
            $stat->setBwImpressions(
                (int) $data['bwImpressions']
            );
        }

        if (array_key_exists('colorImpressions', $data)) {
            $stat->setColorImpressions(
                (int) $data['colorImpressions']
            );
        }

        if (array_key_exists('totalImpressions', $data)) {
            $stat->setTotalImpressions(
                (int) $data['totalImpressions']
            );
        }

        if (array_key_exists('sourceType', $data)) {
            $stat->setSourceType(
                strtoupper($data['sourceType'])
            );
        }
        if (array_key_exists('fullname', $data)) {
            $stat->setFullname($data['fullname']);
        }

        $stat->setUpdatedAt(
            new \DateTimeImmutable()
        );

        $em->flush();

        $response = $this->json([
            'message' => 'Printer statistic updated',
            'data' => $this->normalizer->normalize(
                $stat,
                null,
                ['groups' => ['printer_stat:read']]
            ),
        ]);

        $response->headers->set('x-request-id', $requestId);

        return $response;
    }

    #[Route('/{id}', name: 'api_printer_stat_delete', methods: ['DELETE'])]
    public function delete(
        int $id,
        EntityManagerInterface $em
    ): JsonResponse {
        $requestId = Uuid::v4()->toRfc4122();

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

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json([
                'error' => 'Invalid payload'
            ], 400);
        }

        $rows = $data['rows'] ?? [];

        $created = 0;
        $updated = 0;
        $notFound = [];

        foreach ($rows as $row) {

            $printerName = trim(
                $row['printerName']
                ?? $row['printer']
                ?? ''
            );

            if (!$printerName) {
                continue;
            }

            $printer = $this->printerRepository->findOneBy([
                'name' => $printerName
            ]);

            if (!$printer) {
                $notFound[] = $printerName;
                continue;
            }

            $year = (int) ($row['year'] ?? date('Y'));
            $month = (int) ($row['month'] ?? date('n'));
            $fullname = trim(
                $row['fullname']
                ?? $row['user']
                ?? $row['username']
                ?? ''
            );

            $bw = (int) ($row['bwImpressions'] ?? 0);
            $color = (int) ($row['colorImpressions'] ?? 0);
            $total = (int) ($row['totalImpressions'] ?? ($bw + $color));

            $stat = $this->repository->findOneBy([
                'printer' => $printer,
                'year' => $year,
                'month' => $month,
                'fullname' => $fullname,
            ]);
            
            if (!$stat) {

                $stat = new PrinterStat();

                $stat->setPrinter($printer);

                $stat->setYear($year);

                $stat->setMonth($month);

                $stat->setBwImpressions($bw);

                $stat->setColorImpressions($color);

                $stat->setTotalImpressions($total);



                $stat->setSourceType(
                    $row['sourceType'] ?? 'PAPERCUT'
                );

                $stat->setCreatedAt(
                    new \DateTimeImmutable()
                );
                $stat->setDeptId($printer->getDeptId());

                $stat->setDeptName($printer->getDeptName());

                $stat->setDepCode($printer->getDepCode());

                $stat->setFullname($fullname);

                $stat->setUpdatedAt(
                    new \DateTimeImmutable()
                );

                $em->persist($stat);

                $created++;

            } else {

                $stat->setBwImpressions(
                    ($stat->getBwImpressions() ?? 0) + $bw
                );

                $stat->setColorImpressions(
                    ($stat->getColorImpressions() ?? 0) + $color
                );

                $stat->setTotalImpressions(
                    ($stat->getTotalImpressions() ?? 0) + $total
                );

                $stat->setFullname($fullname);


                $stat->setUpdatedAt(
                    new \DateTimeImmutable()
                );

                $updated++;
            }
        }

        $em->flush();

        return $this->json([
            'success' => true,
            'created' => $created,
            'updated' => $updated,
            'notFoundPrinters' => $notFound,
        ]);
    }
}