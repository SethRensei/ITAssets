<?php

namespace App\Controller\SimCard;

use App\Entity\Package;
use App\Form\PackageType;
use App\Repository\PackageRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/sim-card/package')]
final class PackageController extends AbstractController
{
    #[Route(name: 'app_packages', methods: ['GET'])]
    public function index(PackageRepository $packageRepository): Response
    {
        return $this->render('sim_card/package/index.html.twig', [
            'packages' => $packageRepository->findBy([], ['created_at' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_package_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $package = new Package();
        $form = $this->createForm(PackageType::class, $package);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $package->setCreatedBy($this->getUser())
                ->setIsActive(true);
            $entityManager->persist($package);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté un package : " . $package->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $package,
                    'row_path' => 'sim_card/package'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_packages', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/package/new.html.twig', [
            'item' => $package,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_package_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Package $package, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(PackageType::class, $package);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié un package : " . $package->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $package,
                    'row_path' => 'sim_card/package'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_packages', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/package/edit.html.twig', [
            'item' => $package,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_package_delete', methods: ['POST'])]
    public function delete(Request $request, Package $package, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$package->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($package);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_packages', [], Response::HTTP_SEE_OTHER);
    }
}
