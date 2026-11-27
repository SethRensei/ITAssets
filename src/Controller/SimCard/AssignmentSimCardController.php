<?php

namespace App\Controller\SimCard;

use App\Entity\Assignment;
use App\Entity\SimCard;
use App\Service\UsageReconciliationService;
use Psr\Log\LoggerInterface;
use App\EniCore\EniCoreDirectory;
use App\Form\AssignmentSimCardType;
use App\Repository\AssignmentRepository;
use App\Repository\StatusRepository;
use App\Enum\SimStatutEnum;
use Knp\Component\Pager\PaginatorInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('assignment/sim-card')]
final class AssignmentSimCardController extends AbstractController
{
    #[Route(name: 'app_assign_sims', methods: ['GET'])]
    public function index(Request $request, AssignmentRepository $assignmentRepository, PaginatorInterface $paginator, EniCoreDirectory $eniCoreDirectory): Response
    {
        $phone = trim($request->query->getString('phone'));
        $user = trim($request->query->getString('user'));
        $department = $request->query->getString('department');
        $operator = $request->query->getString('operator');
        $simStatus = $request->query->getString('sim_status');
        $assignmentStatus = $request->query->getString('assignment_status');
        $query = $assignmentRepository->createQueryBuilder('a')
            ->innerJoin('a.simCard', 'sim')->addSelect('sim')
            ->leftJoin('sim.operator', 'supplier')
            ->andWhere('a.simCard IS NOT NULL')
            ->orderBy('a.created_at', 'DESC');
        if ($phone !== '') {
            $query->andWhere('sim.phone LIKE :phone')->setParameter('phone', '%' . $phone . '%');
        }
        if ($user !== '') {
            $query->andWhere('a.assigned_to LIKE :user')->setParameter('user', '%' . $user . '%');
        }
        if (in_array($operator, ['mtn', 'airtel'], true)) {
            $query->andWhere('LOWER(supplier.name) LIKE :operator')->setParameter('operator', '%' . $operator . '%');
        }
        if (in_array($simStatus, array_column(SimStatutEnum::cases(), 'value'), true)) {
            $query->andWhere('sim.sim_status = :simStatus')->setParameter('simStatus', $simStatus);
        }
        if ($assignmentStatus === 'active') {
            $query->andWhere('a.returned_at IS NULL');
        } elseif ($assignmentStatus === 'returned') {
            $query->andWhere('a.returned_at IS NOT NULL');
        }
        $page = max(1, $request->query->getInt('page', 1));
        $pageSize = $request->query->getInt('per_page', 50);
        if (!in_array($pageSize, [5, 10, 15, 25, 50, 100, 150, 200, 300], true)) {
            $pageSize = 50;
        }
        $assignments = $paginator->paginate($query, $page, $pageSize);

        return $this->render('sim_card/assign/index.html.twig', [
            'assignments' => $assignments,
            'current_page' => $assignments->getCurrentPageNumber(),
            'page_size' => $pageSize,
            'total_assignments' => $assignments->getTotalItemCount(),
            'filters' => compact('phone', 'user', 'department', 'operator', 'simStatus', 'assignmentStatus'),
            'sim_statuses' => SimStatutEnum::cases(),
        ]);
    }

