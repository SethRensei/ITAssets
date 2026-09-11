<?php

namespace App\Service\InvoiceParser;

use App\Entity\Supplier;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

class InvoiceParserRegistry
{
    /**
     * @param InvoiceParserInterface[] $parsers
     */
    public function __construct(
        private iterable $parsers
    ) {
    }

    /**
     * Sélection explicite selon le fournisseur choisi dans le formulaire d'import.
     */
    public function getParserForSupplier(
        Supplier $supplier
    ): InvoiceParserInterface {
        $class = match (strtoupper($supplier->getName())) {
            'MTN', 'MTN CONGO' => MtnInvoiceParser::class,
            'AIRTEL', 'AIRTEL CONGO' => AirtelInvoiceParser::class,

            default => throw new \RuntimeException(sprintf(
                'No parser available for supplier "%s".',
                $supplier->getName()
            )),
        };

        foreach ($this->parsers as $parser) {
            if ($parser instanceof $class) {
                return $parser;
            }
        }

        throw new \RuntimeException(
            sprintf('Parser not registered: %s', $class)
        );
    }

    /**
     * Alternative : auto-détection par signature du fichier,
     *  sans dépendre du choix utilisateur.
     */
    public function detect(
        Spreadsheet $spreadsheet
    ): InvoiceParserInterface {
        foreach ($this->parsers as $parser) {
            if ($parser->supports($spreadsheet)) {
                return $parser;
            }
        }

        throw new \RuntimeException('Format de fichier non reconnu — aucun parseur compatible.');
    }
}
