<?php

namespace App\Controller\Profile;

use App\Entity\ConnectedApps;
use App\Entity\User;
use App\Entity\UserAppAccess;
use App\Form\UserAppAccessType;
use App\Repository\UserAppAccessRepository;
use App\Repository\UserRepository;
use App\Service\MailerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/profile/connected-apps/{id}/access')]
#[IsGranted('ROLE_IT_ADMIN')]
final class UserAppAccessController extends AbstractController
{
    #[Route('', name: 'app_user_app_access', methods: ['GET', 'POST'])]
    public function manage(
        Request $request,
        ConnectedApps $application,
        UserRepository $userRepository,
        UserAppAccessRepository $accessRepository,
        EntityManagerInterface $entityManager,
        MailerService $mailer,
    ): Response {
        $grantableUsers = $userRepository->findGrantableUsers($application);
        
        $form = $this->createForm(UserAppAccessType::class, null, [
            'users' => $grantableUsers,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $authenticatedUser = $this->getUser();
            if (!$authenticatedUser instanceof User) {
                throw $this->createAccessDeniedException();
            }

            /** @var User[] $accounts */
            $accounts = $form->get('accounts')->getData();
            foreach ($accounts as $account) {
                if ($accessRepository->findOneByUserAndApplication($account, $application)) {
                    continue;
                }

                $access = new UserAppAccess();
                $access->setAccount($account);
                $access->setApplication($application);
                $access->setCreatedBy($authenticatedUser);
                $entityManager->persist($access);
                $entityManager->flush();

                try {
                    $mailer->sendApplicationAccessGranted($account, $application);
                    $access->setNotifSentAt(new \DateTimeImmutable());
                    $entityManager->flush();
                } catch (\Throwable $exception) {
                    $this->addFlash('error', 'Accès accordé, mais l’e-mail n’a pas pu être soumis.');
                }
            }

            $this->addFlash('success', 'Les accès ont été enregistrés.');

            return $this->redirectToRoute('app_connected_app_show', [
                'id' => $application->getId(),
            ], Response::HTTP_SEE_OTHER);
        }

        return $this->render('profile/connected_apps/_access_form.html.twig', [
            'application' => $application,
            'form' => $form,
            'hasGrantableUsers' => $grantableUsers !== [],
        ]);
    }
}
