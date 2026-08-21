<?php

namespace App\Controller\SimCard;

use App\Entity\OfferType;
use App\Form\OfferTypeType;
use App\Repository\OfferTypeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/sim-card/offer-type')]
final class OfferTypeController extends AbstractController
{
    #[Route(name: 'app_oftypes', methods: ['GET'])]
    public function index(OfferTypeRepository $offerTypeRepository): Response
    {
        return $this->render('sim_card/offer_type/index.html.twig', [
            'offer_types' => $offerTypeRepository->findBy([], ['created_at' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_oftype_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $offerType = new OfferType();
        $form = $this->createForm(OfferTypeType::class, $offerType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $offerType->setCreatedBy($this->getUser());
            $entityManager->persist($offerType);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté un type d'offre : " . $offerType->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $offerType,
                    'row_path' => 'sim_card/offer_type'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_oftypes', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/offer_type/new.html.twig', [
            'item' => $offerType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_oftype_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, OfferType $offerType, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(OfferTypeType::class, $offerType);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié un type d'offre : " . $offerType->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $offerType,
                    'row_path' => 'sim_card/offer_type'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_oftypes', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('sim_card/offer_type/edit.html.twig', [
            'item' => $offerType,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_oftype_delete', methods: ['POST'])]
    public function delete(Request $request, OfferType $offerType, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$offerType->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($offerType);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_oftypes', [], Response::HTTP_SEE_OTHER);
    }
}
