<?php

namespace App\Controller\SimCard;

use App\Entity\Assignment;
use App\Form\AssignmentSimCardType;
use App\Repository\AssignmentRepository;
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
    public function index(AssignmentRepository $assignmentRepository): Response
    {
        return $this->render('sim_card/assign/index.html.twig', [
            'assignments' => $assignmentRepository->findActiveSimAssignments(),
        ]);
    }

    #[Route('/new', name: 'app_assign_sim_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, AssignmentRepository $repository): Response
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

            if ($active_assign) {
                $form->get('simCard')->addError(new FormError(
                    sprintf(
                        "Cette carte SIM a déjà une attribution.",
                    )
                ));
            }
            
            $assignment->setCreatedBy($this->getUser());
            $assignment->setDeliveryMode(\App\Enum\DeliveryMode::ON_SITE);
            $entityManager->persist($assignment);
            $entityManager->flush();

            $this->addFlash('success', "Nouvelle affection effectuée avec succès");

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

        return $this->render('sim_card/assign/new.html.twig', [
            'assignment' => $assignment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_assign_sim_show', methods: ['GET'])]
    public function show(Assignment $assignment): Response
    {
        return $this->render('sim_card/assign/show.html.twig', [
            'assignment' => $assignment,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_assign_sim_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Assignment $assignment, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AssignmentSimCardType::class, $assignment, [
            'is_edit' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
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

        return $this->render('sim_card/assign/edit.html.twig', [
            'item' => $assignment,
            'form' => $form,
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
