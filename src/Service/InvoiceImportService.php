<?php

namespace App\Service;

use App\DTO\{ImportAnalysis, ImportedUsageLine};
use App\Entity\{MonthlyUsage, SimCard, Supplier};
use App\Enum\LineType;
use App\Enum\ReconciliationStatus;
use App\Exception\InvoiceImportAlreadyExistsException;
use App\Repository\MonthlyUsageRepository;
use App\Repository\SimCardRepository;
use App\Service\InvoiceParser\InvoiceParserRegistry;
use Doctrine\ORM\EntityManagerInterface;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Symfony\Bundle\SecurityBundle\Security;

class InvoiceImportService
{
    public function __construct( private EntityManagerInterface $em,  private SimCardRepository $simCardRepository,
        private InvoiceParserRegistry $parserRegistry, private Security $security, 
    ) {
    }

    /** Lit le fichier et détecte les doublons. N'écrit RIEN en base. */
    public function analysis(string $filePath, Supplier $supplier, bool $forceReplacement= false) : ImportAnalysis 
    {
        ini_set('memory_limit', '512M');

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
       
        try{
            $parser = $this->parserRegistry->getParserForSupplier($supplier);
            $lines = $parser->parse($spreadsheet);
            
        } finally {
            $spreadsheet->disconnectWorksheets(); // libère la mémoire
        }
         if ($lines === []) {
            throw new \RuntimeException("Aucune ligne exploitable n'a été trouvée dans ce fichier.");
        }
        // The same number on 6 sheets of 6 different months is NOT a duplicate: the period is part of the key
        $groups = [];
        foreach ($lines as $line) {
            $key =  $this->normalizePhoneNumber($line->phoneNumber). '|'. $line->billingPeriod->format('Y-m');
            //dd($line, $line->billingPeriod, $key ); ok
            $groups[$key][] = $line;
        }

        $analysis =  new ImportAnalysis($groups);

        if(!$forceReplacement){
            /** @var MonthlyUsageRepository $repository */
            $repository = $this->em->getRepository(MonthlyUsage::class);
            $existingPeriods = $repository->existsImportedUsageForPeriodAndSupplier($analysis->periods(), $supplier);

            if ($existingPeriods !== []) {
                throw new InvoiceImportAlreadyExistsException(sprintf(
                    'Des données existent déjà pour %s sur : %s. Cochez "Remplacer" pour les écraser.',
                    $supplier->getName(),
                    implode(', ', array_map(fn(string $period) => substr($period, 5, 2) . '/' . substr($period, 0, 4), $existingPeriods))
                ));
            }
        }
        //dd($analysis->periods());
        return $analysis;
    }

    /**
     * @param array<string, string> $decisions numéro normalisé => 'merge' | 'ignore'
     */

    public function import(ImportAnalysis $analys, Supplier $supplier, array $decisions = []): array
    {
        
       // $repo = $this->em->getRepository(MonthlyUsage::class);
        $simsByNumber = $this->indexSimCardsByPhoneNumber(); // une seule requête pour tout le fichier

        $result = ['created' => 0, 'updated' => 0, 'inexistent' => 0, 'not_attributed' => 0,
            'merged' => 0, 'ignored' => 0,
            'warnings' => [], 'periods' => array_map(fn(\DateTimeImmutable $period) => $period->format('Y-m'), $analys->periods()),];

        foreach($analys->groups as $key => $occurrences){
                
            $line = $this->resolve($key, $occurrences, $decisions[$key] ?? null, $result);
            $billingPeriod = $line->billingPeriod;
            $simCard = $simsByNumber[$this->normalizePhoneNumber($line->phoneNumber )] ?? null;

            $usage = $simCard ? $this->findexistingPeriodsUsage($simCard, $billingPeriod) : null;
            $alreadyLinked = $usage !== null;
            // $usage = $simCard ? $this->findexistingPeriodsUsage($simCard, $billingPeriod)
            //     : $this->findexistingPeriodsInexistentUsage($this->normalizePhoneNumber($line->phoneNumber), $billingPeriod);

            $isNew = $usage === null;
            if ($isNew) {

                $usage = new MonthlyUsage();
                $usage->setBillingPeriod($billingPeriod);
                $usage->setCreatedBy($this->security->getUser());
                $this->em->persist($usage);
            }

            $usage->setSupplier($supplier);
            $usage->setBundleCost((string) $line->bundleCost);
            $usage->setOtherCost((string) $line->extraCost);
            $usage->setOfferName($line->offerName);

            if ($simCard !== null && ($alreadyLinked || $simCard->isReconcilable())) {

                $usage->setSimCard($simCard);
                $usage->setReconciliationStatus(ReconciliationStatus::MATCHED);

                 $currentBundle = $simCard->getCurrentBundle();
                $currentBundleName = $currentBundle?->getName();

                if ($currentBundleName && $line->offerName && trim($currentBundleName) !== trim($line->offerName)) 
                {
                    $result['warnings'][] = sprintf(
                        'SIM %s: bundle "%s" en base mais facturé sous  "%s".',
                        $line->phoneNumber, 
                        $currentBundleName,
                        $line->offerName
                    );
                }
                $isNew ? $result['created']++ : $result['updated']++;
            }else{
                if ($simCard !== null) {
                    $result['not_attributed']++;   // the number exists in the park, but its status is not ATR
                }
                $usage->setPhoneNumber($this->normalizePhoneNumber($line->phoneNumber ));
                $usage->setReconciliationStatus(ReconciliationStatus::INEXISTENT);
                $result['inexistent']++;
            }
        }

        $this->em->flush();

        return $result;
    }

