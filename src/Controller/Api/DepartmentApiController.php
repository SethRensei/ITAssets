<?php

namespace App\Controller\Api;

use App\Repository\ExternalRepository;
use App\Service\DepartmentProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Uid\Uuid;

#[Route('/api/departments')]
final class DepartmentApiController extends AbstractController
{
    #[Route('', methods: ['GET'])]
    public function index(
        Request $request,
        ExternalRepository $externalRepository,
        SerializerInterface $serializer
    ): JsonResponse {
 
        $requestId = Uuid::v4()->toRfc4122();
 
        try {
            $departments = $externalRepository->getdepartments();
 
            $json = $serializer->serialize(
                $departments,
                'json',
                ['groups' => ['depart:read']]
            );
 
            return new JsonResponse(
                $json,
                JsonResponse::HTTP_OK,
                [
                    'x-request-id' => $requestId
                ],
                true
            );
 
        } catch (\Exception $e) {
 
            return $this->json(
                [
                    'error' => $e->getMessage(),
                    'code' => 'departments_FETCH_ERROR',
                    'request_id' => $requestId
                ],
                JsonResponse::HTTP_INTERNAL_SERVER_ERROR,
                [
                    'x-request-id' => $requestId
                ]
            );
        }
    }


    #[Route('/{id}', methods: ['GET'])]
    public function show(
        int $id,
        departmentProvider $provider
    ): JsonResponse {

        $department = $provider->findById($id);

        if (!$department) {

            return $this->json([
                'error' => 'department not found',
                'code' => 404,
            ], 404);
        }

        return $this->json([
            'data' => $department
        ]);
    }
}