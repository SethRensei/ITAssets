<?php

namespace App\Controller\SimCard;

use App\Entity\MonthlyUsage;
use App\Exception\InvoiceImportAlreadyExistsException;
use App\Form\InvoiceImportType;
use App\Form\MonthlyUsageType;
use App\Repository\MonthlyUsageRepository;
use App\Service\InvoiceImportService;
use App\Service\UsageReportService;
use Doctrine\ORM\EntityManagerInterface;
use App\Exception\InvoiceImportAlreadyExistsException;
use App\Form\InvoiceImportType;
use App\Repository\MonthlyUsageRepository;
use App\Service\InvoiceImportService;
use App\Service\UsageReportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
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
        $limit = 100;

        $total = $monthlyUsageRepository->countAll();
        return $this->render('sim_card/monthly_usage/index.html.twig', [
            'monthly_usages' => $monthlyUsageRepository->findAllPaginatedDesc($page, $limit),
            'page' => $page,
            'totalPages' => (int) ceil($total / $limit),
            'total' => $total,
        ]);
    }

    #[Route('/import-invoice', name: 'app_monthly_import_invoice')]
    //#[IsGranted('ROLE_GESTION_SIM')]
    public function invoiceImport( Request $request, InvoiceImportService $importService ): Response 
    {
       
        $form = $this->createForm(InvoiceImportType::class);
        $form->handleRequest($request);
        $result = null;
     
        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();
            // dump($file);
            // die();
            $supplier = $form->get('supplier')->getData();
            $forceReplacement = $form->get('forceReplacement')->getData();

            $tempFile = sprintf( '%s/%s.xlsx',sys_get_temp_dir(), uniqid('invoice_', true) );
            $file->move(dirname($tempFile), basename($tempFile));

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
}
