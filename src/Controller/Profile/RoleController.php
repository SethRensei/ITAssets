<?php

namespace App\Controller\Profile;

use App\Entity\Role;
use App\Form\RoleType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/profile/role')]
#[IsGranted('ROLE_IT_ADMIN')]
final class RoleController extends AbstractController
{
    #[Route(name: 'app_roles', methods: ['GET'])]
    public function index(EntityManagerInterface $entityManager): Response
    {
        return $this->render('profile/role/index.html.twig', [
            'roles' => $entityManager->getRepository(Role::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/{id}/users', name: 'app_role_users', methods: ['GET'])]
    public function users(Role $role): Response
    {
        return $this->render('profile/role/users.html.twig', [
            'role' => $role,
        ]);
    }

    #[Route('/new', name: 'app_role_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $role = new Role();
        $form = $this->createForm(RoleType::class, $role);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($role);
            $entityManager->flush();

            $this->addFlash('success', 'Le rôle « '.$role->getLabel().' » a été créé.');

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $role,
                    'row_path' => 'profile/role'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_roles', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/role/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_role_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Role $role, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(RoleType::class, $role, [
            'is_edit' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Le rôle « '.$role->getLabel().' » a été modifié.');

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $role,
                    'row_path' => 'profile/role'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_roles', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/role/edit.html.twig', [
            'item' => $role,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_role_delete', methods: ['POST'])]
    public function delete(Request $request, Role $role, EntityManagerInterface $entityManager): Response
    {
        if (!$this->isCsrfTokenValid('delete-role-'.$role->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        if ($role->getUsers()->count() > 0) {
            $this->addFlash('error', 'Ce rôle ne peut pas être supprimé car il est attribué à des utilisateurs.');

            return $this->redirectToRoute('app_roles', [], Response::HTTP_SEE_OTHER);
        }

        $entityManager->remove($role);
        $entityManager->flush();

        $this->addFlash('success', 'Le rôle a été supprimé.');

        return $this->redirectToRoute('app_roles', [], Response::HTTP_SEE_OTHER);
    }
}
