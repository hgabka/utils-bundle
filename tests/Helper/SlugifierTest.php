<?php

namespace Hgabka\UtilsBundle\Tests\Helper;

use Hgabka\UtilsBundle\Helper\Slugifier;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use const LC_ALL;

#[CoversClass(Slugifier::class)]
class SlugifierTest extends TestCase
{
    #[DataProvider('texts')]
    public function testSlugify(string $text, string $expected): void
    {
        $this->assertSame($expected, new Slugifier()->slugify($text));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function texts(): array
    {
        return [
            'hungarian accents' => ['Árvíztűrő tükörfúrógép', 'arvizturo-tukorfurogep'],
            'hungarian capitals' => ['ÁÉÍÓÖŐÚÜŰ', 'aeiooouuu'],
            'url words' => ['Árlista', 'arlista'],
            'phrase' => ['Ajándék Ötletek', 'ajandek-otletek'],
            'punctuation and dashes' => ['Szemkörnyék ápolás – őszi ajánlat!', 'szemkornyek-apolas-oszi-ajanlat'],
            'other latin' => ['Café Müller, Œuvre, Straße', 'cafe-muller-oeuvre-strasse'],
            'apostrophe' => ["rock'n'roll", 'rock-n-roll'],
            'numbers' => ['10 000 Ft-os ajánlat', '10-000-ft-os-ajanlat'],
            'underscore' => ['a_b', 'a-b'],
            'slash' => ['a/b', 'a-b'],
            'cyrillic' => ['Привет világ', 'privet-vilag'],
            'chinese' => ['美容 kezelés', 'mei-rong-kezeles'],
            'greek' => ['Αθήνα', 'athena'],
            'emoji is dropped' => ['Kezelés 💆', 'kezeles'],
            'trimmed' => ['  --Árlista--  ', 'arlista'],
            'only separators' => ['???', ''],
            'empty' => ['', ''],
        ];
    }

    public function testDefaultWhenNothingIsLeft(): void
    {
        $slugifier = new Slugifier();

        $this->assertSame('x', $slugifier->slugify('???', 'x'));
        $this->assertSame('x', $slugifier->slugify(null, 'x'));
        $this->assertSame('', $slugifier->slugify(null));
    }

    public function testCustomDelimiter(): void
    {
        $this->assertSame('ajandek_otletek', new Slugifier()->slugify('Ajándék Ötletek', '', ["'"], '_'));
    }

    public function testCustomReplaceCharacters(): void
    {
        $this->assertSame('a-b-c', new Slugifier()->slugify('a+b+c', '', ['+']));
    }

    public function testResultDoesNotDependOnTheLocale(): void
    {
        $before = setlocale(LC_ALL, '0');
        setlocale(LC_ALL, 'C');

        try {
            $this->assertSame('arvizturo-tukorfurogep', new Slugifier()->slugify('Árvíztűrő tükörfúrógép'));
        } finally {
            setlocale(LC_ALL, $before);
        }
    }

    public function testSlugIsAlwaysAscii(): void
    {
        $slug = new Slugifier()->slugify('Ǆ ǆ ẞ ſ ŉ ŀ Æ ø đ');

        $this->assertMatchesRegularExpression('~^[a-z0-9-]+$~', $slug);
    }
}
