<?php

namespace App\Controller\Api;

use App\Service\DepartmentProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/departments')]
final class DepartmentApiController extends AbstractController
{
    #[Route('', name: 'api_departments_index', methods: ['GET'])]
    public function index(
        DepartmentProvider $departmentProvider
    ): JsonResponse {
        $departments = $departmentProvider->getDepartments();

        return $this->json($departments);
    }
}