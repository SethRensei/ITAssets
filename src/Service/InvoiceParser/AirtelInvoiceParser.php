<?php

namespace App\Service\InvoiceParser;

use App\DTO\ImportedUsageLine;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class AirtelInvoiceParser implements InvoiceParserInterface
{
    public function supports(Spreadsheet $spreadsheet): bool
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $headers = $this->readHeaders($sheet);

            if (isset($headers['SUBSCRIPTION_NUMBER'], $headers['ACCOUNT_NAME'])) {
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
            $headers = $this->readHeaders($sheet);

            if (!isset($headers['SUBSCRIPTION_NUMBER'])) {
                continue;
            }

            $rows = $sheet->toArray(null, true, false, false);

            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue;
                }

                $phoneNumber = trim((string) ($row[$headers['SUBSCRIPTION_NUMBER']] ?? ''));

                if ($phoneNumber === '') {
                    continue;
                }

                $bundleCost = $this->getColumnValue($row, $headers,'TOTAL_HT' );

                $outOfBundleCost = $this->getColumnValue($row, $headers, 'TOTAL_TAX_RENTAL_USAGE');
                $periodSheet = null;
                if (isset($headers['MONTH'])) {
                    foreach ($rows as $i => $r) {
                        if ($i === 0) continue;
                        $periodSheet = $this->parseMonth($r[$headers['MONTH']] ?? null);
                        if ($periodSheet !== null) break;
                    }
                }
                $billingPeriod = $this->parseMonth($row[$headers['MONTH']] ?? null) ?? $periodSheet; // repli : période trouvée ailleurs sur la même feuille
                if($billingPeriod === null){
                    continue;
                }

                $lines[] = new ImportedUsageLine(
                    phoneNumber: $phoneNumber,
                    bundleCost: $bundleCost,
                    extraCost: $outOfBundleCost,
                    billingPeriod:$billingPeriod,
                    offerName: isset($headers['TARIFF']) ? trim((string) ($row[$headers['TARIFF']] ?? ''))  : null,
                    sheet: $sheet->getTitle(),
                );
            }
        }

        return $lines;
    }

    private function parseMonth(mixed $value): ?\DateTimeImmutable
    {
        if ($value === null || $value === '') {
            return null;
        }

        // Déjà une date
        if ($value instanceof \DateTimeInterface) {
            return \DateTimeImmutable::createFromInterface($value)->modify('first day of this month')->setTime(0, 0);
        }

        // Numéro de série Excel (cellule formatée en date)
        if (is_numeric($value) && (float) $value > 1000) {
            $date = ExcelDate::excelToDateTimeObject((float) $value);
            return \DateTimeImmutable::createFromInterface($date)->modify('first day of this month')->setTime(0, 0);
        }

        
        if (preg_match('/(\d{4})[\/\-](\d{1,2})/', trim((string) $value), $m)) {
            return new \DateTimeImmutable(sprintf('%04d-%02d-01', $m[1], $m[2]));
        }

        return null;
    }

    public function extractBillingPeriod( Spreadsheet $spreadsheet ): \DateTimeImmutable 
    {
        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $headers = $this->readHeaders($sheet);

            if (!isset($headers['MONTH'])) {
                continue;
            }

            $rows = $sheet->toArray(null, true, false, false);
            foreach ($rows as $index => $row) {
                if ($index === 0) {
                    continue;
                }

                $month = trim((string) ($row[$headers['MONTH']] ?? ''));

                if (preg_match('/(\d{4})\/(\d{2})/', $month, $matches)) {
                    return new \DateTimeImmutable(
                        sprintf('%s-%s-01', $matches[1], $matches[2])
                    );
                }
            }
        }

        throw new \RuntimeException( 'Période introuvable dans le fichier Airtel.');
    }

    private function getColumnValue(array $row, array $headers, string $columnName): float {
        if (!isset($headers[$columnName])) {
            return 0.0;
        }

        return (float) ($row[$headers[$columnName]] ?? 0);
    }

    /**
     * @return array<string, int>
     */
    private function readHeaders(Worksheet $sheet): array
    {
        $headers = [];
        $columnIndex = 0;

        foreach ($sheet->getRowIterator(1, 1) as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $value = trim((string) $cell->getValue());

                if ($value !== '') {
                    $headers[$value] = $columnIndex;
                }

                $columnIndex++;
            }
        }

        return $headers;
    }
}