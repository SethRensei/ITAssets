<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

final class TextPreviewExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('truncate_str', $this->truncateString(...)),
        ];
    }

    public function truncateString(?string $text, int $limit): string
    {
        $text = trim($text ?? '');
        if ($text === '' || mb_strlen($text) <= $limit) {
            return $text;
        }

        $prefix = mb_substr($text, 0, max(0, $limit));
        if (preg_match('/^(.+)\s+\S*$/us', $prefix, $matches) === 1) {
            return rtrim($matches[1]) . '…';
        }

        preg_match('/^\S+/u', $text, $firstWord);

        return ($firstWord[0] ?? '') . '…';
    }
}
