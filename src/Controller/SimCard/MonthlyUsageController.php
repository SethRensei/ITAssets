<?php

namespace App\Controller\SimCard;

use App\Entity\MonthlyUsage;
use App\Entity\Supplier;
use App\Entity\SimCard;
use App\Enum\ReconciliationStatus;
use App\Exception\InvoiceImportAlreadyExistsException;
use App\Form\InvoiceImportType;
use App\Repository\MonthlyUsageRepository;
use App\Repository\SimCardRepository;
use App\Repository\SupplierRepository;
use App\Service\InvoiceImportService;
use App\Service\UsageReportService;
use App\Service\ReconciliationHintResolver;
use App\Service\LineTypeResolverService;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

#[Route('/monthly-usage')]
final class MonthlyUsageController extends AbstractController
{
    #[Route(name: 'app_monthly_uses', methods: ['GET'])]
    public function index(Request $request, MonthlyUsageRepository $monthlyUsageRepository, SupplierRepository $supplierRepository, PaginatorInterface $paginator): Response
    { 
        /** ===== Paramètres pour le filtre =====  */
        $periodParam = $request->query->get('period');   // format "Y-m", ex: "2026-01"
        $supplierId = $request->query->get('supplier');
        $period = $periodParam ? new \DateTimeImmutable($periodParam . '-01') : null;
        $supplier = $supplierId ? $supplierRepository->find($supplierId) : null;
        $phone = trim($request->query->getString('phone'));

        /** ===== Pagination ====== */
        $page = max(1, $request->query->getInt('page', 1));
        $pageSize = $request->query->getInt('per_page', 50);
        if (!in_array($pageSize, [5, 10, 15, 25, 50, 100, 150, 200, 300], true)) {
            $pageSize = 50;
        }
        $qb = $monthlyUsageRepository->findAllPaginatedDesc($period, $supplier, $phone) ;
        $pagination = $paginator->paginate($qb, $page, $pageSize);
        $totalMonthlyUsages = $pagination->getTotalItemCount();
        $page = $pagination->getCurrentPageNumber();

        return $this->render('sim_card/monthly_usage/index.html.twig', [
            'monthly_usages' => $pagination,
            'current_page' => $page,
            'page_size' => $pageSize,
            'totalPages' => max(1, (int) ceil($totalMonthlyUsages / $pageSize)),
            'total' => $totalMonthlyUsages,
            'suppliers' => $supplierRepository->findTelecomSuppliers(),
            'filterPeriod' => $periodParam,
            'filterSupplier' => $supplierId,
            'filterPhone' => $phone,
        ]);
    }

    private const SESSION_IMPORT = 'import_facture_inexistent';

    #[Route('/power-dash', name: 'app_power_dash')]
    public function powerDash(): Response
    {
        $power_bi = "https://app.powerbi.com/reportEmbed?reportId=7eb6834b-0b09-4163-aae4-8548a8f7928c&autoAuth=true&ctid=c16e514b-893e-4a01-9a30-b8fef514a650&actionBarEnabled=true&reportCopilotInEmbed=true";
        return $this->render('sim_card/monthly_usage/power_dash.html.twig', [
            "url_power" => $power_bi
        ]);
    }

