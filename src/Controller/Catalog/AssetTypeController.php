<?php

namespace App\Controller\Catalog;

use App\Entity\AssetType;
use App\Form\AssetKindType;
use App\Repository\AssetTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/asset-type')]
final class AssetTypeController extends AbstractController
{
    #[Route(name: 'app_astypes', methods: ['GET'])]
    public function index(AssetTypeRepository $assetTypeRepository): Response
    {
        return $this->render('catalog/asset_type/index.html.twig', [
            'asset_types' => $assetTypeRepository->findBy([], ['created_at' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_astype_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $assetType = new AssetType();
        $form = $this->createForm(AssetKindType::class, $assetType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $assetType->setCreatedBy($this->getUser());
            $entityManager->persist($assetType);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté un type d'asset : " . $assetType->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $assetType,
                    'row_path' => 'catalog/asset_type'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_astypes', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('catalog/asset_type/new.html.twig', [
            'item' => $assetType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_astype_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, AssetType $assetType, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AssetKindType::class, $assetType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié le type d'asset : " . $assetType->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $assetType,
                    'row_path' => 'catalog/asset_type'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_astypes', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('catalog/asset_type/edit.html.twig', [
            'item' => $assetType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_astype_delete', methods: ['POST'])]
    public function delete(Request $request, AssetType $assetType, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$assetType->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($assetType);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_astypes', [], Response::HTTP_SEE_OTHER);
    }
}
