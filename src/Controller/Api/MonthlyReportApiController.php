<?php

namespace App\Controller\Api;

use App\Entity\LocationStat;
use App\Entity\Report;
use App\Repository\LocationStatRepository;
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
    /*
     * ============================================================
     * LOCATION IDS
     * ============================================================
     *
     * Ces IDs correspondent aux locations présentes dans ta base.
     *
     * IMPORTANT :
     * On sauvegarde location_id et PAS location_name.
     */
    private const LOCATIONS = [
        18 => 'NENE',
        15 => 'LITCHINDJILI',
        11 => 'ECOLE',
        8  => 'GNL',
        17 => 'KITINA',
    ];

    /*
     * Pour faciliter la recherche par nom.
     */
    private const LOCATION_IDS = [
        'NENE' => 18,
        'NENE-MARINE' => 18,

        'LITCHINDJILI' => 15,

        'ECOLE' => 11,

        'GNL' => 8,

        'KITINA' => 17,
    ];

    public function __construct(
        private readonly ReportRepository $reportRepository,
        private readonly LocationStatRepository $locationStatRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    // ============================================================
    // GET MONTHLY REPORT
    //
    // GET /api/reports/monthly/{year}
    //
    // Ce endpoint lit les LocationStat.
    // Il ne dépend pas obligatoirement de Report.
    // ============================================================

    #[Route(
        '/{year}',
        name: 'app_api_monthly_report_get',
        methods: ['GET'],
        requirements: [
            'year' => '\d{4}',
        ]
    )]
    public function getMonthlyReport(int $year): JsonResponse
    {
        /*
         * Recherche du Report.
         *
         * Il peut ne pas encore exister.
         */
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        /*
         * Les vraies données du tableau viennent de LocationStat.
         */
        $locationStats = $this->locationStatRepository->findBy(
            [
                'year' => $year,
            ],
            [
                'month' => 'ASC',
            ]
        );

        /*
         * S'il n'y a ni report ni statistiques,
         * alors il n'y a rien à afficher.
         */
        if (
            $report === null
            && count($locationStats) === 0
        ) {
            return $this->json([
                'error' => 'Monthly report not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'data' => [
                'id' => $report?->getId(),

                'name' => $report?->getName(),

                'type' => $report?->getType() ?? 'MONTHLY',

                'year' => $year,

                'month' => $report?->getMonth(),

                'status' => $report?->getStatus() ?? 'DRAFT',

                'filePath' => $report?->getFilePath(),

                'generatedAt' =>
                    $report?->getGeneratedAt()?->format(
                        'Y-m-d H:i:s'
                    ),

                'rows' => $this->buildRows(
                    $locationStats
                ),
            ],
        ]);
    }

    // ============================================================
    // IMPORT EXCEL
    //
    // POST /api/reports/monthly/import
    //
    // IMPORTANT :
    // Cet endpoint NE SAUVEGARDE RIEN dans la base.
    //
    // Il lit simplement le fichier Excel et renvoie les lignes
    // au frontend.
    // ============================================================

    #[Route(
        '/import',
        name: 'app_api_monthly_report_import',
        methods: ['POST']
    )]
    public function import(
        Request $request
    ): JsonResponse {
        /** @var UploadedFile|null $file */
        $file = $request->files->get('file');

        /*
         * Vérification du fichier.
         */
        if ($file === null) {
            return $this->json([
                'success' => false,
                'error' => 'File is required.',
            ], Response::HTTP_BAD_REQUEST);
        }

        /*
         * Excel XLSX uniquement.
         */
        $extension = strtolower(
            $file->getClientOriginalExtension()
        );

        if ($extension !== 'xlsx') {
            return $this->json([
                'success' => false,
                'error' => 'Only .xlsx Excel files are accepted.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        try {
            /*
             * Charge le fichier Excel.
             */
            $spreadsheet = IOFactory::load(
                $file->getPathname()
            );

            /*
             * Feuille active.
             */
            $sheet = $spreadsheet->getActiveSheet();

            /*
             * Transforme Excel en tableau PHP.
             */
            $excelRows = $sheet->toArray(
                null,
                true,
                true,
                false
            );

            /*
             * Il faut au minimum une ligne d'en-tête
             * et une ligne de données.
             */
            if (count($excelRows) < 2) {
                return $this->json([
                    'success' => false,
                    'error' => 'Excel file is empty.',
                ], Response::HTTP_BAD_REQUEST);
            }

            /*
             * Première ligne = headers.
             */
            array_shift($excelRows);

            $rows = [];

            foreach ($excelRows as $row) {
                /*
                 * Colonne A = mois.
                 */
                $month = trim(
                    (string) ($row[0] ?? '')
                );

                /*
                 * Ignore lignes vides.
                 */
                if ($month === '') {
                    continue;
                }

                /*
                 * Ignore TOTAL.
                 */
                if (
                    strtoupper($month) === 'TOTAL'
                ) {
                    continue;
                }

                /*
                 * Construction de la ligne frontend.
                 */
                $rows[] = [
                    'month' => $month,

                    'totalEni' => $this->toInt(
                        $row[1] ?? 0
                    ),

                    'nene' => $this->toInt(
                        $row[2] ?? 0
                    ),

                    'nenePercentage' => $this->toFloat(
                        $row[3] ?? 0
                    ),

                    'litchindjili' => $this->toInt(
                        $row[4] ?? 0
                    ),

                    'litchindjiliPercentage' => $this->toFloat(
                        $row[5] ?? 0
                    ),

                    'ecole' => $this->toInt(
                        $row[6] ?? 0
                    ),

                    'ecolePercentage' => $this->toFloat(
                        $row[7] ?? 0
                    ),

                    'gnl' => $this->toInt(
                        $row[8] ?? 0
                    ),

                    'gnlPercentage' => $this->toFloat(
                        $row[9] ?? 0
                    ),

                    'kitina' => $this->toInt(
                        $row[10] ?? 0
                    ),

                    'kitinaPercentage' => $this->toFloat(
                        $row[11] ?? 0
                    ),
                ];
            }

            return $this->json([
                'success' => true,
                'rows' => $rows,
            ]);

        } catch (\Throwable $e) {
            /*
             * Ne pas exposer les détails techniques en production.
             */
            return $this->json([
                'success' => false,
                'error' => 'Unable to read Excel file.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
    }

    // ============================================================
    // GENERATE REPORT
    //
    // POST /api/reports/monthly/{year}/generate
    //
    // C'est ICI que Report est créé.
    //
    // Le Report est généré à partir des LocationStat déjà
    // sauvegardées.
    // ============================================================

    #[Route(
        '/{year}/generate',
        name: 'app_api_monthly_report_generate',
        methods: ['POST'],
        requirements: [
            'year' => '\d{4}',
        ]
    )]
    public function generate(
        int $year
    ): JsonResponse {
        /*
         * Vérification de l'année.
         */
        if (
            $year < 2000
            || $year > 2100
        ) {
            return $this->json([
                'error' => 'Invalid year.',
            ], Response::HTTP_BAD_REQUEST);
        }

        /*
         * Cherche le report existant.
         */
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        /*
         * IMPORTANT :
         * Contrairement à ton ancien code,
         * si le Report n'existe pas, on le crée.
         *
         * Pourquoi ?
         *
         * Parce que le frontend sauvegarde maintenant
         * les LocationStat AVANT de générer le Report.
         */
        if ($report === null) {
            $report = new Report();

            $report->setName(
                sprintf(
                    'ENI Monthly Report %d',
                    $year
                )
            );

            $report->setType('MONTHLY');

            $report->setYear($year);

            /*
             * ATTENTION :
             * Ton Entity Report possède actuellement un month
             * nullable ou doit être rendu nullable.
             *
             * Si month n'est PAS nullable dans ton Entity,
             * utilise 1 temporairement ou rends la colonne nullable.
             */
            $report->setMonth(null);

            /*
             * Le report vient d'être créé.
             */
            $report->setStatus('GENERATED');

            $report->setGeneratedAt(
                new \DateTimeImmutable()
            );

            $this->entityManager->persist(
                $report
            );
        } else {
            /*
             * Un report VALIDATED ne peut plus être régénéré.
             */
            if (
                $report->getStatus() === 'VALIDATED'
            ) {
                return $this->json([
                    'error' =>
                        'Report is already validated.',
                ], Response::HTTP_CONFLICT);
            }

            /*
             * Passage en GENERATED.
             */
            $report->setStatus(
                'GENERATED'
            );

            $report->setGeneratedAt(
                new \DateTimeImmutable()
            );
        }

        /*
         * Récupère les données sauvegardées.
         */
        $locationStats =
            $this->locationStatRepository->findBy(
                [
                    'year' => $year,
                ],
                [
                    'month' => 'ASC',
                ]
            );

        /*
         * Il faut avoir au moins une statistique.
         */
        if (count($locationStats) === 0) {
            return $this->json([
                'error' =>
                    'No location statistics found for this year. Save the locations first.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        /*
         * Sauvegarde du Report.
         */
        $this->entityManager->flush();

        /*
         * Retourne le Report généré avec les lignes.
         */
        return $this->json([
            'data' => [
                'id' => $report->getId(),

                'name' => $report->getName(),

                'type' => $report->getType(),

                'year' => $report->getYear(),

                'month' => $report->getMonth(),

                'status' => $report->getStatus(),

                'filePath' => $report->getFilePath(),

                'generatedAt' =>
                    $report->getGeneratedAt()?->format(
                        'Y-m-d H:i:s'
                    ),

                'rows' =>
                    $this->buildRows(
                        $locationStats
                    ),
            ],
        ]);
    }

    // ============================================================
    // VALIDATE REPORT
    //
    // POST /api/reports/monthly/{year}/validate
    //
    // Ici on modifie uniquement le Report.
    // ============================================================

    #[Route(
        '/{year}/validate',
        name: 'app_api_monthly_report_validate',
        methods: ['POST'],
        requirements: [
            'year' => '\d{4}',
        ]
    )]
    public function validateReport(
        int $year
    ): JsonResponse {
        /*
         * Recherche du Report.
         */
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        if ($report === null) {
            return $this->json([
                'error' =>
                    'Monthly report not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        /*
         * Si déjà validé.
         */
        if (
            $report->getStatus() === 'VALIDATED'
        ) {
            return $this->json([
                'data' => [
                    'id' =>
                        $report->getId(),

                    'year' =>
                        $report->getYear(),

                    'status' =>
                        'VALIDATED',
                ],
            ]);
        }

        /*
         * On peut valider seulement un report généré.
         */
        if (
            $report->getStatus() !== 'GENERATED'
        ) {
            return $this->json([
                'error' =>
                    'The report must be generated before validation.',
            ], Response::HTTP_CONFLICT);
        }

        /*
         * Validation.
         */
        $report->setStatus(
            'VALIDATED'
        );

        /*
         * Sauvegarde.
         */
        $this->entityManager->flush();

        return $this->json([
            'data' => [
                'id' =>
                    $report->getId(),

                'name' =>
                    $report->getName(),

                'type' =>
                    $report->getType(),

                'year' =>
                    $report->getYear(),

                'month' =>
                    $report->getMonth(),

                'status' =>
                    $report->getStatus(),

                'filePath' =>
                    $report->getFilePath(),

                'generatedAt' =>
                    $report
                        ->getGeneratedAt()
                        ?->format(
                            'Y-m-d H:i:s'
                        ),
            ],
        ]);
    }

    // ============================================================
    // EXPORT EXCEL
    //
    // GET /api/reports/monthly/{year}/export
    //
    // L'export lit LocationStat et construit le XLSX.
    // ============================================================

    #[Route(
        '/{year}/export',
        name: 'app_api_monthly_report_export',
        methods: ['GET'],
        requirements: [
            'year' => '\d{4}',
        ]
    )]
    public function export(
        int $year
    ): Response {
        /*
         * Le Report doit exister avant export.
         */
        $report = $this->reportRepository->findOneBy([
            'year' => $year,
            'type' => 'MONTHLY',
        ]);

        if ($report === null) {
            return $this->json([
                'error' =>
                    'Monthly report not found.',
            ], Response::HTTP_NOT_FOUND);
        }

        /*
         * On récupère les statistiques.
         */
        $locationStats =
            $this->locationStatRepository->findBy(
                [
                    'year' => $year,
                ],
                [
                    'month' => 'ASC',
                ]
            );

        if (count($locationStats) === 0) {
            return $this->json([
                'error' =>
                    'No location statistics found.',
            ], Response::HTTP_NOT_FOUND);
        }

        /*
         * Transformation vers les lignes du rapport.
         */
        $rows = $this->buildRows(
            $locationStats
        );

        /*
         * Création du fichier Excel.
         */
        $spreadsheet =
            new Spreadsheet();

        $sheet =
            $spreadsheet->getActiveSheet();

        $sheet->setTitle(
            'ENI Report'
        );

        // ========================================================
        // HEADER
        // ========================================================

        $sheet->fromArray(
            [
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
            ],
            null,
            'A1'
        );

        // ========================================================
        // DATA
        // ========================================================

        $excelRow = 2;

        foreach ($rows as $row) {
            $sheet->fromArray(
                [
                    [
                        $row['month'],

                        $row['totalEni'],

                        $row['nene'],
                        $row['nenePercentage'],

                        $row['litchindjili'],
                        $row['litchindjiliPercentage'],

                        $row['ecole'],
                        $row['ecolePercentage'],

                        $row['gnl'],
                        $row['gnlPercentage'],

                        $row['kitina'],
                        $row['kitinaPercentage'],
                    ],
                ],
                null,
                "A{$excelRow}"
            );

            $excelRow++;
        }

        // ========================================================
        // TOTAL
        // ========================================================

        $totalEni = 0;
        $totalNene = 0;
        $totalLitchindjili = 0;
        $totalEcole = 0;
        $totalGnl = 0;
        $totalKitina = 0;

        foreach ($rows as $row) {
            $totalEni +=
                $this->toInt(
                    $row['totalEni'] ?? 0
                );

            $totalNene +=
                $this->toInt(
                    $row['nene'] ?? 0
                );

            $totalLitchindjili +=
                $this->toInt(
                    $row['litchindjili'] ?? 0
                );

            $totalEcole +=
                $this->toInt(
                    $row['ecole'] ?? 0
                );

            $totalGnl +=
                $this->toInt(
                    $row['gnl'] ?? 0
                );

            $totalKitina +=
                $this->toInt(
                    $row['kitina'] ?? 0
                );
        }

        $sheet->fromArray(
            [
                [
                    'TOTAL',

                    $totalEni,

                    $totalNene,
                    $this->calculatePercentage(
                        $totalNene,
                        $totalEni
                    ),

                    $totalLitchindjili,
                    $this->calculatePercentage(
                        $totalLitchindjili,
                        $totalEni
                    ),

                    $totalEcole,
                    $this->calculatePercentage(
                        $totalEcole,
                        $totalEni
                    ),

                    $totalGnl,
                    $this->calculatePercentage(
                        $totalGnl,
                        $totalEni
                    ),

                    $totalKitina,
                    $this->calculatePercentage(
                        $totalKitina,
                        $totalEni
                    ),
                ],
            ],
            null,
            "A{$excelRow}"
        );

        // ========================================================
        // FORMAT
        // ========================================================

        foreach (
            range('A', 'L')
            as $column
        ) {
            $sheet
                ->getColumnDimension(
                    $column
                )
                ->setAutoSize(true);
        }

        /*
         * Format pourcentages.
         */
        foreach (
            ['D', 'F', 'H', 'J', 'L']
            as $column
        ) {
            $sheet
                ->getStyle(
                    "{$column}2:{$column}{$excelRow}"
                )
                ->getNumberFormat()
                ->setFormatCode(
                    '0.00'
                );
        }

        /*
         * Création du fichier temporaire.
         */
        $tempFile = tempnam(
            sys_get_temp_dir(),
            'eni_report_'
        );

        if ($tempFile === false) {
            return $this->json([
                'error' =>
                    'Unable to create temporary file.',
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        /*
         * Génération XLSX.
         */
        $writer =
            new Xlsx(
                $spreadsheet
            );

        $writer->save(
            $tempFile
        );

        /*
         * Retourne le fichier.
         */
        return $this->file(
            $tempFile,
            "ENI-Report-{$year}.xlsx"
        );
    }

    // ============================================================
    // BUILD ROWS
    //
    // LocationStat -> MonthlyReportRow
    //
    // IMPORTANT :
    // On utilise locationId.
    // ============================================================

    private function buildRows(
        array $locationStats
    ): array {
        $months = [];

        foreach (
            $locationStats
            as $stat
        ) {
            if (
                !$stat instanceof LocationStat
            ) {
                continue;
            }

            /*
             * Mois.
             */
            $monthNumber =
                $stat->getMonth();

            if (
                $monthNumber === null
                || $monthNumber < 1
                || $monthNumber > 12
            ) {
                continue;
            }

            /*
             * Crée la ligne du mois
             * si elle n'existe pas.
             */
            if (
                !isset(
                    $months[$monthNumber]
                )
            ) {
                $months[$monthNumber] = [
                    'month' =>
                        $this->monthName(
                            $monthNumber
                        ),

                    'totalEni' => 0,

                    'nene' => 0,
                    'nenePercentage' => 0,

                    'litchindjili' => 0,
                    'litchindjiliPercentage' => 0,

                    'ecole' => 0,
                    'ecolePercentage' => 0,

                    'gnl' => 0,
                    'gnlPercentage' => 0,

                    'kitina' => 0,
                    'kitinaPercentage' => 0,
                ];
            }

            /*
             * location_id.
             */
            $locationId =
                $stat->getLocationId();

            /*
             * Total ENI.
             *
             * Toutes les locations du même mois
             * doivent avoir le même eniTotalMonth.
             */
            if (
                $stat->getEniTotalMonth() !== null
            ) {
                $months[$monthNumber]['totalEni'] =
                    $stat->getEniTotalMonth();
            }

            /*
             * Si locationId n'existe pas dans le mapping,
             * on ignore la ligne.
             */
            if (
                !isset(
                    self::LOCATIONS[$locationId]
                )
            ) {
                continue;
            }

            /*
             * Nom logique de la location.
             */
            $locationName =
                self::LOCATIONS[$locationId];

            /*
             * Total impressions.
             */
            $totalImpressions =
                $stat->getTotalImpressions() ?? 0;

            /*
             * Pourcentage recalculé.
             *
             * On ne dépend pas obligatoirement de la valeur
             * stockée dans percentage.
             */
            $eniTotal =
                $stat->getEniTotalMonth() ?? 0;

            $percentage =
                $this->calculatePercentage(
                    $totalImpressions,
                    $eniTotal
                );

            /*
             * NENE
             */
            if (
                $locationName === 'NENE'
            ) {
                $months[$monthNumber]['nene'] =
                    $totalImpressions;

                $months[$monthNumber]['nenePercentage'] =
                    $percentage;
            }

            /*
             * LITCHINDJILI
             */
            elseif (
                $locationName === 'LITCHINDJILI'
            ) {
                $months[$monthNumber]['litchindjili'] =
                    $totalImpressions;

                $months[$monthNumber]['litchindjiliPercentage'] =
                    $percentage;
            }

            /*
             * ECOLE
             */
            elseif (
                $locationName === 'ECOLE'
            ) {
                $months[$monthNumber]['ecole'] =
                    $totalImpressions;

                $months[$monthNumber]['ecolePercentage'] =
                    $percentage;
            }

            /*
             * GNL
             */
            elseif (
                $locationName === 'GNL'
            ) {
                $months[$monthNumber]['gnl'] =
                    $totalImpressions;

                $months[$monthNumber]['gnlPercentage'] =
                    $percentage;
            }

            /*
             * KITINA
             */
            elseif (
                $locationName === 'KITINA'
            ) {
                $months[$monthNumber]['kitina'] =
                    $totalImpressions;

                $months[$monthNumber]['kitinaPercentage'] =
                    $percentage;
            }
        }

        /*
         * Trie les mois.
         */
        ksort($months);

        /*
         * Retourne uniquement les lignes.
         */
        return array_values(
            $months
        );
    }

    // ============================================================
    // SAVE LOCATION STAT
    //
    // Cette méthode n'utilise PLUS locationName pour rechercher
    // la ligne en base.
    //
    // Elle utilise :
    //
    // locationId + year + month
    //
    // ============================================================

    private function saveLocationStat(
        int $locationId,
        int $year,
        int $month,
        int $totalImpressions,
        int $eniTotalMonth
    ): LocationStat {
        /*
         * Recherche par :
         *
         * locationId
         * year
         * month
         */
        $locationStat =
            $this->locationStatRepository->findOneBy([
                'locationId' => $locationId,
                'year' => $year,
                'month' => $month,
            ]);

        /*
         * Création si nécessaire.
         */
        if (
            $locationStat === null
        ) {
            $locationStat =
                new LocationStat();

            /*
             * ID de la location.
             */
            $locationStat->setLocationId(
                $locationId
            );

            /*
             * Année.
             */
            $locationStat->setYear(
                $year
            );

            /*
             * Mois.
             */
            $locationStat->setMonth(
                $month
            );

            /*
             * Nom logique si ton Entity possède encore
             * ce champ.
             *
             * IMPORTANT :
             * Si ton Entity LocationStat N'A PAS
             * setLocationName(), supprime simplement
             * ce bloc.
             */
            if (
                method_exists(
                    $locationStat,
                    'setLocationName'
                )
            ) {
                $locationStat->setLocationName(
                    self::LOCATIONS[$locationId]
                );
            }

            /*
             * Nombre d'imprimantes par défaut.
             */
            if (
                method_exists(
                    $locationStat,
                    'setPrinterCount'
                )
            ) {
                $locationStat->setPrinterCount(
                    0
                );
            }

            $this->entityManager->persist(
                $locationStat
            );
        }

        /*
         * Total impressions du site.
         */
        $locationStat->setTotalImpressions(
            $totalImpressions
        );

        /*
         * Total ENI du mois.
         */
        $locationStat->setEniTotalMonth(
            $eniTotalMonth
        );

        /*
         * Calcul du pourcentage.
         */
        $percentage =
            $this->calculatePercentage(
                $totalImpressions,
                $eniTotalMonth
            );

        $locationStat->setPercentage(
            $percentage
        );

        return $locationStat;
    }

    // ============================================================
    // MONTH NAME -> NUMBER
    // ============================================================

    private function monthToNumber(
        mixed $month
    ): ?int {
        if (
            $month === null
        ) {
            return null;
        }

        /*
         * Excel peut éventuellement retourner
         * directement 1, 2, 3...
         */
        if (
            is_numeric($month)
        ) {
            $number =
                (int) $month;

            return (
                $number >= 1
                && $number <= 12
            )
                ? $number
                : null;
        }

        /*
         * Nettoyage.
         */
        $month =
            strtolower(
                trim(
                    (string) $month
                )
            );

        $months = [
            'january' => 1,
            'jan' => 1,
            'janvier' => 1,

            'february' => 2,
            'feb' => 2,
            'february' => 2,
            'fevrier' => 2,
            'février' => 2,

            'march' => 3,
            'mar' => 3,
            'mars' => 3,

            'april' => 4,
            'apr' => 4,
            'avril' => 4,

            'may' => 5,
            'mai' => 5,

            'june' => 6,
            'jun' => 6,
            'juin' => 6,

            'july' => 7,
            'jul' => 7,
            'juillet' => 7,

            'august' => 8,
            'aug' => 8,
            'aout' => 8,
            'août' => 8,

            'september' => 9,
            'sep' => 9,
            'septembre' => 9,

            'october' => 10,
            'oct' => 10,
            'octobre' => 10,

            'november' => 11,
            'nov' => 11,
            'novembre' => 11,

            'december' => 12,
            'dec' => 12,
            'decembre' => 12,
            'décembre' => 12,
        ];

        return $months[$month] ?? null;
    }

    // ============================================================
    // MONTH NUMBER -> NAME
    // ============================================================

    private function monthName(
        int $month
    ): string {
        $months = [
            1 => 'January',
            2 => 'February',
            3 => 'March',
            4 => 'April',
            5 => 'May',
            6 => 'June',
            7 => 'July',
            8 => 'August',
            9 => 'September',
            10 => 'October',
            11 => 'November',
            12 => 'December',
        ];

        return $months[$month] ?? '';
    }

    // ============================================================
    // PERCENTAGE
    // ============================================================

    private function calculatePercentage(
        int|float $value,
        int|float $total
    ): float {
        if (
            $total <= 0
        ) {
            return 0.0;
        }

        return round(
            ($value / $total) * 100,
            2
        );
    }

    // ============================================================
    // TO INT
    // ============================================================

    private function toInt(
        mixed $value
    ): int {
        if (
            is_string($value)
        ) {
            /*
             * Supporte :
             *
             * "12 500"
             * "12,500"
             * "12500"
             */
            $value =
                str_replace(
                    [' ', ','],
                    '',
                    $value
                );
        }

        return (int) $value;
    }

    // ============================================================
    // TO FLOAT
    // ============================================================

    private function toFloat(
        mixed $value
    ): float {
        if (
            is_string($value)
        ) {
            $value =
                str_replace(
                    ['%', ' '],
                    '',
                    $value
                );

            /*
             * Remplace virgule décimale.
             */
            $value =
                str_replace(
                    ',',
                    '.',
                    $value
                );
        }

        return (float) $value;
    }
}