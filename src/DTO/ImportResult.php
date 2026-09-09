<?php

namespace App\DTO;

final class ImportResult
{
    /** @var string[] */
    public array $errors = [];

    public int $inserted = 0;
    public int $skipped = 0;
    public int $invalid = 0;
}
