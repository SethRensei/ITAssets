<?php

namespace App\Controller\Api;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route('/api/users')]
final class UserApiController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $rep,
        private readonly NormalizerInterface $normalizer,
    ) {
    }

    #[Route('', name: 'api_users_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $users = $this->rep->findAll();

        return new JsonResponse([
            'data' => $this->normalizer->normalize(
                $users,
                null,
                [
                    'groups' => ['user:read'],
                ]
            ),
        ]);
    }

    #[Route('/me', name: 'api_me', methods: ['GET'])]
    public function me(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
            return new JsonResponse([
                'message' => 'Not authenticated',
            ], JsonResponse::HTTP_UNAUTHORIZED);
        }

        return new JsonResponse([
            'data' => $this->normalizer->normalize(
                $user,
                null,
                [
                    'groups' => ['user:read'],
                ]
            ),
        ]);
    }

    #[Route('/{id}', name: 'api_users_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $user = $this->rep->find($id);

        if (!$user) {
            return new JsonResponse([
                'message' => 'User not found',
            ], JsonResponse::HTTP_NOT_FOUND);
        }

        return new JsonResponse([
            'data' => $this->normalizer->normalize(
                $user,
                null,
                [
                    'groups' => ['user:read'],
                ]
            ),
        ]);
    }
}
