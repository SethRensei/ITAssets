<?php

namespace App\Controller\Catalog;

use App\Entity\Model;
use App\Form\ModelType;
use App\Repository\ModelRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/model')]
final class ModelController extends AbstractController
{
    #[Route(name: 'app_models', methods: ['GET'])]
    public function index(ModelRepository $modelRepository): Response
    {
        return $this->render('catalog/model/index.html.twig', [
            'models' => $modelRepository->findBy([], ['created_at' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_model_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $model = new Model();
        $form = $this->createForm(ModelType::class, $model);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $model->setCreatedBy($this->getUser());
            $entityManager->persist($model);
            $entityManager->flush();

            $this->addFlash('success', "Vous avez ajouté un modèle : " . $model->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $model,
                    'row_path' => 'catalog/model'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_models', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('catalog/model/new.html.twig', [
            'item' => $model,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_model_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Model $model, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(ModelType::class, $model);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', "Vous avez modifié le modèle : " . $model->getName());

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $model,
                    'row_path' => 'catalog/model'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_models', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('catalog/model/edit.html.twig', [
            'item' => $model,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_model_delete', methods: ['POST'])]
    public function delete(Request $request, Model $model, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$model->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($model);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_models', [], Response::HTTP_SEE_OTHER);
    }
}
