<?php

namespace App\Controller\Asset;

use App\Entity\Assignment;
use App\Entity\Asset;
use App\Enum\DeliveryMode;
use App\Form\AssignmentAssetType;
use App\Form\AssetAssignmentConfirmationType;
use App\Form\SimCardImportType;
use App\Repository\AssignmentRepository;
use App\Repository\StatusRepository;
use App\Service\AssignmentAssetImportService;
use App\Service\MailerService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Turbo\TurboBundle;

#[Route('/assignment/asset')]
final class AssignmentAssetController extends AbstractController
{
    #[Route(name: 'app_assign_assets', methods: ['GET'])]
    public function index(AssignmentRepository $assignmentRepository): Response
    {
        return $this->render('asset/assign/index.html.twig', [
            'assignments' => $assignmentRepository->findActiveAssetAssignments(),
        ]);
    }

    #[Route('/new', name: 'app_assign_asset_new', methods: ['GET', 'POST'])]
    public function new(Request $request,
    EntityManagerInterface $entityManager,
    AssignmentRepository $repository,
    StatusRepository $statusRepository,
    MailerService $mailer): Response
    {
        $assignment = new Assignment();
        $form = $this->createForm(AssignmentAssetType::class, $assignment, [
            'is_edit' => false,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $active_assign = $repository->findOneBy([
                'asset' => $assignment->getAsset(),
                'returned_at' => null
            ]);

            if($active_assign)
            {
                $form->get('asset')->addError(new FormError(
                        sprintf(
                            "Cet asset a déjà une attribution.",
                        )
                    ));
            }

            $assignment->setCreatedBy($this->getUser());            

            $asset = $assignment->getAsset();

            $status = $statusRepository->findOneBy(['code' => 'ATR']);

            if($asset) {
                $last_return = $repository->findLastReturnedAt($asset);
                if($last_return && $assignment->getAssignedAt() < $last_return)
                {
                    $form->get('assigned_at')->addError(new FormError(
                        sprintf(
                            "Cet asset a été restitué pour la dernière fois le %s. \nLa nouvelle attribution ne pas être antérieure.",
                            $last_return->format('d/m/Y')
                        )
                    ));
                }
            }

            $asset->setStatus($status);

            if($assignment->getDeliveryMode() == DeliveryMode::SHIPPING)
            {
                $token = bin2hex(random_bytes(32));
                $assignment->setValidToken($token)
                    ->setTokenExpireAt(new \DateTimeImmutable('+7 days'))
                    ->setIsConfirmed(false);
            }

            $entityManager->persist($assignment);
            $entityManager->persist($asset);
            $entityManager->flush();

            if($assignment->getDeliveryMode() == DeliveryMode::SHIPPING && $assignment->getValidToken())
                $mailer->sendAssignmentNotification($assignment);

            $this->addFlash('success', "Nouvelle affection effectuée avec succès");

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $assignment,
                    'row_path' => 'asset/assign'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_assign_assets', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset/assign/new.html.twig', [
            'item' => $assignment,
            'form' => $form,
        ]);
    }

    #[Route('/import', name: 'app_assign_asset_import', methods: ['GET', 'POST'])]
    public function import(Request $request, AssignmentAssetImportService $importService): Response
    {
        $form = $this->createForm(SimCardImportType::class); // ou une copie AssignmentImportType
        $form->handleRequest($request);

        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();

            try {
                $result = $importService->importFromFile($file->getPathname(), $this->getUser());
            } catch (\Throwable $e) {
                $this->addFlash('danger', 'Import annulé : ' . $e->getMessage());
                return $this->redirectToRoute('app_assign_asset_import', [], Response::HTTP_SEE_OTHER);
            }

            $summary = sprintf(
                '%d attribution(s) ajoutée(s), %d ligne(s) ignorée(s), %d ligne(s) rejetée(s).',
                $result->inserted,
                $result->skipped,
                $result->invalid
            );

            if (!$result->errors) {
                $this->addFlash('success', $summary);
                return $this->redirectToRoute('app_assign_assets', [], Response::HTTP_SEE_OTHER); // ta route de liste
            }

            // Avec des erreurs on réaffiche la page pour montrer le détail (422 requis par Turbo)
            $this->addFlash('warning', $summary);
            return $this->render(
                'asset/assign/import.html.twig',
                ['form' => $form, 'result' => $result],
                new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY)
            );
        }

