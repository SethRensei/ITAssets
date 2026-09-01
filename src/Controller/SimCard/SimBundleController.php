<?php

namespace App\Controller\SimCard;

use App\Entity\SimBundle;
use App\Form\SimBundleType;
use App\Repository\SimBundleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/sim-bundle')]
final class SimBundleController extends AbstractController
{
    #[Route(name: 'app_sim_bundles', methods: ['GET'])]
    public function index(SimBundleRepository $simBundleRepository): Response
    {
        return $this->render('sim_card/sim_bundle/index.html.twig', [
            'sim_bundles' => $simBundleRepository->findBy([], ['created_at' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_sim_bundle_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $simBundle = new SimBundle();
        $form = $this->createForm(SimBundleType::class, $simBundle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($simBundle);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté un type d'offre : " . $simBundle->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $simBundle,
                    'row_path' => 'sim_card/sim_bundle'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_sim_bundles', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/sim_bundle/new.html.twig', [
            'item' => $simBundle,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_sim_bundle_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, SimBundle $simBundle, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SimBundleType::class, $simBundle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié un type d'offre : " . $simBundle->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $simBundle,
                    'row_path' => 'sim_card/sim_bundle'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_sim_bundles', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/sim_bundle/edit.html.twig', [
            'item' => $simBundle,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_sim_bundle_delete', methods: ['POST'])]
    public function delete(Request $request, SimBundle $simBundle, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$simBundle->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($simBundle);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_sim_bundles', [], Response::HTTP_SEE_OTHER);
    }
}
