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

            if ($valueA5 === 'Numéro appelé') {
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
            $lines = array_merge(
                $lines,
                $this->parseSheet($sheet)
            );
        }

        return $lines;
    }

    /**
     * @return ImportedUsageLine[]
     */
    private function parseSheet(Worksheet $sheet): array
    {
        $lines = [];

        $rows = $sheet->toArray(null, true, false, false);
        $currentOfferName = null;

        foreach ($rows as $row) {

            $columnA = trim((string) ($row[0] ?? ''));

            if (
                $columnA === ''
                || $columnA === 'Numéro appelé'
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
                bundleCost: (float) ($row[2] ?? 0),
                extraCost: (float) ($row[5] ?? 0),
                offerName: $currentOfferName,
            );
        }

        return $lines;
    }

    public function extractBillingPeriod(
        Spreadsheet $spreadsheet
    ): \DateTimeImmutable {
        foreach ($spreadsheet->getAllSheets() as $sheet) {

            $cellB3 = (string) $sheet->getCell('B3')->getValue();

            if ( preg_match( '/(\d{2})\/(\d{2})\/(\d{4})\s+au/', $cellB3, $matches)) {
                return new \DateTimeImmutable(
                    sprintf('%s-%s-01', $matches[3], $matches[2]) );
            }
        }

        throw new \RuntimeException( 'Période introuvable dans le fichier MTN.');
    }
}