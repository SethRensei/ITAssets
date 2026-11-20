<?php

namespace App\Controller\Asset;

use App\Entity\Asset;
use App\Entity\User;
use App\Form\AssetType;
use App\Repository\AssetRepository;
use App\Repository\StatusRepository;
use App\Security\ServiceScopeAccess;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/asset')]
final class AssetController extends AbstractController
{
    #[Route(name: 'app_assets', methods: ['GET'])]
    public function index(AssetRepository $assetRepository, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('asset/asset/index.html.twig', [
            'assets' => $serviceScopeAccess->hasGlobalAccess($user)
                ? $assetRepository->findBy([], ['created_at' => 'DESC'])
                : $assetRepository->findByCreatorService($user->getService()),
        ]);
    }

    #[Route('/synchronize-statuses', name: 'app_assets_synchronize_statuses', methods: ['POST'])]
    public function synchronizeStatuses(Request $request, AssetRepository $assetRepository, StatusRepository $statusRepository, EntityManagerInterface $entityManager, ServiceScopeAccess $serviceScopeAccess): Response
    {
        if (!$this->isCsrfTokenValid('synchronize_asset_statuses', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $assignedStatus = $statusRepository->findOneBy(['code' => 'ATR']);
        $availableStatus = $statusRepository->findOneBy(['code' => 'NATR']);
        if ($assignedStatus === null || $availableStatus === null) {
            throw $this->createNotFoundException('Les statuts ATR et NATR doivent exister.');
        }

        $assets = $serviceScopeAccess->hasGlobalAccess($user)
            ? $assetRepository->findAll()
            : $assetRepository->findByCreatorService($user->getService());
        foreach ($assets as $asset) {
            $latestAssignment = $asset->getAssignments()->first() ?: null;
            $asset->setStatus($latestAssignment !== null && $latestAssignment->getReturnedAt() === null ? $assignedStatus : $availableStatus);
        }

        $entityManager->flush();
        $this->addFlash('success', 'Les statuts des assets ont été synchronisés.');

        return $this->redirectToRoute('app_assets', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/new', name: 'app_asset_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $asset = new Asset();
        $form = $this->createForm(AssetType::class, $asset);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $asset->setCreatedBy($this->getUser());
            $entityManager->persist($asset);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté un asset : " . $asset->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $asset,
                    'row_path' => 'asset/asset'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_assets', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset/asset/new.html.twig', [
            'item' => $asset,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_asset_show', methods: ['GET'])]
    public function show(Asset $asset, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$serviceScopeAccess->canAccess($user, $asset)) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('asset/asset/show.html.twig', [
            'asset' => $asset,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_asset_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Asset $asset, EntityManagerInterface $entityManager, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$serviceScopeAccess->canAccess($user, $asset)) {
            throw $this->createAccessDeniedException();
        }

        if ($asset->getStatus()?->getCode() === 'ATR') {
            throw $this->createAccessDeniedException('Un asset attribué ne peut pas être modifié.');
        }

        $form = $this->createForm(AssetType::class, $asset);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié un asset : " . $asset->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $asset,
                    'row_path' => 'asset/asset'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_assets', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset/asset/edit.html.twig', [
            'item' => $asset,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_asset_delete', methods: ['POST'])]
    public function delete(Request $request, Asset $asset, EntityManagerInterface $entityManager, ServiceScopeAccess $serviceScopeAccess): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User || !$serviceScopeAccess->canAccess($user, $asset)) {
            throw $this->createAccessDeniedException();
        }

        if ($asset->getStatus()?->getCode() === 'ATR') {
            throw $this->createAccessDeniedException('Un asset attribué ne peut pas être supprimé.');
        }

        if ($this->isCsrfTokenValid('delete'.$asset->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($asset);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_assets', [], Response::HTTP_SEE_OTHER);
    }
}
