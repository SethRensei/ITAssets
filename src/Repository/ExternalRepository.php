<?php

namespace App\Repository;

use Doctrine\DBAL\Connection;

class ExternalRepository
{
    private Connection $connection;

    // Symfony injecte automatiquement la connexion par défaut du projet
    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }
}