        return $this->render('asset/assign/import.html.twig', ['form' => $form, 'result' => $result]);
    }

    #[Route('/confirm/{token}', name: 'app_assign_asset_confirm', methods: ['GET'])]
    public function confirm(string $token, AssignmentRepository $repo): Response
    {
        $assignment = $repo->findOneBy(["valid_token" => $token]);

        if (!$assignment)
            throw $this->createNotFoundException();

        if ($assignment->getTokenExpireAt() && $assignment->getTokenExpireAt() < new \DateTimeImmutable())
            throw $this->createAccessDeniedException('Le lien a expiré');

        $form = $this->createForm(AssetAssignmentConfirmationType::class);

        return $this->render("asset/assign/confirm.html.twig", [
            'assignment' => $assignment,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/validate/{token}', name: 'app_assign_asset_validated', methods: ['POST'])]
    public function validatedAssignment(
        Request $request,
        string $token,
        AssignmentRepository $repo,
        StatusRepository $statusRepository,
        EntityManagerInterface $em
    )
    {
        $assignment = $repo->findOneBy(["valid_token" => $token]);

        if (!$assignment)
            throw $this->createNotFoundException();

        // Vérification du CSRF pour éviter qu'un tiers ne valide à la place du bénéficiaire
        if (!$this->isCsrfTokenValid('confirm_assignment_' . $assignment->getId(),
                $request->request->get('_token')
            )
        )
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');

        if ($assignment->getTokenExpireAt() && $assignment->getTokenExpireAt() < new \DateTimeImmutable())
            throw $this->createAccessDeniedException('Le lien a expiré');

        if ($assignment->getConfirmedAt() !== null) {
            $this->addFlash('info', 'Cet équipement a déjà été confirmé');

            return $this->redirectToRoute('app_assign_asset_confirm', [
                'token' => $token
            ]);
        }

        $signature = $request->files->get('signature');

        if ($signature) {
            $filename = uniqid() . '_sign.' . $signature->guessExtension();

            $signature->move($this->getParameter('signature_directory'), $filename);

            $assignment->setRecipientSignature($filename);
        }

        $assignment->setIsConfirmed(true)
            ->setConfirmedAt(new \DateTimeImmutable())
            ->setValidToken(null)
            ->setTokenExpireAt(null);

        $em->flush();

        $this->addFlash('success', 'Merci. La réception de votre équipement a été confirmée.');

        return $this->redirectToRoute('app_assign_asset_confirmed');
    }

    #[Route('/confirmed', name: 'app_assign_asset_confirmed')]
    public function confirmed(): Response
    {
        return $this->render('asset/assign/confirmed.html.twig');
    }

    #[Route('/{id}', name: 'app_assign_asset_show', methods: ['GET'])]
    public function show(Assignment $assignment): Response
    {
        return $this->render('asset/assign/show.html.twig', [
            'assignment' => $assignment,
        ]);
    }

    #[Route('/history/{id}', name: 'app_assign_asset_history', methods: ['GET'])]
    public function history(Asset $asset, AssignmentRepository $assignmentRepository): Response
    {
        return $this->render('asset/assign/history.html.twig', [
            'asset' => $asset,
            'assignments' => $assignmentRepository->findAssetAssignmentHistory($asset),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_assign_asset_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request,
        Assignment $assignment,
        EntityManagerInterface $entityManager,
        StatusRepository $statusRepository
    ): Response
    {
        $form = $this->createForm(AssignmentAssetType::class, $assignment, [
            'is_edit' => true,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($assignment->getReturnedAt() !== null && $assignment->getAsset() !== null) {
                $status = $statusRepository->findOneBy(['code' => 'NATR']);
                if ($status === null) {
                    throw $this->createNotFoundException("Le statut NATR (non attribué) est introuvable.");
                }

                $assignment->getAsset()->setStatus($status);
            }

            $entityManager->flush();

            $this->addFlash('success', "Assignation modifiée avec succès");

            if ($request->getPreferredFormat() === TurboBundle::STREAM_FORMAT) {
                $response = $this->render('_partial/_create_update.stream.html.twig', [
                    'item' => $assignment,
                    'row_path' => 'asset/assign'
                ]);
                $response->headers->set('Content-Type', 'text/vnd.turbo-stream.html');

                return $response;
            }

            return $this->redirectToRoute('app_assign_assets', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('asset/assign/edit.html.twig', [
            'item' => $assignment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_assign_asset_delete', methods: ['POST'])]
    public function delete(Request $request, Assignment $assignment, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$assignment->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($assignment);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_assign_assets', [], Response::HTTP_SEE_OTHER);
    }
}
