<?php

namespace App\Service;

use App\Entity\{MonthlyUsage, SimCard, Supplier};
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
    public function __construct(
        private EntityManagerInterface $em,
        private SimCardRepository $simCardRepository,
        private InvoiceParserRegistry $parserRegistry,
        private Security $security,
    ) {
    }

    public function import( string $filePath, Supplier $supplier, bool $forceReplacement ): array
    {
        
        ini_set('memory_limit', '512M');

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($filePath);

        //dd($spreadsheet->getSheetCount());---ok

        $parser = $this->parserRegistry->getParserForSupplier($supplier);
        //dd(get_class($parser)); ---ok
        $billingPeriod = $parser->extractBillingPeriod($spreadsheet);
        //dd($billingPeriod); ---ok
        /** @var MonthlyUsageRepository $repository */
        $repository = $this->em->getRepository(MonthlyUsage::class);

        if (!$forceReplacement && $repository->existsImportedUsageForPeriodAndSupplier($billingPeriod, $supplier ) ) {
            throw new InvoiceImportAlreadyExistsException(sprintf(
                'Des données existent déjà pour %s en %s. Cochez "Remplacer" pour écraser ces données.',
                $supplier->getName(),
                $billingPeriod->format('m/Y')
            ));
        }

        $lines = $parser->parse($spreadsheet);
       // dd(count($lines), $lines[0] ?? null); ---ok
        $result = ['created' => 0, 'updated' => 0, 'inexistent' => 0, 'warnings' => []];

        foreach ($lines as $line) {
            $normalizedPhoneNumber = $this->normalizePhoneNumber($line->phoneNumber );
            $simCard = $this->simCardRepository->findOneByNormalizedPhoneNumber($normalizedPhoneNumber );

            $usage = $simCard ? $this->findExistingUsage($simCard, $billingPeriod) 
                    : $this->findExistingInexistentUsage($normalizedPhoneNumber,$billingPeriod);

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

            if ($simCard) {

                $usage->setSimCard($simCard);
                // $usage->setPhoneNumber($normalizedPhoneNumber);
                $usage->setReconciliationStatus(ReconciliationStatus::MATCHED);
                // Vérification de cohérence : le bundle assigné correspond-il au bundle du fichier ?
                $currentBundle = $simCard->getCurrentBundle();
                $currentBundleName = $currentBundle?->getName();

                if ($currentBundleName && $line->offerName && trim($currentBundleName) !== trim($line->offerName)) {
                    $result['warnings'][] = sprintf(
                        'SIM %s: bundle "%s" en base mais facturé sous  "%s".',
                        $line->phoneNumber,
                        $currentBundleName,
                        $line->offerName
                    );
                }

                $isNew
                    ? $result['created']++
                    : $result['updated']++;

            } else {

                $usage->setPhoneNumber( $normalizedPhoneNumber );
                $usage->setSupplier($supplier);
                $usage->setReconciliationStatus(reconciliationStatus::INEXISTENT);

                $result['inexistent']++;
            }
        }
       // dd($result);---ok
       
        $this->em->flush();

        return $result;
    }

    private function normalizePhoneNumber(string $phoneNumber): string
    {
        $digits = preg_replace('/\D/', '', $phoneNumber);

        $digits = substr($digits, -9);

        return str_pad($digits, 9, '0', STR_PAD_LEFT);
    }

    private function findExistingUsage(SimCard $simCard, \DateTimeImmutable $billingPeriod): ?MonthlyUsage {

        return $simCard->getMonthlyUsages()->filter(fn(MonthlyUsage $usage) =>
                    $usage->getBillingPeriod()?->format('Y-m')
                    === $billingPeriod->format('Y-m')
            )
            ->first() ?: null;
    }

    private function findExistingInexistentUsage(string $normalizedPhoneNumber,  \DateTimeImmutable $billingPeriod ): ?MonthlyUsage 
    {
        return $this->em
            ->getRepository(MonthlyUsage::class)
            ->findOneBy([
                'phoneNumber' => $normalizedPhoneNumber,
                'billingPeriod' => $billingPeriod,
                'reconciliationStatus' => 'inexistent',
            ]);
    }
}