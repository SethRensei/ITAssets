<?php

namespace App\Controller\SimCard;

use App\Entity\SimCard;
use App\Entity\User;
use App\Form\SimCardType;
use App\Form\SimCardImportType;
use App\Repository\SimCardRepository;
use App\Repository\AssignmentRepository;
use App\Exception\IncompatibleImportFormatException;
use App\Repository\StatusRepository;
use App\Service\SimCardImportService;
use App\Service\UsageReconciliationService;
use App\Security\ServiceScopeAccess;
use App\Enum\SimSituation;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/sim-card/csim')]
final class SimCardController extends AbstractController
{
    #[Route(name: 'app_simCards', methods: ['GET'])]
    public function index(Request $request, SimCardRepository $simCardRepository, AssignmentRepository $assignmentRepository, PaginatorInterface $paginator, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $situation = SimSituation::tryFrom((string) $request->query->get('situation', '')) ;
        $year = $request->query->getInt('year', (int) date('Y'));
        $phone = trim($request->query->getString('phone'));
        $operator = $request->query->getString('operator');
        $simStatus = $request->query->getString('sim_status');
        $assignmentStatus = $request->query->getString('assignment_status');
        $qb = $simCardRepository->createQueryBuilder('s')
            ->leftJoin('s.simBundles', 'bundle')->addSelect('bundle')
            ->leftJoin('s.operator', 'supplier')
            ->leftJoin('s.status', 'cardStatus')
            ->distinct()
            ->orderBy('s.created_at', 'DESC');
        if (!$serviceScopeAccess->hasGlobalAccess($user)) {
            $simCardRepository->applyCreatorServiceFilter($qb, $user->getService(), 's');
        }
        if ($phone !== '') {
            $qb->andWhere('s.phone LIKE :phone')->setParameter('phone', '%' . $phone . '%');
        }
        if (in_array($operator, ['mtn', 'airtel'], true)) {
            $qb->andWhere('LOWER(supplier.name) LIKE :operator')->setParameter('operator', '%' . $operator . '%');
        }
        if (in_array($simStatus, array_column(\App\Enum\SimStatutEnum::cases(), 'value'), true)) {
            $qb->andWhere('s.sim_status = :simStatus')->setParameter('simStatus', $simStatus);
        }
        if ($assignmentStatus === 'assigned') {
            $qb->andWhere('cardStatus.code = :assignmentCode')->setParameter('assignmentCode', 'ATR');
        } elseif ($assignmentStatus === 'unassigned') {
            $qb->andWhere('(cardStatus.code = :assignmentCode OR cardStatus.id IS NULL)')->setParameter('assignmentCode', 'NATR');
        }
        if ($situation !== null) 
        {
            $simCardRepository->applySituation($qb, 
                $situation,
                new \DateTimeImmutable("$year-01-01"),
                new \DateTimeImmutable("$year-12-31"),
                's', // l'alias de SimCard dans cette requête
            );
        }
        $page = max(1, $request->query->getInt('page', 1));
        $pageSize = $request->query->getInt('per_page', 25);
        if (!in_array($pageSize, [5, 10, 15, 25, 50, 100], true)) {
            $pageSize =25;
        }
        $pagination = $paginator->paginate($qb, $page, $pageSize);
        $totalSimCards = $pagination->getTotalItemCount();
        $page = $pagination->getCurrentPageNumber();
        return $this->render('sim_card/sim_card/index.html.twig', [
            // 'sim_cards' => $simCardRepository->findBy([], ['created_at' => 'DESC']),
            'sim_cards' => $pagination,
            'current_page' => $page,
            'page_size' => $pageSize,
            'total_sim_cards' => $totalSimCards,
            'total_pages' => max(1, (int) ceil($totalSimCards / $pageSize)),
            'latest_assignees' => $assignmentRepository->findLatestAssigneeNamesBySimCard(),
            'situation' => $situation,
            'year' => $year,
            'filters' => compact('phone', 'operator', 'simStatus', 'assignmentStatus'),
            'sim_statuses' => \App\Enum\SimStatutEnum::cases(),
        ]);
    }

