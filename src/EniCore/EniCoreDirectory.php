<?php

namespace App\EniCore;

use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final class EniCoreDirectory
{
    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly CacheInterface $cache,
    ) {
    }

    /** @return array<string,string> UPPER-CASE org code => org name */
    public function orgNames(): array
    {
        $names = [];
        foreach ($this->orgDirectory() as $row) {
            $names[strtoupper($row['code'])] = $row['name'];
        }

        return $names;
    }

    /** @return array<string,array{id:int,code:string,name:string,unitType:string,costCenter:?string,otpCenter:?string,status:bool,parentList?:list<array{code:string,name:string,costCenter:?string,otpCenter:?string}>}> UPPER-CASE org code => org details */
    public function orgDetails(): array
    {
        $details = [];
        foreach ($this->orgDirectory() as $row) {
            $details[strtoupper($row['code'])] = $row;
        }

        return $details;
    }

    public function orgCostCenter(?string $code): string
    {
        if ($code === null || trim($code) === '') {
            return '';
        }

        $row = $this->orgDetails()[strtoupper(trim($code))] ?? [];

        $costCenter = $row['costCenter'] ?? $row['cost_center'] ?? '';
        if (is_string($costCenter) && trim($costCenter) !== '') {
            return trim($costCenter);
        }

        foreach ($row['parentList'] ?? $row['parent_list'] ?? [] as $parent) {
            $costCenter = $parent['costCenter'] ?? $parent['cost_center'] ?? '';
            if (is_string($costCenter) && trim($costCenter) !== '') {
                return trim($costCenter);
            }
        }

        return '';
    }

    public function orgOtpCenter(?string $code): string
    {
        if ($code === null || trim($code) === '') {
            return '';
        }

        $row = $this->orgDetails()[strtoupper(trim($code))] ?? [];

        return $row['otpCenter'] ?? $row['otp_center'] ?? '';
    }

    /**
     * Choices for a ChoiceType: "CODE - NALE" => "CODE", active org units only, sorted by label.
     *
     * @param array<int,?string> $keep codes already stored in the database: kept even if the unit
     *                                 is inactive (name still shown) or unknown (the code is the label)
     * @return array<string,string>
     */
    public function orgChoices(array $keep = []): array
    {
        $choices = [];
        $names =  $this->orgNames();

        foreach ($this->orgDirectory() as $row) {
            if ($row['status']) {
                $choices[sprintf('%s - %s', $row['code'], $row['name'])] = $row['code'];
            }
        }

        foreach (array_filter($keep) as $code) {
            if (!in_array($code, $choices, true)) {
                $name = $names[strtoupper($code)] ?? null;
                $choices[$name !== null ? sprintf('%s - %s', $code, $name) : $code] = $code;
            }
        }

        ksort($choices, SORT_NATURAL | SORT_FLAG_CASE);

        return $choices;
    }

    /** @return list<array{id:int,code:string,name:string,unitType:string,costCenter:?string,otpCenter:?string,status:bool,parentList?:list<array{code:string,name:string,costCenter:?string,otpCenter:?string}>}> */
    private function orgDirectory(): array
    {
        return $this->cache->get('enicore_org_directory_v3', function (ItemInterface $item): array {
            try {
                $item->expiresAfter(600);

                return $this->http->request('GET', 'orgunits/lookup')->toArray();   // anonymous endpoint
            } catch (ExceptionInterface) {
                $item->expiresAfter(30);   // API down: retry soon instead of waiting on every page

                return [];
            }
        });
    }
}
