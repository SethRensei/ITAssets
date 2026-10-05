<?php

namespace App\Controller\SimCard;

use App\Enum\ReconciliationStatus;
use App\Exception\InvoiceImportAlreadyExistsException;
use App\Form\InvoiceImportType;
use App\Repository\MonthlyUsageRepository;
use App\Repository\SimCardRepository;
use App\Service\InvoiceImportService;
use App\Service\UsageReportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/monthly-usage')]
final class MonthlyUsageController extends AbstractController
{
    #[Route(name: 'app_monthly_uses', methods: ['GET'])]
    public function index(Request $request, MonthlyUsageRepository $monthlyUsageRepository): Response
    { 
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 5000;

        $total = $monthlyUsageRepository->countAll();
        return $this->render('sim_card/monthly_usage/index.html.twig', [
            'monthly_usages' => $monthlyUsageRepository->findAllPaginatedDesc($page, $limit),
            'page' => $page,
            'totalPages' => (int) ceil($total / $limit),
            'total' => $total,
        ]);
    }

    #[Route('/power-dash', name: 'app_power_dash')]
    public function powerDash(): Response
    {
        $power_bi = "https://app.powerbi.com/reportEmbed?reportId=7eb6834b-0b09-4163-aae4-8548a8f7928c&autoAuth=true&ctid=c16e514b-893e-4a01-9a30-b8fef514a650&actionBarEnabled=true&reportCopilotInEmbed=true";
        return $this->render('sim_card/monthly_usage/power_dash.html.twig', [
            "url_power" => $power_bi
        ]);
    }



    #[Route('/import-invoice', name: 'app_monthly_import_invoice')]
    //#[IsGranted('ROLE_GESTION_SIM')]
    public function invoiceImport( Request $request, InvoiceImportService $importService, #[Autowire('%app.temp_upload_dir%')] string $tempDir, ): Response 
    {
       
        $form = $this->createForm(InvoiceImportType::class);
        $form->handleRequest($request);
        $result = null;
     
        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();
           
            $supplier = $form->get('supplier')->getData();
            $forceReplacement = $form->get('forceReplacement')->getData();
            // Créer le dossier s'il n'existe pas
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0775, true);
            }
           $tempFile = sprintf( '%s/%s.xlsx', $tempDir, uniqid('invoice_', true) );
          
            $file->move($tempDir, basename($tempFile));

            try {

                $result = $importService->import($tempFile, $supplier, $forceReplacement);

                $this->addFlash( 'success',
                    sprintf('Import terminé: %d created, %d updated, %d inexistent records.',
                        $result['created'],
                        $result['updated'],
                        $result['inexistent']
                    )
                );

            } catch (InvoiceImportAlreadyExistsException $e) {
                // traitement spécifique : message d'avertissement, proposition de cocher "Remplacer"
                $this->addFlash('warning',  $e->getMessage() );

            } catch (\Throwable $e) {

                $this->addFlash( 'error',  'Erreur lors de l\'import: ' . $e->getMessage() );

            } finally {
                @unlink($tempFile);
            }
        }

        return $this->render( 'sim_card/monthly_usage/_import_invoice.html.twig', [
                'form' => $form,
                'result' => $result,
        ]);
    }

    #[Route('/report', name: 'app_monthly_report')]
    public function report(Request $request, UsageReportService $service ): Response 
    {
        $year = $request->query->getInt( 'year', (int) date('Y') );

        return $this->render('sim_card/monthly_usage/report.html.twig', [
                'report' => $service->generatePivotTable($year),
            ]
        );
    }
    /*
        Rapprochement massif des phone number
    */
     #[Route( '/inexistent/bulk-reconciliation',name: 'app_monthly_bulk_reconciliation', methods: ['GET'] )]
    public function bulkReconciliation(Request $request, MonthlyUsageRepository $repository, SimCardRepository $simCardRepository,): Response
    {
        $page = max(1, $request->query->getInt('page', 1));
        $limit = 5000;

        $usages = $repository->findInexistentPaginated($page, $limit, ReconciliationStatus::INEXISTENT->value);
        
        $allSimCards = $simCardRepository->findAll();
        $normalizedSimCards = [];

        foreach ($allSimCards as $simCard) {
            $digits = preg_replace('/\D/','', $simCard->getPhone() ?? '' );

            $digits = str_pad(substr($digits, -9),9, '0', STR_PAD_LEFT);

            $normalizedSimCards[] = ['simCard' => $simCard, 'phone' => $digits, ];
        }

        $suggestions = [];

        foreach ($usages as $usage) {

            $suffix = substr($usage->getPhoneNumber(), -8);
            
            $candidates = array_filter($normalizedSimCards, fn(array $item) =>substr($item['phone'], -8) === $suffix);

            if (count($candidates) === 1) {
                $suggestions[$usage->getId()] = reset($candidates)['simCard'];
            }
        }

        return $this->render( 'sim_card/monthly_usage/bulk_reconciliation.html.twig',[
                'usages' => $usages,
                'suggestions' => $suggestions,
                'page' => $page,
                'totalPages' => (int) ceil($repository->countInexistent() / $limit), ]
        );
    }

    #[Route('/inexistent/bulk-reconciliation', name: 'app_monthly_bulk_reconciliation_submit', methods: ['POST'])]
    public function bulkReconciliationSubmit(Request $request, UsageReportService $service, SimCardRepository $simCardRepository, ): Response
    {
        $data = $request->request->all('associations');

        $associations = [];

        foreach ($data as $row) {

            $simCardId = $row['simCard'] ?? null;

            if (!$simCardId) {
                continue;
            }

            $associations[] = [
                'usageId' => (int) $row['usageId'],
                'simCard' => $simCardRepository->find($simCardId),
            ];
        }

        $result = $service->reconcileBulk($associations);

        $this->addFlash('success',
         sprintf(
                '%d lignes(s) rapprochées, %d non trouvées (aucune SIM sélectionnée).',
                $result['processed'],
                $result['skipped']
            )
        );

        return $this->redirectToRoute('app_monthly_uses');
    }

    /* Service  repartition des coûts par département */
    #[Route('/allocation', name: 'app_monthly_allocation_report')]
    public function departmentAllocation(Request $request, UsageReportService $service): Response
    {
        $year = $request->query->getInt('year', (int) date('Y'));

        return $this->render(
            'sim_card/monthly_usage/monthly_allocation.html.twig',
            [
                'report' => $service->generatePivotTableForAllocation($year),
            ]
        );
    }
}
