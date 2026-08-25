<?php

namespace App\Controller\Asset;

use App\Entity\Assignment;
use App\Form\AssignmentAssetType;
use App\Repository\AssignmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/assignment/asset')]
final class AssignmentAssetController extends AbstractController
{
    #[Route(name: 'app_assign_assets', methods: ['GET'])]
    public function index(AssignmentRepository $assignmentRepository): Response
    {
        return $this->render('asset/assign/index.html.twig', [
            'assignments' => $assignmentRepository->findActiveAssetAssignments(),
        ]);
    }

    #[Route('/new', name: 'app_assign_asset_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $assignment = new Assignment();
        $form = $this->createForm(AssignmentAssetType::class, $assignment, [
            'is_edit' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $assignment->setCreatedBy($this->getUser());
            $entityManager->persist($assignment);
            $entityManager->flush();

            $this->addFlash('success', "Nouvelle affection effectuée avec succès");

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $assignment,
                    'row_path' => 'asset/assign'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_assign_assets', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset/assign/new.html.twig', [
            'item' => $assignment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_assign_asset_show', methods: ['GET'])]
    public function show(Assignment $assignment): Response
    {
        return $this->render('asset/assign/show.html.twig', [
            'assignment' => $assignment,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_assign_asset_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Assignment $assignment, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AssignmentAssetType::class, $assignment, [
            'is_edit' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Assignation modifiée avec succès");

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $assignment,
                    'row_path' => 'asset/assign'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_assign_assets', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset/assign/edit.html.twig', [
            'item' => $assignment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_assign_asset_delete', methods: ['POST'])]
    public function delete(Request $request, Assignment $assignment, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$assignment->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($assignment);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_assign_assets', [], Response::HTTP_SEE_OTHER);
    }
}
