<?php

namespace App\Controller\Profile;

use App\Entity\Status;
use App\Form\StatusType;
use App\Repository\StatusRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/profile/status')]
final class StatusController extends AbstractController
{
    #[Route(name: 'app_pr_statuses', methods: ['GET'])]
    public function index(StatusRepository $statusRepository): Response
    {
        return $this->render('profile/status/index.html.twig', [
            'statuses' => $statusRepository->findBy([], ['created_at' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_pr_status_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $status = new Status();
        $form = $this->createForm(StatusType::class, $status);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($status);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté un statut : " . $status->getCode());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $status,
                    'row_path' => 'profile/status'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_pr_statuses', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/status/new.html.twig', [
            'item' => $status,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_pr_status_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Status $status, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(StatusType::class, $status);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié un statut : " . $status->getCode());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $status,
                    'row_path' => 'profile/status'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_pr_statuses', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/status/edit.html.twig', [
            'item' => $status,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_pr_status_delete', methods: ['POST'])]
    public function delete(Request $request, Status $status, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$status->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($status);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_pr_statuses', [], Response::HTTP_SEE_OTHER);
    }
}
