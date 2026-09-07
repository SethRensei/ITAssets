<?php

namespace App\Controller\Api;

use App\Entity\LocationStat;
use App\Repository\LocationStatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/location-stats')]
class LocationStatApiController extends AbstractController
{
    public function __construct(
        private readonly LocationStatRepository $repository,
        private readonly EntityManagerInterface $entityManager,
        private readonly SerializerInterface $serializer,
    ) {
    }

    /**
     * ============================================================
     * GET /api/location-stats
     * ============================================================
     *
     * Retourne toutes les statistiques.
     */
    #[Route(
        '',
        name: 'app_api_locationstatapi_index',
        methods: ['GET']
    )]
    public function index(): JsonResponse
    {
        $stats = $this->repository->findAllOrdered();

        return new JsonResponse(
            $this->serializer->serialize(
                $stats,
                'json',
                ['groups' => ['location_stat:read']]
            ),
            Response::HTTP_OK,
            [],
            true
        );
    }

    /**
     * ============================================================
     * GET /api/location-stats/period/{year}/{month}
     * ============================================================
     *
     * Retourne les statistiques d'un mois.
     */
    #[Route(
        '/period/{year}/{month}',
        name: 'app_api_locationstatapi_by_period',
        methods: ['GET']
    )]
    public function byPeriod(
        int $year,
        int $month
    ): JsonResponse {
        if (!$this->isValidYear($year)) {
            return $this->error(
                'L’année doit être comprise entre 2000 et 2100.'
            );
        }

        if (!$this->isValidMonth($month)) {
            return $this->error(
                'Le mois doit être compris entre 1 et 12.'
            );
        }

        $stats = $this->repository->findByPeriod(
            $year,
            $month
        );

        return new JsonResponse(
            $this->serializer->serialize(
                $stats,
                'json',
                ['groups' => ['location_stat:read']]
            ),
            Response::HTTP_OK,
            [],
            true
        );
    }

    /**
     * ============================================================
     * GET /api/location-stats/year/{year}
     * ============================================================
     *
     * Retourne toutes les statistiques d'une année.
     */
    #[Route(
        '/year/{year}',
        name: 'app_api_locationstatapi_by_year',
        methods: ['GET']
    )]
    public function byYear(
        int $year
    ): JsonResponse {
        if (!$this->isValidYear($year)) {
            return $this->error(
                'L’année doit être comprise entre 2000 et 2100.'
            );
        }

        $stats = $this->repository->findByYear(
            $year
        );

        return new JsonResponse(
            $this->serializer->serialize(
                $stats,
                'json',
                ['groups' => ['location_stat:read']]
            ),
            Response::HTTP_OK,
            [],
            true
        );
    }

    /**
     * ============================================================
     * GET /api/location-stats/location/{locationId}
     * ============================================================
     *
     * Retourne l'historique d'une location.
     */
    #[Route(
        '/location/{locationId}',
        name: 'app_api_locationstatapi_by_location',
        methods: ['GET']
    )]
    public function byLocation(
        int $locationId
    ): JsonResponse {
        if ($locationId <= 0) {
            return $this->error(
                'L’identifiant de la location est invalide.'
            );
        }

        $stats = $this->repository->findByLocationId(
            $locationId
        );

        return new JsonResponse(
            $this->serializer->serialize(
                $stats,
                'json',
                ['groups' => ['location_stat:read']]
            ),
            Response::HTTP_OK,
            [],
            true
        );
    }

    /**
     * ============================================================
     * GET /api/location-stats/{id}
     * ============================================================
     *
     * Retourne une statistique.
     */
    #[Route(
        '/{id}',
        name: 'app_api_locationstatapi_show',
        methods: ['GET'],
        requirements: ['id' => '\d+']
    )]
    public function show(
        int $id
    ): JsonResponse {
        $stat = $this->repository->find($id);

        if (!$stat) {
            return $this->error(
                'Statistique introuvable.',
                Response::HTTP_NOT_FOUND
            );
        }

        return new JsonResponse(
            $this->serializer->serialize(
                $stat,
                'json',
                ['groups' => ['location_stat:read']]
            ),
            Response::HTTP_OK,
            [],
            true
        );
    }

    /**
     * ============================================================
     * POST /api/location-stats
     * ============================================================
     *
     * Création d'une statistique.
     *
     * Si la combinaison :
     *
     * locationId + year + month
     *
     * existe déjà, on refuse la création avec HTTP 409.
     *
     * Pour CREATE ou UPDATE automatique, utiliser :
     *
     * POST /api/location-stats/bulk-upsert
     */
    #[Route(
        '',
        name: 'app_api_locationstatapi_create',
        methods: ['POST']
    )]
    public function create(
        Request $request
    ): JsonResponse {
        $data = $this->decodeJson($request);

        if ($data === null) {
            return $this->error(
                'Le corps de la requête doit contenir un JSON valide.'
            );
        }

        $validation = $this->validatePayload(
            $data,
            true
        );

        if ($validation !== null) {
            return $this->error(
                $validation
            );
        }

        $locationId = (int) $data['locationId'];
        $year = (int) $data['year'];
        $month = (int) $data['month'];

        /*
         * ----------------------------------------------------------
         * PROTECTION CONTRE LES DOUBLONS
         * ----------------------------------------------------------
         */
        if (
            $this->repository->existsForPeriod(
                $locationId,
                $year,
                $month
            )
        ) {
            return $this->error(
                sprintf(
                    'Une statistique existe déjà pour la location %d sur %02d/%d.',
                    $locationId,
                    $month,
                    $year
                ),
                Response::HTTP_CONFLICT
            );
        }

        $stat = new LocationStat();

        $this->fillEntity(
            $stat,
            $data
        );

        /*
         * Toujours recalculer le pourcentage
         * côté serveur.
         */
        $stat->calculatePercentage();

        $this->entityManager->persist(
            $stat
        );

        $this->entityManager->flush();

        return new JsonResponse(
            $this->serializer->serialize(
                $stat,
                'json',
                ['groups' => ['location_stat:read']]
            ),
            Response::HTTP_CREATED,
            [],
            true
        );
    }

    /**
     * ============================================================
     * POST /api/location-stats/bulk-upsert
     * ============================================================
     *
     * Création / mise à jour de plusieurs statistiques.
     *
     * C'est l'endpoint utilisé par Report.tsx.
     *
     * Exemple :
     *
     * {
     *     "rows": [
     *         {
     *             "locationId": 1,
     *             "year": 2026,
     *             "month": 9,
     *             "totalImpressions": 15000,
     *             "eniTotalMonth": 50000,
     *             "printerCount": 5
     *         },
     *         {
     *             "locationId": 2,
     *             "year": 2026,
     *             "month": 9,
     *             "totalImpressions": 12000,
     *             "eniTotalMonth": 50000,
     *             "printerCount": 4
     *         }
     *     ]
     * }
     *
     * ------------------------------------------------------------
     *
     * IMPORTANT :
     *
     * Cette méthode ne supprime aucune ancienne statistique.
     *
     * Elle fait uniquement :
     *
     * CREATE :
     *   si locationId + year + month n'existe pas.
     *
     * UPDATE :
     *   si locationId + year + month existe déjà.
     * ============================================================
     */
    #[Route(
        '/bulk-upsert',
        name: 'app_api_locationstatapi_bulk_upsert',
        methods: ['POST']
    )]
    public function bulkUpsert(
        Request $request
    ): JsonResponse {
        $data = $this->decodeJson(
            $request
        );

        if ($data === null) {
            return $this->error(
                'Le corps de la requête doit contenir un JSON valide.'
            );
        }

        /*
         * ----------------------------------------------------------
         * Vérification de rows
         * ----------------------------------------------------------
         */
        if (
            !isset($data['rows'])
            || !is_array($data['rows'])
        ) {
            return $this->error(
                'Le champ "rows" est obligatoire et doit être un tableau.'
            );
        }

        if (count($data['rows']) === 0) {
            return $this->error(
                'Aucune ligne à enregistrer.'
            );
        }

        /*
         * ----------------------------------------------------------
         * Limite de sécurité
         * ----------------------------------------------------------
         */
        if (count($data['rows']) > 1000) {
            return $this->error(
                'Le nombre maximum de lignes par requête est de 1000.'
            );
        }

        /*
         * ----------------------------------------------------------
         * VALIDATION AVANT MODIFICATION DE LA BASE
         * ----------------------------------------------------------
         *
         * On valide toutes les lignes avant de commencer
         * les créations/modifications.
         */
        foreach (
            $data['rows']
            as $index => $row
        ) {
            if (!is_array($row)) {
                return $this->error(
                    sprintf(
                        'La ligne %d est invalide.',
                        $index + 1
                    )
                );
            }

            $validation = $this->validatePayload(
                $row,
                true
            );

            if ($validation !== null) {
                return $this->error(
                    sprintf(
                        'Ligne %d : %s',
                        $index + 1,
                        $validation
                    )
                );
            }
        }

        /*
         * ----------------------------------------------------------
         * TRAITEMENT
         * ----------------------------------------------------------
         */
        $created = 0;
        $updated = 0;

        $results = [];

        try {
            /*
             * Utilisé pour détecter deux fois
             * la même période dans la même requête.
             *
             * Exemple interdit :
             *
             * locationId=1 / 2026 / 09
             * locationId=1 / 2026 / 09
             */
            $batchKeys = [];

            foreach (
                $data['rows']
                as $index => $row
            ) {
                $locationId = (int) $row['locationId'];
                $year = (int) $row['year'];
                $month = (int) $row['month'];

                $batchKey = sprintf(
                    '%d-%d-%d',
                    $locationId,
                    $year,
                    $month
                );

                if (
                    isset($batchKeys[$batchKey])
                ) {
                    throw new \InvalidArgumentException(
                        sprintf(
                            'La location %d apparaît plusieurs fois pour %02d/%d dans la même requête.',
                            $locationId,
                            $month,
                            $year
                        )
                    );
                }

                $batchKeys[$batchKey] = true;

                /*
                 * --------------------------------------------------
                 * RECHERCHE EXISTANTE
                 * --------------------------------------------------
                 */
                $stat =
                    $this->repository->findOneByPeriod(
                        $locationId,
                        $year,
                        $month
                    );

                $isCreated = false;

                /*
                 * --------------------------------------------------
                 * CREATE
                 * --------------------------------------------------
                 */
                if ($stat === null) {
                    $stat = new LocationStat();

                    $stat
                        ->setLocationId(
                            $locationId
                        )
                        ->setYear(
                            $year
                        )
                        ->setMonth(
                            $month
                        );

                    $this->entityManager->persist(
                        $stat
                    );

                    $created++;
                    $isCreated = true;
                }

                /*
                 * --------------------------------------------------
                 * UPDATE VALEURS
                 * --------------------------------------------------
                 */
                $this->fillEntity(
                    $stat,
                    $row
                );

                /*
                 * Toujours recalculer.
                 */
                $stat->calculatePercentage();

                if (!$isCreated) {
                    $updated++;
                }

                $results[] = [
                    'index' => $index,
                    'action' => $isCreated
                        ? 'created'
                        : 'updated',
                    'locationId' => $locationId,
                    'year' => $year,
                    'month' => $month,
                    'totalImpressions' =>
                        $stat->getTotalImpressions(),
                    'eniTotalMonth' =>
                        $stat->getEniTotalMonth(),
                    'percentage' =>
                        $stat->getPercentage(),
                    'printerCount' =>
                        $stat->getPrinterCount(),
                ];
            }

            /*
             * ------------------------------------------------------
             * UN SEUL FLUSH
             * ------------------------------------------------------
             */
            $this->entityManager->flush();

            return new JsonResponse([
                'message' =>
                    'Les statistiques ont été enregistrées avec succès.',

                'data' => $results,

                'summary' => [
                    'total' => count($data['rows']),
                    'created' => $created,
                    'updated' => $updated,
                ],
            ], Response::HTTP_OK);

        } catch (\InvalidArgumentException $e) {
            /*
             * Erreur métier.
             */
            return $this->error(
                $e->getMessage()
            );

        } catch (\Throwable $e) {
            /*
             * Annulation de la transaction Doctrine
             * en cas d'erreur.
             */
            $this->entityManager->clear();

            return $this->error(
                'Une erreur est survenue lors de l’enregistrement des statistiques.',
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $e->getMessage()
            );
        }
    }

    /**
     * ============================================================
     * PUT /api/location-stats/{id}
     * ============================================================
     *
     * Remplacement / modification complète.
     */
    #[Route(
        '/{id}',
        name: 'app_api_locationstatapi_update',
        methods: ['PUT'],
        requirements: ['id' => '\d+']
    )]
    public function update(
        int $id,
        Request $request
    ): JsonResponse {
        return $this->saveUpdate(
            $id,
            $request
        );
    }

    /**
     * ============================================================
     * PATCH /api/location-stats/{id}
     * ============================================================
     *
     * Modification partielle.
     */
    #[Route(
        '/{id}',
        name: 'app_api_locationstatapi_patch',
        methods: ['PATCH'],
        requirements: ['id' => '\d+']
    )]
    public function patch(
        int $id,
        Request $request
    ): JsonResponse {
        return $this->saveUpdate(
            $id,
            $request
        );
    }

    /**
     * ============================================================
     * DELETE /api/location-stats/{id}
     * ============================================================
     */
    #[Route(
        '/{id}',
        name: 'app_api_locationstatapi_delete',
        methods: ['DELETE'],
        requirements: ['id' => '\d+']
    )]
    public function delete(
        int $id
    ): JsonResponse {
        $stat = $this->repository->find(
            $id
        );

        if (!$stat) {
            return $this->error(
                'Statistique introuvable.',
                Response::HTTP_NOT_FOUND
            );
        }

        $this->entityManager->remove(
            $stat
        );

        $this->entityManager->flush();

        return new JsonResponse([
            'message' =>
                'Statistique supprimée avec succès.',
            'id' => $id,
        ]);
    }

    /**
     * ============================================================
     * SAVE UPDATE
     * ============================================================
     */
    private function saveUpdate(
        int $id,
        Request $request
    ): JsonResponse {
        $stat = $this->repository->find(
            $id
        );

        if (!$stat) {
            return $this->error(
                'Statistique introuvable.',
                Response::HTTP_NOT_FOUND
            );
        }

        $data = $this->decodeJson(
            $request
        );

        if ($data === null) {
            return $this->error(
                'Le corps de la requête doit contenir un JSON valide.'
            );
        }

        /*
         * ----------------------------------------------------------
         * Valeurs actuelles comme fallback
         * ----------------------------------------------------------
         */
        $locationId = isset($data['locationId'])
            ? (int) $data['locationId']
            : $stat->getLocationId();

        $year = isset($data['year'])
            ? (int) $data['year']
            : $stat->getYear();

        $month = isset($data['month'])
            ? (int) $data['month']
            : $stat->getMonth();

        if (
            $locationId === null
            || $locationId <= 0
        ) {
            return $this->error(
                'locationId doit être supérieur à 0.'
            );
        }

        if (
            $year === null
            || !$this->isValidYear($year)
        ) {
            return $this->error(
                'L’année doit être comprise entre 2000 et 2100.'
            );
        }

        if (
            $month === null
            || !$this->isValidMonth($month)
        ) {
            return $this->error(
                'Le mois doit être compris entre 1 et 12.'
            );
        }

        /*
         * ----------------------------------------------------------
         * PROTECTION CONTRE LES DOUBLONS
         * ----------------------------------------------------------
         */
        $existing =
            $this->repository->findOneByPeriod(
                $locationId,
                $year,
                $month
            );

        if (
            $existing !== null
            && $existing->getId() !== $stat->getId()
        ) {
            return $this->error(
                sprintf(
                    'Une statistique existe déjà pour la location %d sur %02d/%d.',
                    $locationId,
                    $month,
                    $year
                ),
                Response::HTTP_CONFLICT
            );
        }

        /*
         * ----------------------------------------------------------
         * UPDATE
         * ----------------------------------------------------------
         */
        $stat
            ->setLocationId(
                $locationId
            )
            ->setYear(
                $year
            )
            ->setMonth(
                $month
            );

        $this->fillEntity(
            $stat,
            $data
        );

        /*
         * Pourcentage recalculé.
         */
        $stat->calculatePercentage();

        $this->entityManager->flush();

        return new JsonResponse(
            $this->serializer->serialize(
                $stat,
                'json',
                ['groups' => ['location_stat:read']]
            ),
            Response::HTTP_OK,
            [],
            true
        );
    }

    /**
     * ============================================================
     * FILL ENTITY
     * ============================================================
     */
    private function fillEntity(
        LocationStat $stat,
        array $data
    ): void {
        if (
            array_key_exists(
                'locationId',
                $data
            )
        ) {
            $stat->setLocationId(
                (int) $data['locationId']
            );
        }

        if (
            array_key_exists(
                'year',
                $data
            )
        ) {
            $stat->setYear(
                (int) $data['year']
            );
        }

        if (
            array_key_exists(
                'month',
                $data
            )
        ) {
            $stat->setMonth(
                (int) $data['month']
            );
        }

        if (
            array_key_exists(
                'totalImpressions',
                $data
            )
        ) {
            $stat->setTotalImpressions(
                max(
                    0,
                    (int) $data['totalImpressions']
                )
            );
        }

        if (
            array_key_exists(
                'eniTotalMonth',
                $data
            )
        ) {
            $stat->setEniTotalMonth(
                max(
                    0,
                    (int) $data['eniTotalMonth']
                )
            );
        }

        if (
            array_key_exists(
                'printerCount',
                $data
            )
        ) {
            $stat->setPrinterCount(
                max(
                    0,
                    (int) $data['printerCount']
                )
            );
        }
    }

    /**
     * ============================================================
     * VALIDATE PAYLOAD
     * ============================================================
     *
     * $requireValues = true
     * pour POST et bulk-upsert.
     *
     * Pour PUT/PATCH, la validation des valeurs
     * est gérée différemment.
     */
    private function validatePayload(
        array $data,
        bool $requireValues = false
    ): ?string {
        /*
         * ----------------------------------------------------------
         * LOCATION
         * ----------------------------------------------------------
         */
        if (
            !array_key_exists(
                'locationId',
                $data
            )
        ) {
            return 'Le champ locationId est obligatoire.';
        }

        if (
            !is_numeric(
                $data['locationId']
            )
        ) {
            return 'locationId doit être un nombre.';
        }

        if (
            (int) $data['locationId'] <= 0
        ) {
            return 'locationId doit être supérieur à 0.';
        }

        /*
         * ----------------------------------------------------------
         * YEAR
         * ----------------------------------------------------------
         */
        if (
            !array_key_exists(
                'year',
                $data
            )
        ) {
            return 'Le champ year est obligatoire.';
        }

        if (
            !is_numeric(
                $data['year']
            )
        ) {
            return 'year doit être un nombre.';
        }

        if (
            !$this->isValidYear(
                (int) $data['year']
            )
        ) {
            return 'L’année doit être comprise entre 2000 et 2100.';
        }

        /*
         * ----------------------------------------------------------
         * MONTH
         * ----------------------------------------------------------
         */
        if (
            !array_key_exists(
                'month',
                $data
            )
        ) {
            return 'Le champ month est obligatoire.';
        }

        if (
            !is_numeric(
                $data['month']
            )
        ) {
            return 'month doit être un nombre.';
        }

        if (
            !$this->isValidMonth(
                (int) $data['month']
            )
        ) {
            return 'Le mois doit être compris entre 1 et 12.';
        }

        /*
         * ----------------------------------------------------------
         * VALEURS NUMÉRIQUES
         * ----------------------------------------------------------
         */
        $numericFields = [
            'totalImpressions',
            'eniTotalMonth',
            'printerCount',
        ];

        foreach (
            $numericFields
            as $field
        ) {
            if (
                $requireValues
                && !array_key_exists(
                    $field,
                    $data
                )
            ) {
                return sprintf(
                    'Le champ %s est obligatoire.',
                    $field
                );
            }

            if (
                array_key_exists(
                    $field,
                    $data
                )
                && !is_numeric(
                    $data[$field]
                )
            ) {
                return sprintf(
                    'Le champ %s doit être un nombre.',
                    $field
                );
            }

            if (
                array_key_exists(
                    $field,
                    $data
                )
                && (int) $data[$field] < 0
            ) {
                return sprintf(
                    'Le champ %s ne peut pas être négatif.',
                    $field
                );
            }
        }

        return null;
    }

    /**
     * ============================================================
     * DECODE JSON
     * ============================================================
     */
    private function decodeJson(
        Request $request
    ): ?array {
        $content = trim(
            $request->getContent()
        );

        if ($content === '') {
            return null;
        }

        try {
            $data = json_decode(
                $content,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException) {
            return null;
        }

        return is_array(
            $data
        )
            ? $data
            : null;
    }

    /**
     * ============================================================
     * YEAR
     * ============================================================
     */
    private function isValidYear(
        int $year
    ): bool {
        return $year >= 2000
            && $year <= 2100;
    }

    /**
     * ============================================================
     * MONTH
     * ============================================================
     */
    private function isValidMonth(
        int $month
    ): bool {
        return $month >= 1
            && $month <= 12;
    }

    /**
     * ============================================================
     * ERROR
     * ============================================================
     */
    private function error(
        string $message,
        int $status = Response::HTTP_BAD_REQUEST,
        ?string $details = null
    ): JsonResponse {
        $data = [
            'error' => $message,
        ];

        if ($details !== null) {
            $data['details'] = $details;
        }

        return new JsonResponse(
            $data,
            $status
        );
    }
}

