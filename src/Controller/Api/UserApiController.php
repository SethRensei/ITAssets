<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Repository\ServiceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/api/users')]
class UserApiController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserRepository $userRepository,
        private ServiceRepository $serviceRepository,
        private UserPasswordHasherInterface $passwordHasher,
        private ValidatorInterface $validator,
        private SerializerInterface $serializer,
    ) {
    }


    #[Route('/current', name: 'api_users_current', methods: ['GET'])]
    public function current(): JsonResponse
    {
        $user = $this->getUser();

        // Utilisateur local de test
        if (!$user) {
            $user = new User();
            $user->setUsername('benie');
            $user->setFullname('Ngoko Bienvenue Benie');
            $user->setRoles(['ROLE_ADMIN']);
            $user->setStatus(true);
        }

        return $this->json(
            $user,
            Response::HTTP_OK,
            [],
            ['groups' => ['user:read']]
        );
    }

    // /**
    //  * GET /api/users/{id}
    //  */
    // #[Route('/current', name: 'api_users_current', methods: ['GET'])]
    // public function current(): JsonResponse
    // {
    //     $user = $this->getUser();

    //     if (!$user) {
    //         return $this->json(
    //             ['message' => 'Utilisateur non authentifié.'],
    //             Response::HTTP_UNAUTHORIZED
    //         );
    //     }

    //         return $this->json(
    //         $user,
    //         Response::HTTP_OK,
    //         [],
    //         ['groups' => ['user:read']]
    //     );
    // }

}