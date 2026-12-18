<?php

namespace App\Controller\Profile;

use App\Entity\ConnectedApps;
use App\Entity\User;
use App\Form\ConnectedAppsType;
use App\Repository\ConnectedAppsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/profile/connected-apps')]
#[IsGranted('ROLE_IT_ADMIN')]
final class ConnectedAppsController extends AbstractController
{
    #[Route(name: 'app_connected_apps', methods: ['GET'])]
    public function index(ConnectedAppsRepository $repository): Response
    {
        return $this->render('profile/connected_apps/index.html.twig', [
            'applications' => $repository->findAllWithUsers(),
        ]);
    }

    #[Route('/new', name: 'app_connected_app_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $application = new ConnectedApps();
        $form = $this->createForm(ConnectedAppsType::class, $application);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $authenticatedUser = $this->getUser();
            if (!$authenticatedUser instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $application->setCreatedBy($authenticatedUser);
            $entityManager->persist($application);
            $entityManager->flush();
            $this->addFlash('success', 'Vous avez ajouté l’application « '.$application->getName().' ».');

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $application,
                    'row_path' => 'profile/connected_apps',
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_connected_apps', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/connected_apps/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_connected_app_show', methods: ['GET'])]
    public function show(ConnectedApps $application): Response
    {
        return $this->render('profile/connected_apps/show.html.twig', [
            'application' => $application,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_connected_app_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, ConnectedApps $application, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ConnectedAppsType::class, $application);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Vous avez modifié l’application « '.$application->getName().' ».');

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $application,
                    'row_path' => 'profile/connected_apps',
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_connected_apps', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/connected_apps/edit.html.twig', [
            'application' => $application,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/toggle', name: 'app_connected_app_toggle', methods: ['POST'])]
    public function toggle(Request $request, ConnectedApps $application, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('toggle-connected-app-'.$application->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $application->setIsActive(!$application->isActive());
        $entityManager->flush();
        $this->addFlash('success', 'Le statut de l’application a été mis à jour.');

        return $this->redirectToRoute('app_connected_apps', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/delete', name: 'app_connected_app_delete', methods: ['POST'])]
    public function delete(Request $request, ConnectedApps $application, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete-connected-app-'.$application->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if (!$application->getUserAppAccesses()->isEmpty()) {
            $this->addFlash('error', 'Cette application ne peut pas être supprimée tant que des accès sont attribués.');

            return $this->redirectToRoute('app_connected_apps', [], Response::HTTP_SEE_OTHER);
        }

        $entityManager->remove($application);
        $entityManager->flush();
        $this->addFlash('success', 'L’application a été supprimée.');

        return $this->redirectToRoute('app_connected_apps', [], Response::HTTP_SEE_OTHER);
    }
}
