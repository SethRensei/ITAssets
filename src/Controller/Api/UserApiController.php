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

    /**
     * GET /api/users
     */
    #[Route('', name: 'api_users_index', methods: ['GET'])]
    public function index(): JsonResponse
    {
        $users = $this->userRepository->findAll();

        return $this->json(
            $users,
            Response::HTTP_OK,
            [],
            ['groups' => ['user:read']]
        );
    }

    /**
     * GET /api/users/{id}
     */
    #[Route('/{id}', name: 'api_users_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $user = $this->userRepository->find($id);

        if (!$user) {
            return $this->json(
                ['message' => 'Utilisateur introuvable.'],
                Response::HTTP_NOT_FOUND
            );
        }

        return $this->json(
            $user,
            Response::HTTP_OK,
            [],
            ['groups' => ['user:read']]
        );
    }
    #[Route('/current', name: 'api_users_current', methods: ['GET'])]
    public function current(): JsonResponse
    {
        $user = $this->getUser();

        if (!$user) {
        return $this->json(
            ['message' => 'Utilisateur non authentifié.'],
            Response::HTTP_UNAUTHORIZED
        );
    }

        return $this->json(
        $user,
        Response::HTTP_OK,
        [],
        ['groups' => ['user:read']]
    );
}

    /**
     * POST /api/users
     */
    #[Route('', name: 'api_users_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(
                ['message' => 'JSON invalide.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $username = trim((string) ($data['username'] ?? ''));
        $fullname = trim((string) ($data['fullname'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($username === '') {
            return $this->json(
                ["message" => "L'identifiant est obligatoire."],
                Response::HTTP_BAD_REQUEST
            );
        }

        if ($fullname === '') {
            return $this->json(
                ['message' => 'Le nom complet est obligatoire.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        if ($password === '') {
            return $this->json(
                ['message' => 'Le mot de passe est obligatoire.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        $existingUser = $this->userRepository->findOneBy([
            'username' => $username,
        ]);

        if ($existingUser) {
            return $this->json(
                ['message' => "L'utilisateur existe déjà."],
                Response::HTTP_CONFLICT
            );
        }

        $user = new User();

        $user->setUsername($username);
        $user->setFullname($fullname);

        if (array_key_exists('tag', $data)) {
            $user->setTag(
                $data['tag'] !== null
                    ? trim((string) $data['tag'])
                    : null
            );
        }

        $user->setStatus(
            array_key_exists('status', $data)
                ? (bool) $data['status']
                : true
        );

        if (array_key_exists('roles', $data)) {
            if (!is_array($data['roles'])) {
                return $this->json(
                    ['message' => 'Les rôles doivent être un tableau.'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $roles = array_values(
                array_unique(
                    array_filter(
                        array_map(
                            fn ($role) => is_string($role)
                                ? trim($role)
                                : '',
                            $data['roles']
                        )
                    )
                )
            );

            $user->setRoles($roles);
        }

        $hashedPassword = $this->passwordHasher->hashPassword(
            $user,
            $password
        );

        $user->setPassword($hashedPassword);

        if (
            array_key_exists('serviceId', $data) &&
            $data['serviceId'] !== null
        ) {
            $service = $this->serviceRepository->find(
                (int) $data['serviceId']
            );

            if (!$service) {
                return $this->json(
                    ['message' => 'Service introuvable.'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $user->setService($service);
        }

        $errors = $this->validator->validate($user);

        if (count($errors) > 0) {
            return $this->json(
                [
                    'message' => 'Validation échouée.',
                    'errors' => $this->formatValidationErrors($errors),
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $this->json(
            $user,
            Response::HTTP_CREATED,
            [],
            ['groups' => ['user:read']]
        );
    }

    /**
     * PUT /api/users/{id}
     */
    #[Route('/{id}', name: 'api_users_update', methods: ['PUT'])]
    public function update(
        int $id,
        Request $request
    ): JsonResponse {
        $user = $this->userRepository->find($id);

        if (!$user) {
            return $this->json(
                ['message' => 'Utilisateur introuvable.'],
                Response::HTTP_NOT_FOUND
            );
        }

        $data = json_decode($request->getContent(), true);

        if (!is_array($data)) {
            return $this->json(
                ['message' => 'JSON invalide.'],
                Response::HTTP_BAD_REQUEST
            );
        }

        if (array_key_exists('username', $data)) {
            $username = trim((string) $data['username']);

            if ($username === '') {
                return $this->json(
                    ["message" => "L'identifiant est obligatoire."],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $existingUser = $this->userRepository->findOneBy([
                'username' => $username,
            ]);

            if (
                $existingUser &&
                $existingUser->getId() !== $user->getId()
            ) {
                return $this->json(
                    ["message" => "L'utilisateur existe déjà."],
                    Response::HTTP_CONFLICT
                );
            }

            $user->setUsername($username);
        }

        if (array_key_exists('fullname', $data)) {
            $fullname = trim((string) $data['fullname']);

            if ($fullname === '') {
                return $this->json(
                    ['message' => 'Le nom complet est obligatoire.'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $user->setFullname($fullname);
        }

        if (array_key_exists('tag', $data)) {
            $user->setTag(
                $data['tag'] !== null
                    ? trim((string) $data['tag'])
                    : null
            );
        }

        if (array_key_exists('status', $data)) {
            $user->setStatus((bool) $data['status']);
        }

        if (array_key_exists('roles', $data)) {
            if (!is_array($data['roles'])) {
                return $this->json(
                    ['message' => 'Les rôles doivent être un tableau.'],
                    Response::HTTP_BAD_REQUEST
                );
            }

            $roles = array_values(
                array_unique(
                    array_filter(
                        array_map(
                            fn ($role) => is_string($role)
                                ? trim($role)
                                : '',
                            $data['roles']
                        )
                    )
                )
            );

            $user->setRoles($roles);
        }

        if (
            array_key_exists('password', $data) &&
            trim((string) $data['password']) !== ''
        ) {
            $hashedPassword = $this->passwordHasher->hashPassword(
                $user,
                (string) $data['password']
            );

            $user->setPassword($hashedPassword);
        }

        if (array_key_exists('serviceId', $data)) {
            if ($data['serviceId'] === null) {
                $user->setService(null);
            } else {
                $service = $this->serviceRepository->find(
                    (int) $data['serviceId']
                );

                if (!$service) {
                    return $this->json(
                        ['message' => 'Service introuvable.'],
                        Response::HTTP_BAD_REQUEST
                    );
                }

                $user->setService($service);
            }
        }

        $user->setUpdatedAt(new \DateTimeImmutable());

        $errors = $this->validator->validate($user);

        if (count($errors) > 0) {
            return $this->json(
                [
                    'message' => 'Validation échouée.',
                    'errors' => $this->formatValidationErrors($errors),
                ],
                Response::HTTP_UNPROCESSABLE_ENTITY
            );
        }

        $this->entityManager->flush();

        return $this->json(
            $user,
            Response::HTTP_OK,
            [],
            ['groups' => ['user:read']]
        );
    }

    /**
     * DELETE /api/users/{id}
     */
    #[Route('/{id}', name: 'api_users_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $user = $this->userRepository->find($id);

        if (!$user) {
            return $this->json(
                ['message' => 'Utilisateur introuvable.'],
                Response::HTTP_NOT_FOUND
            );
        }

        $this->entityManager->remove($user);
        $this->entityManager->flush();

        return $this->json([
            'message' => 'Utilisateur supprimé avec succès.',
        ]);
    }

    private function formatValidationErrors(
        \Symfony\Component\Validator\ConstraintViolationListInterface $errors
    ): array {
        $formatted = [];

        foreach ($errors as $error) {
            $formatted[] = [
                'field' => $error->getPropertyPath(),
                'message' => $error->getMessage(),
            ];
        }

        return $formatted;
    }
}