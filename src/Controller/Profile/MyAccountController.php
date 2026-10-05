<?php

namespace App\Controller\Profile;

use App\DTO\MyAccountData;
use App\Entity\User;
use App\Form\MyAccountType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

#[Route('/my-account')]
final class MyAccountController extends AbstractController
{
    #[Route('', name: 'app_my_account', methods: ['GET', 'POST'])]
    public function index(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $userPasswordHasher,
        TokenStorageInterface $tokenStorage,
    ): Response {
        $user = $this->getUser();

        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $data = new MyAccountData($user->getFullname() ?? '');
        $form = $this->createForm(MyAccountType::class, $data, [
            'password_change_required' => $user->isDefaultPassword(),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $passwordChanged = $data->getPlainPassword() !== null && $data->getPlainPassword() !== '';
            if ($passwordChanged) {
                if (!$userPasswordHasher->isPasswordValid($user, (string) $data->getCurrentPassword())) {
                    $form->get('currentPassword')->addError(new \Symfony\Component\Form\FormError('Votre mot de passe actuel est incorrect.'));

                    return $this->render('profile/user/my_account.html.twig', [
                        'user' => $user,
                        'form' => $form,
                    ]);
                }

                $user->setPassword($userPasswordHasher->hashPassword($user, $data->getPlainPassword()));
                $user->setDefaultPassword(false);
            }

            $user->setFullname($data->getFullname());
            $entityManager->flush();

            if ($passwordChanged) {
                $tokenStorage->setToken(null);
                $request->getSession()->invalidate();
                $this->addFlash('success', 'Votre mot de passe a été modifié. Veuillez vous reconnecter.');

                return $this->redirectToRoute('app_login');
            }

            $this->addFlash('success', 'Vos informations ont été mises à jour.');

            return $this->redirectToRoute('app_my_account');
        }

        return $this->render('profile/user/my_account.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }
}