    #[Route('/new', name: 'app_assign_sim_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, AssignmentRepository $repository, StatusRepository $statusRepository,
        UsageReconciliationService $usageReconciler,
        LoggerInterface $logger,
    ): Response
    {
        $assignment = new Assignment();
        $form = $this->createForm(AssignmentSimCardType::class, $assignment, [
            'is_edit' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $active_assign = $repository->findOneBy([
                'simCard' => $assignment->getSimCard(),
                'returned_at' => null
            ]);

            $status = $statusRepository->findOneBy(['code' => SimCard::RECONCILABLE_STATUS]); //Rapprochement in MonthlyUsage

            if ($active_assign) {
                $form->get('simCard')->addError(new FormError(
                    "Cette carte SIM a déjà une attribution."
                ));

            } else {
                $assignment->setCreatedBy($this->getUser());
                $assignment->setDeliveryMode(\App\Enum\DeliveryMode::ON_SITE);

                $sim = $assignment->getSimCard();
                $status = $statusRepository->findOneBy(['code' => 'ATR']);
                $sim->setStatus($status)
                    ->setSimStatus(\App\Enum\SimStatutEnum::ACTIVE);

                $entityManager->persist($assignment);
                $entityManager->persist($sim);
                $entityManager->flush();

                $this->addFlash('success', "Nouvelle affection effectuée avec succès");
         /**Rapprochement de SIM in MonthlyUsage 
        * ============== Assignment saved: the SIM is no ATR
        *  ============= added le 24/11/2026
        */
                try {
                    $summary = $usageReconciler->reconcileSims([$sim]);   // flushes by itself if something is linked
                    foreach (UsageReconciliationService::describe($summary) as [$type, $message]) {
                        $this->addFlash($type, $message);
                    }
                } catch (\Throwable $e) {
                    $logger->error('Rapprochement automatique après assignation : ' . $e->getMessage(), [
                        'sim' => $sim->getId(),
                        'exception' => $e,
                    ]);
                    $this->addFlash('warning', "L'affectation est enregistrée, mais le rapprochement automatique a échoué. Lancez « php bin/console app:usage:reconcile » ou rapprochez à la main.");
                }

                if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                    $response = $this->render('_partial/_create_update.stream.html.twig', [
                        'item' => $assignment,
                        'row_path' => 'sim_card/assign'
                    ]);
                    $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                    return $response;
                }

                return $this->redirectToRoute('app_assign_sims', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('sim_card/assign/new.html.twig', [
            'assignment' => $assignment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_assign_sim_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Assignment $assignment,
        EntityManagerInterface $entityManager,
        AssignmentRepository $repository,
        StatusRepository $statusRepository
    ): Response
    {
        $form = $this->createForm(AssignmentSimCardType::class, $assignment, [
            'is_edit' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $activeAssignment = $repository->createQueryBuilder('assignment')
                ->andWhere('assignment.simCard = :simCard')
                ->andWhere('assignment.returned_at IS NULL')
                ->andWhere('assignment.id != :currentId')
                ->setParameter('simCard', $assignment->getSimCard())
                ->setParameter('currentId', $assignment->getId())
                ->setMaxResults(1)
                ->getQuery()
                ->getOneOrNullResult();

            if ($activeAssignment) {
                $form->get('simCard')->addError(new FormError(
                    "Cette carte SIM a déjà une attribution."
                ));
            } else {
                if ($assignment->getReturnedAt() !== null && $assignment->getSimCard() !== null) {
                    $status = $statusRepository->findOneBy(['code' => 'NATR']);
                    if ($status === null) {
                        throw $this->createNotFoundException("Le statut NATR (non attribué) est introuvable.");
                    }

                    $assignment->getSimCard()->setStatus($status);
                }

                $entityManager->flush();

                $this->addFlash('success', "Assignation modifiée avec succès");

                if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                    $response = $this->render('_partial/_create_update.stream.html.twig', [
                        'item' => $assignment,
                        'row_path' => 'sim_card/assign'
                    ]);
                    $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                    return $response;
                }

                return $this->redirectToRoute('app_assign_sims', [], Response::HTTP_SEE_OTHER);
            }
        }

        return $this->render('sim_card/assign/edit.html.twig', [
            'item' => $assignment,
            'form' => $form,
        ]);
    }

    #[Route('/history/{id}', name: 'app_assign_sim_history', methods: ['GET'])]
    public function history(SimCard $simCard, AssignmentRepository $assignmentRepository): Response
    {
        return $this->render('sim_card/assign/history.html.twig', [
            'simCard' => $simCard,
            'assignments' => $assignmentRepository->findSimCardAssignmentHistory($simCard),
        ]);
    }

    #[Route('/{id}', name: 'app_assign_sim_delete', methods: ['POST'])]
    public function delete(Request $request, Assignment $assignment, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$assignment->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($assignment);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_assign_sims', [], Response::HTTP_SEE_OTHER);
    }
}
