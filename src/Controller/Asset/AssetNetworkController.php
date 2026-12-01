<?php

namespace App\Controller\Asset;

use App\Entity\AssetNetwork;
use App\Form\AssetNetworkType;
use App\Repository\AssetNetworkRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/asset/network')]
final class AssetNetworkController extends AbstractController
{
    #[Route(name: 'app_asset_network_index', methods: ['GET'])]
    public function index(AssetNetworkRepository $assetNetworkRepository): Response
    {
        return $this->render('asset_network/index.html.twig', [
            'asset_networks' => $assetNetworkRepository->findAll(),
        ]);
    }

    #[Route('/new', name: 'app_asset_network_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $assetNetwork = new AssetNetwork();
        $form = $this->createForm(AssetNetworkType::class, $assetNetwork);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($assetNetwork);
            $entityManager->flush();

            return $this->redirectToRoute('app_asset_network_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset_network/new.html.twig', [
            'asset_network' => $assetNetwork,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_asset_network_show', methods: ['GET'])]
    public function show(AssetNetwork $assetNetwork): Response
    {
        return $this->render('asset_network/show.html.twig', [
            'asset_network' => $assetNetwork,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_asset_network_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, AssetNetwork $assetNetwork, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AssetNetworkType::class, $assetNetwork);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_asset_network_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset_network/edit.html.twig', [
            'asset_network' => $assetNetwork,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_asset_network_delete', methods: ['POST'])]
    public function delete(Request $request, AssetNetwork $assetNetwork, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$assetNetwork->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($assetNetwork);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_asset_network_index', [], Response::HTTP_SEE_OTHER);
    }
}
