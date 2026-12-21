<?php

namespace App\Tests\Service;

use App\Service\PasswordGenerator;
use PHPUnit\Framework\TestCase;

final class PasswordGeneratorTest extends TestCase
{
    public function testGeneratedPasswordMeetsAccountPasswordRequirements(): void
    {
        $password = (new PasswordGenerator())->generate();

        self::assertSame(20, strlen($password));
        self::assertMatchesRegularExpression('/[A-Z]/', $password);
        self::assertMatchesRegularExpression('/[a-z]/', $password);
        self::assertMatchesRegularExpression('/\d/', $password);
        self::assertMatchesRegularExpression('/[@$!%*#?&]/', $password);
    }
}
