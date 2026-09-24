<?php

namespace App\Repository;

use App\DTO\{LocationsDTO, UserEniDTO, DepartmentDTO, CurrencyDTO};
use Doctrine\DBAL\Connection;

class ExternalRepository
{
    private Connection $connection;

    // Symfony injecte automatiquement la connexion par défaut du projet
    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    /**
     * @return UserEniDTO[]|null
     */
    public function getUsers(): ?array
    {
        try {
            // Exécution directe via la méthode native de Doctrine DBAL
            $result = $this->connection->executeQuery("SELECT * FROM tools.GetUsers()");

            $items = [];

            // Récupération ligne par ligne sous forme de tableau associatif
            while ($row = $result->fetchAssociative()) {
                $items[] = UserEniDTO::fromArray($row);
            }

            return !empty($items) ? $items : null;

        } catch (\Exception $e) {
            // Optionnel : lier l'exception d'origine ($e) permet de garder la trace du bug dans les logs
            throw new \Exception("Récupération de la liste du personnel impossible", 0, $e);
        }
    }

    /**
     * @return DepartmentDTO[]|null
     */
    public function getDepartments(): ?array
    {
        try {
            // Exécution directe via la méthode native de Doctrine DBAL
            $result = $this->connection->executeQuery("SELECT * FROM tools.GetDepartments()");

            $items = [];

            // Récupération ligne par ligne sous forme de tableau associatif
            while ($row = $result->fetchAssociative()) {
                $items[] = DepartmentDTO::fromArray($row);
            }

            return !empty($items) ? $items : null;

        } catch (\Exception $e) {
            // Optionnel : lier l'exception d'origine ($e) permet de garder la trace du bug dans les logs
            throw new \Exception("Récupération de la liste des départements impossible", 0, $e);
        }
    }

    /**
     * @return CurrencyDTO[]|null
     */
    public function getCurrencies(): ?array
    {
        try {
            // Exécution directe via la méthode native de Doctrine DBAL
            $result = $this->connection->executeQuery("SELECT * FROM tools.GetCurrencies()");

            $items = [];

            // Récupération ligne par ligne sous forme de tableau associatif
            while ($row = $result->fetchAssociative()) {
                $items[] = CurrencyDTO::fromArray($row);
            }

            return !empty($items) ? $items : null;

        } catch (\Exception $e) {
            // Optionnel : lier l'exception d'origine ($e) permet de garder la trace du bug dans les logs
            throw new \Exception("Récupération de la liste des devises impossible", 0, $e);
        }
    }

    /**
     * @return LocationsDTO[]|null
     */
    public function getLocations(): ?array
    {
        try {
            // Exécution directe via la méthode native de Doctrine DBAL
            $result = $this->connection->executeQuery("SELECT * FROM tools.GetLocations()");

            $items = [];

            // Récupération ligne par ligne sous forme de tableau associatif
            while ($row = $result->fetchAssociative()) {
                $items[] = LocationsDTO::fromArray($row);
            }

            return !empty($items) ? $items : null;

        } catch (\Exception $e) {
            // Optionnel : lier l'exception d'origine ($e) permet de garder la trace du bug dans les logs
            throw new \Exception("Récupération de la liste des sites impossible", 0, $e);
        }
    }
}