    #[Route('/import-invoice', name: 'app_monthly_import_invoice', methods: ['GET', 'POST'])]
    // #[IsGranted('ROLE_GESTION_SIM')]
    public function invoiceImport( Request $request, InvoiceImportService $importService, #[Autowire('%app.temp_upload_dir%')] string $tempDir, ): Response 
    {
       
        $form = $this->createForm(InvoiceImportType::class);
        $form->handleRequest($request);
       
     
        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile $file */
            $file = $form->get('file')->getData();
            $supplier = $form->get('supplier')->getData();
            $forceReplacement = (bool) $form->get('forceReplacement')->getData();

            $this->clearInexistentImport($request, $tempDir); // nettoie un import précédent non confirmé
            
            if (!is_dir($tempDir)) {
                mkdir($tempDir, 0775, true);
            }

            $originalName = $file->getClientOriginalName();   // à lire avant move()
            $tempFile = sprintf( '%s/%s.xlsx', $tempDir, uniqid('invoice_', true) );
            $file->move($tempDir, basename($tempFile));

        //     $originalName = $file->getClientOriginalName();   // à lire avant move()
        //    $tempFile = sprintf( '%s/%s.xlsx', $tempDir, uniqid('invoice_', true) );
          
        //     if (!is_dir($tempDir)) {
        //         mkdir($tempDir, 0775, true);
        //     }
        //     $tempFile = sprintf( '%s/%s.xlsx', $tempDir, uniqid('invoice_', true) );
        //     $file->move($tempDir, basename($tempFile));

            try {

                $analysis = $importService->analysis($tempFile, $supplier, $forceReplacement);

            } catch (InvoiceImportAlreadyExistsException $e) {
                @unlink($tempFile);
                $this->addFlash('warning', $e->getMessage());
                $analysis = null;
                // traitement spécifique : message d'avertissement, proposition de cocher "Remplacer"
            } catch (\Throwable $e) {
                @unlink($tempFile);
                $this->addFlash( 'error',  'Erreur lors de l\'analyse: ' . $e->getMessage() );
                $analysis = null;

            }

            if ($analysis !== null) {
                $duplicates = $analysis->summarizeDuplicates();

                if ($duplicates !== []) {
                    $request->getSession()->set(self::SESSION_IMPORT, [
                        'file' => $tempFile,
                        'original_name' => $originalName,
                        'supplier_id' => $supplier->getId(),
                        'force' => $forceReplacement,
                        'billing_period' => array_map(fn(\DateTimeImmutable $p) => $p->format('m/Y'), $analysis->periods()),
                        'duplicates' => $duplicates,
                    ]);

                    return $this->redirectToRoute('app_invoice_import_verification');
                }

                // No duplicate: direct import
                $result = null;
                try {
                    $result = $importService->import($analysis, $supplier, [], $originalName);
                } catch (\Throwable $e) {
                    $this->addFlash('error', "Erreur lors de l'import : " . $e->getMessage());
                } finally {
                    @unlink($tempFile);
                }

                if ($result !== null) {
                    return $this->finalizeImport($result, $supplier);
                }
            }

            // if ($analysis !== null) {
            //     if (!$analysis->hasDuplicates()) {
            //           //  Doublons : on met en attente et on demande une décision
            //         $request->getSession()->set( self::SESSION_IMPORT,
            //             [
            //                 'file' => $tempFile,
            //                 'original_name' => $originalName,
            //                 'supplier_id' => $supplier->getId(),
            //                 'force' => $forceReplacement,
            //                 'billing_period' => array_map(fn(\DateTimeImmutable $period)=> $period->format('m/Y'), $analysis->periods()),
            //                 'duplicates' => $analysis->summarizeDuplicates(),
            //             ]
            //         );

            //         return $this->redirectToRoute( 'app_invoice_import_verification');
            //     }

            //     //Aucun doublon : import direct
            //      $result = null;
            //         try {
            //                 $result = $importService->import($analysis, $supplier, []);
            //         } catch (\Throwable $e) {

            //             $this->addFlash('error',"Erreur lors de l'import : " . $e->getMessage());

            //         } finally {
            //             @unlink($tempFile);
            //         }
            //          if ($result !== null) {
            //             return $this->finalizeImport($result, $supplier);
            //         }

            //      }
          
        }

        return $this->render( 'sim_card/monthly_usage/_import_invoice.html.twig', [
                'form' => $form,
                'form_action' => $this->generateUrl('app_monthly_import_invoice'),
        ]);
    }

