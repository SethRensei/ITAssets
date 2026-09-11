<?php

namespace App\Service\InvoiceParser;

use App\DTO\ImportedUsageLine;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

interface InvoiceParserInterface
{
    public function supports(Spreadsheet $spreadsheet): bool;

    /**
     * @return ImportedUsageLine[]
     */
    public function parse(Spreadsheet $spreadsheet): array;

    public function extractBillingPeriod(
        Spreadsheet $spreadsheet
    ): \DateTimeImmutable;
}