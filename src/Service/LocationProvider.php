<?php

namespace App\Service;

use App\DTO\LocationsDTO;
use Doctrine\DBAL\Connection;

class LocationProvider
{
    public function __construct(
        private readonly Connection $connection
    ) {
    }

    /**
     * @return LocationsDTO[]
     */
    public function getLocations(): array
    {
        $rows = $this->connection
            ->fetchAllAssociative(
                '
                SELECT
                    id,
                    name_location,
                    description_location,
                    is_active
                FROM Location
                ORDER BY name_location
                '
            );

        return array_map(
            fn (array $row) => LocationsDTO::fromArray($row),
            $rows
        );
    }

    public function findById(
        int $id
    ): ?LocationsDTO {

        $row = $this->connection
            ->fetchAssociative(
                '
                SELECT
                    id,
                    name_location,
                    description_location,
                    is_active
                FROM Location
                WHERE id = ?
                ',
                [$id]
            );

        return $row
            ? LocationsDTO::fromArray($row)
            : null;
    }
}