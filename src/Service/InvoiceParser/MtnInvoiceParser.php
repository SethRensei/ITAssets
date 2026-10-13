<?php

namespace App\Service\InvoiceParser;

use App\DTO\ImportedUsageLine;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class MtnInvoiceParser implements InvoiceParserInterface
{
    public function supports(Spreadsheet $spreadsheet): bool
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $valueA5 = trim((string) $sheet->getCell('A5')->getValue());

            if ($valueA5 === 'Numéro') {
                return true;
            }
        }

        return false;
    }

    /**
     * @return ImportedUsageLine[]
     */
    public function parse(Spreadsheet $spreadsheet): array
    {
        $lines = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $periodSheet = $this->extractBillingPeriod($sheet);

            if($periodSheet == null){
                continue;  // feuille sans en-tête "Facture du ... au ..." (récapitulatif, notes...) : ignorée
            }
            $lines = array_merge($lines, $this->parseSheet($sheet, $periodSheet));
        }
        if (empty($lines)) {
            throw new \RuntimeException('Aucune feuille de détail exploitable dans ce fichier MTN.');
        }
        return $lines;
    }

    /**
     * @return ImportedUsageLine[]
     */
    private function parseSheet(Worksheet $sheet, \DateTimeImmutable $period): array
    {
        $lines = [];

        $rows = $sheet->toArray(null, true, false, false);
        $currentOfferName = null;

        foreach ($rows as $row) {

            $columnA = trim((string) ($row[0] ?? ''));

            if (
                $columnA === ''
                || $columnA === 'Numéro'
                || str_starts_with($columnA, 'Sous')
                || str_starts_with($columnA, 'Numéro client')
                || str_starts_with($columnA, 'Facture du')
            ) {
                continue;
            }

            if (!is_numeric($row[2] ?? null)) {
                $currentOfferName = $columnA;
                continue;
            }

            $lines[] = new ImportedUsageLine(
                phoneNumber: $columnA,
                bundleCost: (float) ($row[1] ?? 0),
                extraCost: (float) ($row[2] ?? 0) + (float) ($row[3] ?? 0) + (float) ($row[4] ?? 0) ,
                billingPeriod: $period,
                offerName: $currentOfferName,
                sheet: $sheet->getTitle(),
                discount: (float) ($row[5] ?? 0),
                
            );
        }

        return $lines;
    }
    public function extractBillingPeriod(Worksheet $sheet ): \DateTimeImmutable
    {
        $colB = (string) $sheet->getCell('B3')->getValue();
        if (preg_match('/(\d{2})\/(\d{2})\/(\d{4})\s+au/', $colB, $m)) {
            return new \DateTimeImmutable("{$m[3]}-{$m[2]}-01");
        }

        throw new \RuntimeException(sprintf('Période introuvable sur la feuille "%s".', $sheet->getTitle()));
    }
}