    /**
     * @return array<string, SimCard> every SIM, so existing links can still be found
     */
    private function indexSimCardsByPhoneNumber(): array
    {
        $index = [];

        // foreach ($this->simCardRepository->findAll() as $simCard) {

        //     $index[ $this->normalizePhoneNumber( $simCard->getPhone() ?? '' )] = $simCard;
        // }
        foreach ($this->simCardRepository->findAllWithStatus() as $simCard) {
            $key = $this->normalizePhoneNumber($simCard->getPhone() ?? '');

            // Two SIMs can share a normalized number: prefer the reconcilable one
            if (!isset($index[$key]) || (!$index[$key]->isReconcilable() && $simCard->isReconcilable())) {
                $index[$key] = $simCard;
            }
        }
        return $index;
    }

    /**
     * @param ImportedUsageLine[] $occurrences
     */
    private function resolve( string $key,  array $occurrences, ?string $decision, array &$result): ImportedUsageLine 
    {
        if (count($occurrences) === 1) {
            return $occurrences[0];
        }

        return match ($decision) {
            'merge' => $this->merge($occurrences, $result),
            'ignore' => $this->keepFirst($occurrences, $result),

            default => throw new \LogicException(
                sprintf('Aucune décision pour le numéro %s, présent %d fois dans le fichier.',
                    $key,
                    count($occurrences)
                )),
        };
    }

    /** @param ImportedUsageLine[] $occurrences */
    private function merge( array $occurrences, array &$result): ImportedUsageLine
     {
        
        $first = $occurrences[0];
        $result['merged']++;

        return new ImportedUsageLine(
            phoneNumber: $first->phoneNumber,
            bundleCost: array_sum(array_map(fn(ImportedUsageLine $line) => $line->bundleCost, $occurrences)),
            extraCost: array_sum( array_map( fn(ImportedUsageLine $line) => $line->extraCost, $occurrences)),
            billingPeriod: $first->billingPeriod,
            offerName: $first->offerName,
            sheet: implode(' + ', array_unique(array_filter(
                        array_map(fn(ImportedUsageLine $line) => $line->sheet, $occurrences)
                    ) )),
            discount: array_sum(array_map(fn(ImportedUsageLine $line) => $line->discount, $occurrences)),
        );
    }

    private function keepFirst( array $occurrences, array &$result ): ImportedUsageLine 
    {
        $result['ignored'] += count($occurrences) - 1;

        return $occurrences[0];
    }
   

    private function normalizePhoneNumber(string $phoneNumber): string
    {
        $digits = preg_replace('/\D/', '', $phoneNumber);

        return str_pad(substr($digits, -9), 9, '0', STR_PAD_LEFT);
    }

    private function findexistingPeriodsUsage(SimCard $simCard, \DateTimeImmutable $billingPeriod): ?MonthlyUsage {

        return $simCard->getMonthlyUsages()->filter(fn(MonthlyUsage $usage) =>
                    $usage->getBillingPeriod()?->format('Y-m')
                    === $billingPeriod->format('Y-m') )
            ->first() ?: null;
    }

    // private function findexistingPeriodsInexistentUsage(string $normalizedPhoneNumber,  \DateTimeImmutable $billingPeriod ): ?MonthlyUsage 
    // {
    //     return $this->em->getRepository(MonthlyUsage::class)
    //         ->findOneBy([
    //             'phoneNumber' => $normalizedPhoneNumber,
    //             'billingPeriod' => $billingPeriod,
    //             'reconciliationStatus' =>  ReconciliationStatus::INEXISTENT,
    //         ]);
    // }
}