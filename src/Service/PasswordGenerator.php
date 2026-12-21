<?php

namespace App\Service;

final class PasswordGenerator
{
    private const UPPERCASE = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const LOWERCASE = 'abcdefghijkmnopqrstuvwxyz';
    private const DIGITS = '23456789';
    private const SPECIAL = '@$!%*#?&';
    private const LENGTH = 20;

    public function generate(): string
    {
        $characters = [
            self::randomCharacter(self::UPPERCASE),
            self::randomCharacter(self::LOWERCASE),
            self::randomCharacter(self::DIGITS),
            self::randomCharacter(self::SPECIAL),
        ];
        $pool = self::UPPERCASE.self::LOWERCASE.self::DIGITS.self::SPECIAL;

        while (count($characters) < self::LENGTH) {
            $characters[] = self::randomCharacter($pool);
        }

        for ($index = count($characters) - 1; $index > 0; --$index) {
            $swapIndex = random_int(0, $index);
            [$characters[$index], $characters[$swapIndex]] = [$characters[$swapIndex], $characters[$index]];
        }

        return implode('', $characters);
    }

    private static function randomCharacter(string $characters): string
    {
        return $characters[random_int(0, strlen($characters) - 1)];
    }
}
