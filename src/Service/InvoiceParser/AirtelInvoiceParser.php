<?php

namespace App\Service\InvoiceParser;

use App\DTO\ImportedUsageLine;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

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

                $lines[] = new ImportedUsageLine(
                    phoneNumber: $phoneNumber,
                    bundleCost: $bundleCost,
                    extraCost: $outOfBundleCost,
                    offerName: isset($headers['TARIFF']) ? trim((string) ($row[$headers['TARIFF']] ?? ''))  : null,
                );
            }
        }

        return $lines;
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