    #[Route( '/invoice-import/verification', name: 'app_invoice_import_verification', methods: ['GET'])]
    public function importVerification(Request $request, SupplierRepository $supplierRepository): Response
    {
        $pendingImport = $request->getSession()->get(self::SESSION_IMPORT);

        if (!$pendingImport || empty($pendingImport['duplicates'])) {

             $this->clearInexistentImport($request, dirname($pendingImport['file'] ?? ''));
            $this->addFlash('warning', 'Aucun doublon à vérifier.');

            return $this->redirectToRoute('app_monthly_uses');
        }

        return $this->render('sim_card/monthly_usage/import_verification.html.twig',
            [
                'duplicates' => $pendingImport['duplicates'],
                'billingPeriod' => implode(', ', $pendingImport['billing_period']),
                'supplier' => $supplierRepository->find($pendingImport['supplier_id']),
            ]
        );
    }

    #[Route('/invoice-import/confirm', name: 'app_invoice_import_confirm', methods: ['POST'] )]
    public function importConfirm(Request $request, InvoiceImportService $importService, SupplierRepository $supplierRepository, 
     #[Autowire('%app.temp_upload_dir%')]string $temporaryDirectory, ): Response 
    {
        $pendingImport = $request->getSession()->get(self::SESSION_IMPORT );

        if (!$pendingImport || !$this->isCsrfTokenValid('invoice_import', (string) $request->request->get('_token') ))
         {
            $this->addFlash('error', 'Import session expired or invalid.');

            return $this->redirectToRoute('app_monthly_uses');
        }

        $realFile = realpath($pendingImport['file']);
        $realDirectory = realpath($temporaryDirectory);

        if ($realFile === false || $realDirectory === false || !str_starts_with($realFile, $realDirectory) ) 
        {
            $this->addFlash( 'error','Import file not found.' );

            return $this->redirectToRoute('app_monthly_uses');
        }

        $decisions = $request->request->all('decisions');

        foreach ($pendingImport['duplicates'] as $duplicate) {

            if (!in_array($decisions[$duplicate['key']] ?? null, ['merge', 'ignore'], true)) 
            {
                $this->addFlash('error', sprintf(
                        'Please choisissez une action pour ce numéro de phone  %s.', $duplicate['phoneNumber'] )
                );

                return $this->redirectToRoute( 'app_invoice_import_verification');
            }
        }

        $supplier = $supplierRepository->find($pendingImport['supplier_id'] );
        $result = null;
        try {

            $analysis = $importService->analysis($realFile, $supplier, (bool) $pendingImport['force'] );
            $result = $importService->import($analysis, $supplier, $decisions, $pending['original_name'] ?? null );

            //return $this->finalizeImport($result, $supplier);

        } catch (\Throwable $e) {

            $this->addFlash('error', 'Erreur lors de l\'import: ' . $e->getMessage());

            return $this->redirectToRoute('app_invoice_import_verification');

         } //finally {

        //     if (isset($result)) {
        //         $this->clearInexistentImport($request, $temporaryDirectory);
        //     }
        // }
        $this->clearInexistentImport($request, $temporaryDirectory);
        return $this->finalizeImport($result, $supplier);
    }

    #[Route('/invoice-import/cancel',name: 'app_invoice_import_cancel',methods: ['POST'])]
    public function importCancel(Request $request, #[Autowire('%app.temp_upload_dir%')] string $temporaryDirectory): Response
    {

        if ($this->isCsrfTokenValid('invoice_import', (string) $request->request->get('_token') ) ) 
        {
            $this->clearInexistentImport($request, $temporaryDirectory);

            $this->addFlash( 'info', 'Importation annulée, aucune donnée enregistrée.');
        }

        return $this->redirectToRoute( 'app_monthly_uses');
    }

    private function finalizeImport(array $result, Supplier $supplier ): Response 
    {
        $this->addFlash('success', sprintf(
                'Importation terminée: %d créées, %d mises à jour, %d non rapprochées (%d merged, %d ignored duplicates).',
                implode(', ', array_map(fn(string $period) => substr($period, 5, 2) . '/' . substr($period, 0, 4), $result['periods'])),
                $result['created'], $result['updated'], $result['inexistent'],
                $result['merged'],  $result['ignored']
            ) );
        
          if (($result['not_attributed'] ?? 0)> 0) {
                $this->addFlash('warning', sprintf(
                    '%d numéro(s) existent dans le parc mais ne sont pas au statut Attribué : ils restent à rapprocher.',
                    $result['not_attributed']
                ));
            }

         $params = ['supplier' => $supplier->getId()];
         // Une seule période importée : on filtre dessus. Plusieurs : tout le fournisseur, trié du plus récent au plus ancien.
         if (count($result['periods']) === 1) {
            $params['period'] = $result['periods'][0];
         }
        return $this->redirectToRoute('app_monthly_uses',$params);
    }

    private function clearInexistentImport(Request $request, string $temporaryDirectory ): void 
    {
        $session = $request->getSession();

        $pendingImport = $session->get(self::SESSION_IMPORT);

        if ($pendingImport) {

            $realFile = realpath($pendingImport['file']);
            $realDirectory = realpath($temporaryDirectory);

            if (
                $realFile !== false
                && $realDirectory !== false
                && str_starts_with($realFile, $realDirectory)
            ) {
                @unlink($realFile);
            }

            $session->remove(self::SESSION_IMPORT);
        }
    }

    #[Route('/report', name: 'app_monthly_report')]
    public function report(Request $request, UsageReportService $service ): Response 
    {
        $year = $request->query->getInt( 'year', (int) date('Y') );

        return $this->render('sim_card/monthly_usage/report.html.twig', [
                'report' => $service->generatePivotTable($year),
                 'types' => $service->generateReport($year),
            ]
        );
    }

    //Rapprochement massif
    #[Route( '/inexistent/bulk-reconciliation',name: 'app_monthly_bulk_reconciliation', methods: ['GET'] )]
    public function bulkReconciliation(Request $request, MonthlyUsageRepository $repository, SimCardRepository $simCardRepository, 
        ReconciliationHintResolver $hintResolver, PaginatorInterface $paginator): Response
    {
        //$usages = $repository->findInexistentPaginated1(ReconciliationStatus::INEXISTENT->value); delete
        //=== Le rapprochement massif proposé qu'avec de status_code SIMS = ATR
        $allSimCards = $simCardRepository->createReconcilableQueryBuilder('s')->getQuery()->getResult();
        $normalizedSimCards = [];

        foreach ($allSimCards as $simCard) {
            if (!$simCard->isReconcilable()) {
                $this->addFlash('error', sprintf('La SIM %s n\'a pas le statut Attribué : rapprochement refusé.', $simCard->getPhone()));
                return $this->redirectToRoute('app_monthly_bulk_reconciliation');
            }
            $digits = preg_replace('/\D/','', $simCard->getPhone() ?? '' );
            $digits = str_pad(substr($digits, -9),9, '0', STR_PAD_LEFT);
            $normalizedSimCards[] = ['simCard' => $simCard, 'phone' => $digits, ];
        }

         /** ===== Pagination ====== */
        $page = max(1, $request->query->getInt('page', 1));
        $pageSize = $request->query->getInt('per_page', 25);
        if (!in_array($pageSize, [5, 10, 15, 25, 50, 100], true)) {
            $pageSize = 25;
        }

        $qb =  $repository->findInexistentPaginated(ReconciliationStatus::INEXISTENT->value);
        $pagination = $paginator->paginate($qb, $page, $pageSize);
        $totalbulkReconciliation = $pagination->getTotalItemCount();
        $page = $pagination->getCurrentPageNumber();

         /** ===== Pagination ====== */
        // $page = max(1, $request->query->getInt('page', 1));
        // $limit = 3000;
        // $pageSize = $request->query->getInt('per_page', 15);
        // if (!in_array($pageSize, [5, 10, 15, 25, 50, 100], true)) {
        //     $pageSize = 15;
        // }
        // $qb =  $repository->findInexistentPaginated(ReconciliationStatus::INEXISTENT->value);
        // $pagination = $paginator->paginate($qb, $page, $pageSize);
        // $totalbulkReconciliation = $pagination->getTotalItemCount();
        // $page = $pagination->getCurrentPageNumber();

        // $suggestions = [];

        // foreach ($usages as $usage) {

        //     $suffix = substr($usage->getPhoneNumber(), -8);
        //     $candidates = array_filter($normalizedSimCards, fn(array $item) =>substr($item['phone'], -8) === $suffix);

        //     if (count($candidates) === 1) {
        //         $suggestions[$usage->getId()] = reset($candidates)['simCard'];
        //     }
        // }
        $usages = $qb->getQuery()->getResult();

         $phones = array_map(fn(array $r) => (string) $r['phone'], $repository->findInexistentPhones($page, $pageSize));

         $usagesByPhone = [];
        foreach ($repository->findInexistentByPhones($phones) as $usage) {
            $usagesByPhone[(string) $usage->getPhoneNumber()][] = $usage;
        }
        $hints = $hintResolver->resolvePhones($phones);

        $rows = [];
        foreach ($phones as $phone) {
            $list = $usagesByPhone[$phone] ?? [];
            if ($list === []) {
                continue;
            }

            $months = array_map(fn(MonthlyUsage $u) => [
                'period' => $u->getBillingPeriod(),
                'offer' => $u->getOfferName(),
                'amount' => (float) $u->getBundleCost() + (float) $u->getOtherCost(),
            ], $list);

            $rows[] = [
                'phone' => $phone,
                'months' => $months,
                'total' => array_sum(array_column($months, 'amount')),
                'suppliers' => array_values(array_unique(array_filter(
                    array_map(fn(MonthlyUsage $u) => $u->getSupplier()?->getName(), $list)
                ))),
                'hint' => $hints[LineTypeResolverService::normalize($phone)],
            ];
        }
            $totalPhones = $repository->countInexistentPhones();
        return $this->render( 'sim_card/monthly_usage/bulk_reconciliation.html.twig',[
                'usages' => $pagination,
                'hints' => $hints,
                 'hint_counts' => array_count_values(array_map(fn(array $r) => $r['hint']['type'], $rows)),
                 'total_phones' => $totalPhones,
                 'rows' => $rows,
               // 'hint_counts' => array_count_values(array_column($hints, 'type')),
                //'suggestions' => $suggestions,
                'current_page' => $page,
                'page_size' => $pageSize,
                'totalPages' => $totalbulkReconciliation,
                //'page' => $page,
                //'totalPages' => (int) ceil($repository->countInexistent() / $limit), 
                ]
        );
    }

    #[Route( '/inexistent/bulk-reconciliation',name: 'app_monthly_bulk_reconciliation_submit', methods: ['POST'] )]
    public function bulkReconciliationSubmit(Request $request, UsageReportService $service,SimCardRepository $simCardRepository,): Response
     {
         $page = max(1, $request->request->getInt('page', 1));
        $back = fn() => $this->redirectToRoute('app_monthly_bulk_reconciliation', ['page' => $page]);

        if (!$this->isCsrfTokenValid('bulk_reconciliation', (string) $request->request->get('_token'))) {
            $this->addFlash('error', 'Formulaire expiré, rechargez la page.');

            return $back();
        }
        
        $submitted= array_values($request->request->all('associations'));

        $simIds = array_unique(array_filter(array_map(fn(array $row) => (int) ($row['simCard'] ?? 0), $submitted)));
        $sims = [];
        foreach ($simCardRepository->findBy(['id' => $simIds]) as $sim) {
            $sims[$sim->getId()] = $sim;
        }

        $associations = [];
        $refused = 0;
        foreach ($submitted as $row) {

            $phone = (string) ($row['phone'] ?? '');
            if ($phone !== '') {
                $associations[] = ['phone' => $phone, 'simCard' => $sims[(int) ($row['simCard'] ?? 0)] ?? null];
            }
            // $simCardId = $row['simCard'] ?? null;

            // if (!$simCardId) {
            //     continue;
            // }
            // $sim = $simCardRepository->find($simCardId);
            // if (!$sim || !$sim->isReconcilable()) {
            //     $refused++;
            //     continue;
            // }
            // $associations[] = [
            //     'usageId' => (int) $row['usageId'],
            //     'simCard' => $sim,
            // ];
        }

        try{
            $result = $service->reconcilePhones($associations);
        }catch  (UniqueConstraintViolationException) {
            // Only possible if someone linked the same SIM at the same moment: the transaction is rolled back, nothing was saved
            $this->addFlash('error', "Rapprochement annulé : une SIM a entre-temps reçu une consommation pour le même mois. Rien n'a été enregistré, rechargez la page.");
            return $back();
           // return $this->redirectToRoute('app_monthly_bulk_reconciliation'); 
        }

         $this->addFlash('success', sprintf(
            '%d numéro(s) rapproché(s), soit %d consommation(s) mensuelle(s). %d numéro(s) sans SIM choisie.',
            $result['numbers'], $result['linked'], $result['skipped']
        ));

        // $this->addFlash('success',
        //     sprintf( '%d lignes(s) rapprochées, %d ignorée(s) (aucune SIM sélectionnée).',
        //         $result['processed'],
        //         $result['skipped']
        //     )
        // );

        if ($result['refused'] > 0) {
            $this->addFlash('warning', sprintf('%d numéro(s) refusé(s) : la SIM choisie n\'est pas au statut Attribué.', $result['refused']));
        }
        if ($result['conflicts'] > 0) {
            $this->addFlash('warning', sprintf(
                '%d numéro(s) laissé(s) en attente : la SIM a déjà une consommation pour le même mois. %s',
                $result['conflicts'],
                implode(' ', array_slice($result['messages'], 0, 5))
            ));
        }
         return $back();
        //return $this->redirectToRoute('app_monthly_uses' );
    }

    /**Recherche de SIM 
     * Autocomplétion dans Rapprochement massif
     */
    #[Route('/api/sim-search', name: 'app_api_sim_search')]
     public function simSearch(Request $request, SimCardRepository $simCardRepository): JsonResponse
    {
        $q = $request->query->get('q', '');

        $sims = $simCardRepository->createReconcilableQueryBuilder('s')
        ->andWhere('s.phone LIKE :q')
        ->setParameter('q', '%' . $q . '%')
        ->orderBy('s.phone', 'ASC')
        ->setMaxResults(30)
        ->getQuery()
        ->getResult();

        return $this->json([
            'results' => array_map(
                fn(SimCard $s) => [
                    'id' => $s->getId(),
                    'text' => $s->getPhone(),
                ],
                $sims
            )
        ]);
    }

     /* Service repartition des coûts */
    #[Route('/allocation', name: 'app_monthly_allocation_report' )]
    public function departmentAllocation(Request $request, UsageReportService $service ): Response
    {
        $year = $request->query->getInt('year', (int) date('Y') );

        return $this->render(
            'sim_card/monthly_usage/monthly_allocation.html.twig',
            [
                'report' => $service->generatePivotTableForAllocation($year),
                'types' => $service->generateReport($year),
            ]
        );
    }

    /* Détails de consommation par département : consommation par utilisateur*/
    #[Route('/allocation/detail', name: 'app_monthly_allocation_detail' , methods: ['GET'])]
    public function departmentAllocationDetail(Request $request, UsageReportService $service): Response
    {
        $year = $request->query->getInt( 'year', (int) date('Y'));
        $department = trim((string) $request->query->get('department', '') );

        if ($department === '') {
            throw $this->createNotFoundException();
        }
        $isTurboFrame = $request->headers->get('Turbo-Frame') === 'modal';
        return $this->render( $isTurboFrame ? 'sim_card/monthly_usage/department_allocation_detail.html.twig'
            : 'sim_card/monthly_usage/department_allocation_detail.html.twig',
            [
                'details' => $service->generateDepartmentDetails($year, $department),
                
            ]);
    }
}
