<?php

namespace App\Controller\Api;

use App\Entity\ReportingPeriod;
use App\Repository\ReportingPeriodRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/reporting-periods')]
class ReportingPeriodApiController extends AbstractController
{
    public function __construct(
        private readonly ReportingPeriodRepository $repository,
        private readonly EntityManagerInterface $entityManager,
        private readonly SerializerInterface $serializer,
    ) {
    }

    // ============================================================
    // GET ALL
    // ============================================================

    /**
     * GET /api/reporting-periods
     */
    #[Route(
        '',
        name: 'app_api_reportingperiodapi_index',
        methods: ['GET']
    )]
    public function index(): JsonResponse
    {
        $periods = $this->repository->findAllOrdered();

        return $this->jsonData($periods);
    }

    // ============================================================
    // GET BY PERIOD
    // ============================================================

    /**
     * GET /api/reporting-periods/period/{year}/{month}
     *
     * Exemple :
     * /api/reporting-periods/period/2026/9
     */
    #[Route(
        '/period/{year}/{month}',
        name: 'app_api_reportingperiodapi_by_period',
        methods: ['GET'],
        requirements: [
            'year' => '\d{4}',
            'month' => '\d{1,2}',
        ]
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

        $period = $this->repository->findByPeriod(
            $year,
            $month
        );

        if ($period === null) {
            return $this->error(
                'Période introuvable.',
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->jsonData($period);
    }

    // ============================================================
    // GET BY YEAR
    // ============================================================

    /**
     * GET /api/reporting-periods/year/{year}
     */
    #[Route(
        '/year/{year}',
        name: 'app_api_reportingperiodapi_by_year',
        methods: ['GET'],
        requirements: [
            'year' => '\d{4}',
        ]
    )]
    public function byYear(int $year): JsonResponse
    {
        if (!$this->isValidYear($year)) {
            return $this->error(
                'L’année doit être comprise entre 2000 et 2100.'
            );
        }

        $periods = $this->repository->findByYear($year);

        return $this->jsonData($periods);
    }

    // ============================================================
    // GET LATEST
    // ============================================================

    /**
     * GET /api/reporting-periods/latest
     */
    #[Route(
        '/latest',
        name: 'app_api_reportingperiodapi_latest',
        methods: ['GET']
    )]
    public function latest(): JsonResponse
    {
        $period = $this->repository->findLatest();

        if ($period === null) {
            return $this->error(
                'Aucune période disponible.',
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->jsonData($period);
    }

    // ============================================================
    // GET ONE
    // ============================================================

    /**
     * GET /api/reporting-periods/{id}
     */
    #[Route(
        '/{id}',
        name: 'app_api_reportingperiodapi_show',
        methods: ['GET'],
        requirements: [
            'id' => '\d+',
        ]
    )]
    public function show(int $id): JsonResponse
    {
        $period = $this->repository->find($id);

        if ($period === null) {
            return $this->error(
                'Période introuvable.',
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->jsonData($period);
    }

    // ============================================================
    // CREATE
    // ============================================================

    /**
     * POST /api/reporting-periods
     *
     * Exemple :
     *
     * {
     *   "year": 2026,
     *   "month": 9,
     *   "status": "OPEN"
     * }
     *
     * Pour une période annuelle :
     *
     * {
     *   "year": 2026,
     *   "month": null,
     *   "status": "OPEN"
     * }
     */
    #[Route(
        '',
        name: 'app_api_reportingperiodapi_create',
        methods: ['POST']
    )]
    public function create(Request $request): JsonResponse
    {
        $data = $this->decodeJson($request);

        if ($data === null) {
            return $this->error(
                'Le corps de la requête doit contenir un JSON valide.'
            );
        }

        $validationError = $this->validatePayload($data);

        if ($validationError !== null) {
            return $this->error($validationError);
        }

        $year = (int) $data['year'];
        $month = array_key_exists('month', $data)
            ? ($data['month'] === null ? null : (int) $data['month'])
            : null;

        /*
         * Vérifie qu'il n'existe pas déjà une période identique.
         */
        if ($this->repository->existsForPeriod($year, $month)) {
            return $this->error(
                $this->periodAlreadyExistsMessage($year, $month),
                Response::HTTP_CONFLICT
            );
        }

        $period = new ReportingPeriod();

        $period
            ->setYear($year)
            ->setMonth($month);

        /*
         * Status par défaut.
         */
        $status = $data['status'] ?? 'OPEN';

        $period->setStatus($status);

        /*
         * Une période nouvellement créée n'est pas validée.
         */
        if ($status !== 'VALIDATED') {
            $period->setValidatedAt(null);
        } else {
            $period->setValidatedAt(new \DateTimeImmutable());
        }

        $this->entityManager->persist($period);
        $this->entityManager->flush();

        return $this->jsonData(
            $period,
            Response::HTTP_CREATED
        );
    }

    // ============================================================
    // UPDATE
    // ============================================================

    /**
     * PUT /api/reporting-periods/{id}
     */
    #[Route(
        '/{id}',
        name: 'app_api_reportingperiodapi_update',
        methods: ['PUT'],
        requirements: [
            'id' => '\d+',
        ]
    )]
    public function update(
        int $id,
        Request $request
    ): JsonResponse {
        return $this->saveUpdate($id, $request);
    }

    // ============================================================
    // PATCH
    // ============================================================

    /**
     * PATCH /api/reporting-periods/{id}
     */
    #[Route(
        '/{id}',
        name: 'app_api_reportingperiodapi_patch',
        methods: ['PATCH'],
        requirements: [
            'id' => '\d+',
        ]
    )]
    public function patch(
        int $id,
        Request $request
    ): JsonResponse {
        return $this->saveUpdate($id, $request);
    }

    // ============================================================
    // DELETE
    // ============================================================

    /**
     * DELETE /api/reporting-periods/{id}
     */
    #[Route(
        '/{id}',
        name: 'app_api_reportingperiodapi_delete',
        methods: ['DELETE'],
        requirements: [
            'id' => '\d+',
        ]
    )]
    public function delete(int $id): JsonResponse
    {
        $period = $this->repository->find($id);

        if ($period === null) {
            return $this->error(
                'Période introuvable.',
                Response::HTTP_NOT_FOUND
            );
        }

        /*
         * On évite de supprimer une période déjà validée.
         */
        if ($period->getStatus() === 'VALIDATED') {
            return $this->error(
                'Une période validée ne peut pas être supprimée.',
                Response::HTTP_CONFLICT
            );
        }

        $this->entityManager->remove($period);
        $this->entityManager->flush();

        return new JsonResponse([
            'message' => 'Période supprimée avec succès.',
        ]);
    }

    // ============================================================
    // SAVE UPDATE
    // ============================================================

    private function saveUpdate(
        int $id,
        Request $request
    ): JsonResponse {
        $period = $this->repository->find($id);

        if ($period === null) {
            return $this->error(
                'Période introuvable.',
                Response::HTTP_NOT_FOUND
            );
        }

        $data = $this->decodeJson($request);

        if ($data === null) {
            return $this->error(
                'Le corps de la requête doit contenir un JSON valide.'
            );
        }

        /*
         * Valeurs existantes par défaut.
         */
        $year = array_key_exists('year', $data)
            ? (int) $data['year']
            : $period->getYear();

        $month = array_key_exists('month', $data)
            ? (
                $data['month'] === null
                    ? null
                    : (int) $data['month']
            )
            : $period->getMonth();

        $status = array_key_exists('status', $data)
            ? $data['status']
            : $period->getStatus();

        if ($year === null) {
            return $this->error(
                'L’année est obligatoire.'
            );
        }

        if (!$this->isValidYear($year)) {
            return $this->error(
                'L’année doit être comprise entre 2000 et 2100.'
            );
        }

        if ($month !== null && !$this->isValidMonth($month)) {
            return $this->error(
                'Le mois doit être compris entre 1 et 12.'
            );
        }

        if (!in_array(
            $status,
            ['OPEN', 'VALIDATED', 'CLOSED'],
            true
        )) {
            return $this->error(
                'Le status doit être OPEN, VALIDATED ou CLOSED.'
            );
        }

        /*
         * Vérification des doublons si la période change.
         */
        $existing = $this->repository->findByPeriod(
            $year,
            $month
        );

        if (
            $existing !== null
            && $existing->getId() !== $period->getId()
        ) {
            return $this->error(
                $this->periodAlreadyExistsMessage($year, $month),
                Response::HTTP_CONFLICT
            );
        }

        /*
         * Mise à jour.
         */
        $period
            ->setYear($year)
            ->setMonth($month)
            ->setStatus($status);

        /*
         * Gestion automatique de validatedAt.
         */
        if ($status === 'VALIDATED') {
            if ($period->getValidatedAt() === null) {
                $period->setValidatedAt(
                    new \DateTimeImmutable()
                );
            }
        } else {
            $period->setValidatedAt(null);
        }

        $this->entityManager->flush();

        return $this->jsonData($period);
    }

    // ============================================================
    // VALIDATION
    // ============================================================

    private function validatePayload(array $data): ?string
    {
        if (!array_key_exists('year', $data)) {
            return 'Le champ year est obligatoire.';
        }

        if (!is_numeric($data['year'])) {
            return 'year doit être un nombre.';
        }

        $year = (int) $data['year'];

        if (!$this->isValidYear($year)) {
            return 'L’année doit être comprise entre 2000 et 2100.';
        }

        /*
         * month peut être absent ou null :
         * null = période annuelle.
         */
        if (
            array_key_exists('month', $data)
            && $data['month'] !== null
        ) {
            if (!is_numeric($data['month'])) {
                return 'month doit être un nombre ou null.';
            }

            if (!$this->isValidMonth((int) $data['month'])) {
                return 'Le mois doit être compris entre 1 et 12.';
            }
        }

        /*
         * Status facultatif.
         */
        if (array_key_exists('status', $data)) {
            if (
                !is_string($data['status'])
                || !in_array(
                    $data['status'],
                    ['OPEN', 'VALIDATED', 'CLOSED'],
                    true
                )
            ) {
                return 'Le status doit être OPEN, VALIDATED ou CLOSED.';
            }
        }

        return null;
    }

    // ============================================================
    // HELPERS
    // ============================================================

    private function decodeJson(Request $request): ?array
    {
        $content = trim($request->getContent());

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

        return is_array($data) ? $data : null;
    }

    private function isValidYear(int $year): bool
    {
        return $year >= 2000 && $year <= 2100;
    }

    private function isValidMonth(int $month): bool
    {
        return $month >= 1 && $month <= 12;
    }

    private function periodAlreadyExistsMessage(
        int $year,
        ?int $month
    ): string {
        if ($month === null) {
            return sprintf(
                'Une période annuelle existe déjà pour l’année %d.',
                $year
            );
        }

        return sprintf(
            'Une période existe déjà pour %02d/%d.',
            $month,
            $year
        );
    }

    private function jsonData(
        mixed $data,
        int $status = Response::HTTP_OK
    ): JsonResponse {
        return new JsonResponse(
            $this->serializer->serialize(
                $data,
                'json',
                ['groups' => ['reporting_period:read']]
            ),
            $status,
            [],
            true
        );
    }

    private function error(
        string $message,
        int $status = Response::HTTP_BAD_REQUEST
    ): JsonResponse {
        return new JsonResponse(
            [
                'error' => $message,
            ],
            $status
        );
    }
}

