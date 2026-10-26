<?php

namespace App\Twig;

use App\EniCore\EniCoreDirectory;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class EniCoreExtension extends AbstractExtension
{
    public function __construct(private readonly EniCoreDirectory $directory)
    {
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('org_name', $this->orgName(...)),
            new TwigFilter('org_cost_center', $this->directory->orgCostCenter(...)),
            new TwigFilter('org_otp_center', $this->directory->orgOtpCenter(...)),
            new TwigFilter('user_name', $this->userName(...)),
        ];
    }

    public function orgName(?string $code): string
    {
        if ($code === null || trim($code) === '') {
            return '';
        }

        return $this->directory->orgNames()[strtoupper(trim($code))] ?? $code;   // fallback: the code
    }

    /** @param array<string,string> $names result of EniCoreDirectory::userNames() */
    public function userName(?string $username, array $names): string
    {
        if ($username === null || trim($username) === '') {
            return '';
        }
        $key = strtolower(preg_replace('/^ENINET\\\\/i', '', trim($username)));

        return $names[$key] ?? $username;
    }
}
