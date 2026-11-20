<?php
/**
 * Résolution des types de lignes définis
*/
namespace App\Service;

use App\Enum\LineType;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class LineTypeResolverService
{
    /** @var string[] */
    private array $pabxPrefixes = [];

    /** @param array<string, string[]> $pabxPrefixes */
    public function __construct(#[Autowire('%app.pabx_prefixes%')] array $pabxPrefixes)
    {
        foreach ($pabxPrefixes as $list) {
            foreach ((array) $list as $prefix) {
                $digits = preg_replace('/\D/', '', (string) $prefix);
                if ($digits !== '') {
                    $this->pabxPrefixes[] = $digits;
                }
            }
        }
        $this->pabxPrefixes = array_values(array_unique($this->pabxPrefixes));
    }

    public function resolve(?string $phone): LineType
    {
        $number = self::normalize($phone);

        foreach ($this->pabxPrefixes as $prefix) {
            if (str_starts_with($number, $prefix)) {
                return LineType::PABX;
            }
        }

        return LineType::MOBILE; // tout le reste est considéré comme cellulaire
    }

    /** 9 derniers chiffres, zéro initial restauré (Excel le supprime sur un nombre). */
    public static function normalize(?string $phone): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);

        return str_pad(substr($digits, -9), 9, '0', STR_PAD_LEFT);
    }

   
}