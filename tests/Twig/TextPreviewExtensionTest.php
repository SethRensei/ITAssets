<?php

namespace App\Tests\Twig;

use App\Twig\TextPreviewExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TextPreviewExtensionTest extends TestCase
{
    #[DataProvider('textExamples')]
    public function testTruncatesAtWordBoundaries(string $text, int $limit, string $expected): void
    {
        self::assertSame($expected, (new TextPreviewExtension())->truncateString($text, $limit));
    }

    public static function textExamples(): iterable
    {
        yield 'truncate after the last complete word' => [
            'Un commentaire avec plusieurs mots',
            18,
            'Un commentaire…',
        ];
        yield 'keep a word longer than the limit' => [
            'extraordinairement long',
            5,
            'extraordinairement…',
        ];
        yield 'preserve Unicode text' => [
            'Déjà testé avec succès',
            8,
            'Déjà…',
        ];
        yield 'keep short strings unchanged' => [
            'Texte court',
            20,
            'Texte court',
        ];
    }
}
