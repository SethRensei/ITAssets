<?php

namespace App\Controller;

use App\Repository\AssetRepository;
use App\Service\DashboardService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class MainController extends AbstractController
{
   
    #[Route('/', name: 'home.app')]
    public function index(Request $request, DashboardService $service): Response
    {
        $year = $request->query->getInt('annee', (int) date('Y'));

        return $this->render('index1.html.twig', [
            'year' => $year,
            'data' => $service->getData($year),
        ]);
    }

    //  #[Route('/', name: 'home.app')]
    // public function index1(AssetRepository $assetRepository): Response
    // {
    //     $asset_stats = $assetRepository->countAssetsByStatus();
    //     $show_alert = $asset_stats['NATR'] <= 5;

    //     return $this->render('index1.html.twig', [
    //         'controller_name' => 'MainController',
    //         'stats' => $asset_stats,
    //         'show_alert' => $show_alert,
    //     ]);
    // }

}
