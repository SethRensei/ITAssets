<?php

namespace App\Controller;

use App\Repository\AssetRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MainController extends AbstractController
{
    #[Route('/', name: 'home.app')]
    public function index(AssetRepository $assetRepository): Response
    {
        $asset_stats = $assetRepository->countAssetsByStatus();
        $show_alert = $asset_stats['NATR'] <= 5;

        return $this->render('index.html.twig', [
            'controller_name' => 'MainController',
            'stats' => $asset_stats,
            'show_alert' => $show_alert,
        ]);
    }
}
