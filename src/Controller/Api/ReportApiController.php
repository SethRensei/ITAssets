<?php

namespace App\Controller;

use App\Entity\Report;
use App\Repository\ReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/reports/monthly')]
final class MonthlyReportApiController extends AbstractController
{
    public function __construct(
        private readonly ReportRepository $reportRepository,
        private readonly EntityManagerInterface $em,
    ) {
    }

    /* ============================================================
       GET MONTHLY REPORT
       GET /api/reports/monthly/{year}
    ============================================================ */

    #[Route('/{year}', methods: ['GET'])]
    public function getMonthlyReport(int $year): JsonResponse
    {
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        if (!$report) {
            return $this->json([
                'error' => 'Monthly report not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'data' => $this->serializeReport($report),
        ]);
    }

    /* ============================================================
       SAVE MONTHLY REPORT
       POST /api/reports/monthly
    ============================================================ */

    #[Route('', methods: ['POST'])]
    public function save(Request $request): JsonResponse
    {
        $payload = json_decode(
            $request->getContent(),
            true
        );

        if (!is_array($payload)) {
            return $this->json([
                'error' => 'Invalid JSON payload.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $year = (int) ($payload['year'] ?? 0);

        if ($year <= 0) {
            return $this->json([
                'error' => 'Year is required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        if (!$report) {
            $report = new Report();

            $report->setName("ENI Monthly Report $year");
            $report->setType('MONTHLY');
            $report->setYear($year);
        }

        $status = $payload['status'] ?? 'DRAFT';

        $report->setStatus($status);

        /*
         * Pour l'instant les lignes sont stockées dans le JSON
         * du rapport uniquement si ton entity Report possède
         * un champ rows.
         *
         * Si Report ne possède pas encore rows, il faudra utiliser
         * LocationStat pour sauvegarder les lignes.
         */

        $this->em->persist($report);
        $this->em->flush();

        return $this->json([
            'data' => $this->serializeReport(
                $report,
                $payload['rows'] ?? []
            ),
        ]);
    }

    /* ============================================================
       IMPORT EXCEL
       POST /api/reports/monthly/import
    ============================================================ */

    #[Route('/import', methods: ['POST'])]
    public function import(Request $request): JsonResponse
    {
        /** @var UploadedFile|null $file */
        $file = $request->files->get('file');

        if (!$file) {
            return $this->json([
                'error' => 'File is required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        if ($extension !== 'xlsx') {
            return $this->json([
                'error' => 'Only .xlsx Excel files are accepted.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            $spreadsheet = IOFactory::load(
                $file->getPathname()
            );

            $sheet = $spreadsheet->getActiveSheet();

            $rows = $sheet->toArray(
                null,
                true,
                true,
                false
            );

            if (count($rows) < 2) {
                return $this->json([
                    'error' => 'Excel file is empty.',
                ], Response::HTTP_BAD_REQUEST);
            }

            /*
             * Première ligne = header
             */
            array_shift($rows);

            $result = [];

            foreach ($rows as $row) {
                $month = trim(
                    (string) ($row[0] ?? '')
                );

                if (
                    $month === '' ||
                    strtoupper($month) === 'TOTAL'
                ) {
                    continue;
                }

                $result[] = [
                    'month' => $month,

                    'totalEni' => (int) (
                        $row[1] ?? 0
                    ),

                    'nene' => (int) (
                        $row[2] ?? 0
                    ),

                    'nenePercentage' => (float) (
                        $row[3] ?? 0
                    ),

                    'litchindjili' => (int) (
                        $row[4] ?? 0
                    ),

                    'litchindjiliPercentage' => (float) (
                        $row[5] ?? 0
                    ),

                    'ecole' => (int) (
                        $row[6] ?? 0
                    ),

                    'ecolePercentage' => (float) (
                        $row[7] ?? 0
                    ),

                    'gnl' => (int) (
                        $row[8] ?? 0
                    ),

                    'gnlPercentage' => (float) (
                        $row[9] ?? 0
                    ),

                    'kitina' => (int) (
                        $row[10] ?? 0
                    ),

                    'kitinaPercentage' => (float) (
                        $row[11] ?? 0
                    ),
                ];
            }

            return $this->json([
                'success' => true,
                'rows' => $result,
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => 'Unable to read Excel file.',
                'message' => $e->getMessage(),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    /* ============================================================
       GENERATE
       POST /api/reports/monthly/{year}/generate
    ============================================================ */

    #[Route('/{year}/generate', methods: ['POST'])]
    public function generate(int $year): JsonResponse
    {
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        if (!$report) {
            return $this->json([
                'error' => 'Monthly report not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $report->setStatus('GENERATED');

        $this->em->flush();

        return $this->json([
            'data' => $this->serializeReport($report),
        ]);
    }

    /* ============================================================
       VALIDATE
       POST /api/reports/monthly/{year}/validate
    ============================================================ */

    #[Route('/{year}/validate', methods: ['POST'])]
    public function validateReport(int $year): JsonResponse
    {
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        if (!$report) {
            return $this->json([
                'error' => 'Monthly report not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $report->setStatus('VALIDATED');

        $this->em->flush();

        return $this->json([
            'data' => $this->serializeReport($report),
        ]);
    }

    /* ============================================================
       EXPORT EXCEL
       GET /api/reports/monthly/export/{year}
    ============================================================ */

    #[Route('/export/{year}', methods: ['GET'])]
    public function export(int $year): Response
    {
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        if (!$report) {
            return $this->json([
                'error' => 'Monthly report not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        $spreadsheet = new Spreadsheet();

        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray([
            [
                'Month',
                'Total ENI',
                'Nene',
                'Nene %',
                'Litchindjili',
                'Litchindjili %',
                'Ecole',
                'Ecole %',
                'GNL',
                'GNL %',
                'Kitina',
                'Kitina %',
            ],
        ]);

        /*
         * Pour le moment, on ajoute les lignes si elles sont
         * disponibles dans le rapport.
         *
         * Si les lignes sont dans LocationStat, cette partie
         * devra récupérer les LocationStat de l'année.
         */

        $tempFile = tempnam(
            sys_get_temp_dir(),
            'eni_report_'
        );

        $writer = new Xlsx($spreadsheet);

        $writer->save($tempFile);

        return $this->file(
            $tempFile,
            "ENI-Report-$year.xlsx",
            ResponseHeaderBag::DISPOSITION_ATTACHMENT
        );
    }

    /* ============================================================
       SERIALIZER
    ============================================================ */

    private function serializeReport(
        Report $report,
        array $rows = []
    ): array {
        return [
            'id' => $report->getId(),
            'name' => $report->getName(),
            'type' => $report->getType(),
            'year' => $report->getYear(),
            'month' => $report->getMonth(),
            'status' => $report->getStatus(),
            'filePath' => $report->getFilePath(),
            'generatedAt' => $report->getGeneratedAt()?->format(
                'Y-m-d H:i:s'
            ),
            'rows' => $rows,
        ];
    }
}