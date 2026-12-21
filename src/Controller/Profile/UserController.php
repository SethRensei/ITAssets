<?php

namespace App\Controller\Profile;

use App\Entity\ConnectedApps;
use App\Entity\User;
use App\Entity\UserAppAccess;
use App\Form\UserType;
use App\Repository\UserRepository;
use App\Service\MailerService;
use App\Service\PasswordGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/profile/user')]
#[IsGranted('ROLE_IT_ADMIN')]
final class UserController extends AbstractController
{
    #[Route(name: 'app_users', methods: ['GET'])]
    public function index(UserRepository $userRepository): Response
    {
        return $this->render('profile/user/index.html.twig', [
            'users' => $userRepository->findAllWithAssignedRoles(),
        ]);
    }

    #[Route('/new', name: 'app_user_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $userPasswordHasher,
        PasswordGenerator $passwordGenerator,
        MailerService $mailer,
        string $appMail,
    ): Response {
        $user = new User();
        $form = $this->createForm(UserType::class, $user, [
            'is_edit' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $plainPassword = $passwordGenerator->generate();
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));
            $user->setDefaultPassword(true);

            $authenticatedUser = $this->getUser();
            if (!$authenticatedUser instanceof User) {
                throw $this->createAccessDeniedException();
            }

            /** @var list<ConnectedApps> $applications */
            $applications = $form->get('applications')->getData();
            foreach ($applications as $application) {
                $access = new UserAppAccess();
                $access->setAccount($user);
                $access->setApplication($application);
                $access->setCreatedBy($authenticatedUser);
                $entityManager->persist($access);
            }

            $email = (new TemplatedEmail())
                ->from($appMail)
                ->to($user->getEmail())
                ->subject('Création de votre compte sur l\'application IT Assets')
                ->htmlTemplate('emails/user_account_created.html.twig')
                ->context([
                    'user' => $user,
                    'plainPassword' => $plainPassword,
                    'applications' => $applications,
                ]);

            $entityManager->persist($user);
            $entityManager->flush();
            $mailer->send($email);

            $this->addFlash('success', "Vous avez ajouté un utilisateur : " . $user->getUsername());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $user,
                    'row_path' => 'profile/user'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_users', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/user/new.html.twig', [
            'item' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_user_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(UserType::class, $user, [
            'is_edit' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié l'utilisateur : " . $user->getUsername());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $user,
                    'row_path' => 'profile/user'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_users', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/user/edit.html.twig', [
            'item' => $user,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_user_delete', methods: ['POST'])]
    public function delete(Request $request, User $user, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$user->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($user);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_users', [], Response::HTTP_SEE_OTHER);
    }
}