    #[Route('/synchronize-statuses', name: 'app_sim_synchronize_statuses', methods: ['POST'])]
    public function synchronizeStatuses(Request $request, SimCardRepository $simCardRepository, StatusRepository $statusRepository, EntityManagerInterface $entityManager, ServiceScopeAccess $serviceScopeAccess): Response
    {
        if (!$this->isCsrfTokenValid('synchronize_sim_statuses', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $assignedStatus = $statusRepository->findOneBy(['code' => 'ATR']);
        $availableStatus = $statusRepository->findOneBy(['code' => 'NATR']);
        if ($assignedStatus === null || $availableStatus === null) {
            throw $this->createNotFoundException('Les statuts ATR et NATR doivent exister.');
        }

        $simCards = $serviceScopeAccess->hasGlobalAccess($user)
            ? $simCardRepository->findAll()
            : $simCardRepository->findByCreatorService($user->getService());
        foreach ($simCards as $simCard) {
            $latestAssignment = $simCard->getAssignments()->first() ?: null;
            $isAssigned = $latestAssignment !== null && $latestAssignment->getReturnedAt() === null;
            $simCard->setStatus($isAssigned ? $assignedStatus : $availableStatus);
            $simCard->setSimStatus($isAssigned ? \App\Enum\SimStatutEnum::ACTIVE : \App\Enum\SimStatutEnum::INACTIVE);
        }

        $entityManager->flush();
        $this->addFlash('success', 'Les statuts des cartes SIM ont été synchronisés.');

        return $this->redirectToRoute('app_simCards', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/new', name: 'app_sim_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, StatusRepository $statusRepository): Response
    {
        $simCard = new SimCard();
        $form = $this->createForm(SimCardType::class, $simCard);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $status = $statusRepository->findOneBy(['code' => 'NATR']);
            $simCard->setCreatedBy($this->getUser());
            $simCard->setStatus($status);
            $entityManager->persist($simCard);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté une carte sim : " . $simCard->getPhone());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $simCard,
                    'row_path' => 'sim_card/sim_card'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_simCards', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/sim_card/new.html.twig', [
            'item' => $simCard,
            'form' => $form,
        ]);
    }

    #[Route('/import', name: 'app_sim_import', methods: ['GET', 'POST'])]
    public function import(Request $request, SimCardImportService $importService, StatusRepository $statusRepository): Response
    {
        $form = $this->createForm(SimCardImportType::class);
        $form->handleRequest($request);

        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();

            // No need to move the file to a permanent location: we only
            // read it once, straight from its temporary upload path.
            try {
                $result = $importService->importFromFile($file->getPathname(), $this->getUser(), $statusRepository);
                //Rapprochement massif 
                if ($result->reconciliation !== null) {
                    foreach (UsageReconciliationService::describe($result->reconciliation) as [$type, $message]) {
                        $this->addFlash($type, $message);
                    }
                }

                if ($result->reconciliationError !== null) {
                    $this->addFlash('warning', "Les attributions sont enregistrées, mais le rapprochement automatique des consommations a échoué. Lancez « php bin/console app:usage:reconcile » ou rapprochez à la main.");
                }
            } catch (IncompatibleImportFormatException $exception) {
                $this->addFlash('warning', $exception->getMessage());

                return $this->redirectToRoute('app_simCards', [], Response::HTTP_SEE_OTHER);
            }

            $summary = sprintf(
                '%d lignes importées, %d lignes ignorées, %d lignes rejetées.',
                $result->inserted,
                $result->skipped,
                $result->invalid
            );
            $details = array_merge($result->skippedMessages, $result->errors);
            usort($details, static function (string $first, string $second): int {
                preg_match('/^Ligne (?:ignorée|rejetée) (\d+)/', $first, $firstLine);
                preg_match('/^Ligne (?:ignorée|rejetée) (\d+)/', $second, $secondLine);

                return (int) ($firstLine[1] ?? 0) <=> (int) ($secondLine[1] ?? 0);
            });
            $message = $summary . ($details === [] ? '' : "\n" . implode("\n", $details));

            if ($details === []) {
                $this->addFlash('success', $message);

                return $this->redirectToRoute('app_simCards', [], Response::HTTP_SEE_OTHER);
            }

            $this->addFlash('warning', $message);

            return $this->redirectToRoute('app_simCards', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/sim_card/import.html.twig', [
            'form' => $form,
            'result' => $result,
        ]);
    }

    #[Route('/{id}', name: 'app_sim_show', methods: ['GET'])]
    public function show(SimCard $simCard, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$serviceScopeAccess->canAccess($user, $simCard)) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('sim_card/sim_card/show.html.twig', [
            'sim_card' => $simCard,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_sim_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, SimCard $simCard, EntityManagerInterface $entityManager, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$serviceScopeAccess->canAccess($user, $simCard)) {
            throw $this->createAccessDeniedException();
        }

        /* if ($simCard->getStatus()?->getCode() === 'ATR') {
            throw $this->createAccessDeniedException('Une carte SIM attribuée ne peut pas être modifiée.');
        } */

        $form = $this->createForm(SimCardType::class, $simCard);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié une carte sim : " . $simCard->getPhone());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $simCard,
                    'row_path' => 'sim_card/sim_card'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_simCards', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/sim_card/edit.html.twig', [
            'item' => $simCard,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_sim_delete', methods: ['POST'])]
    public function delete(Request $request, SimCard $simCard, EntityManagerInterface $entityManager, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$serviceScopeAccess->canAccess($user, $simCard)) {
            throw $this->createAccessDeniedException();
        }

        if ($simCard->getStatus()?->getCode() === 'ATR') {
            throw $this->createAccessDeniedException('Une carte SIM attribuée ne peut pas être supprimée.');
        }

        if ($this->isCsrfTokenValid('delete'.$simCard->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($simCard);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_simCards', [], Response::HTTP_SEE_OTHER);
    }
}
