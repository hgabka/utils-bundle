<?php

namespace Hgabka\UtilsBundle\Tests\AdminList;

use ArrayIterator;
use ArrayObject;
use DateTime;
use DateTimeImmutable;
use Hgabka\UtilsBundle\AdminList\Configurator\AbstractAdminListConfigurator;
use Iterator;
use Pagerfanta\Pagerfanta;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;

/**
 * @coversNothing
 */
class GetStringValueTest extends TestCase
{
    public static function values(): iterable
    {
        yield 'immutable date' => [new DateTimeImmutable('2026-12-08 12:34:56'), '2026-12-08 12:34:56'];
        yield 'mutable date' => [new DateTime('2026-12-08 12:34:56'), '2026-12-08 12:34:56'];
        yield 'null' => [null, ''];
        yield 'number' => [42, '42'];
        yield 'float' => [1.5, '1.5'];
        yield 'text' => ['abc', 'abc'];
        yield 'list' => [['a', 'b'], 'a, b'];
        yield 'stringable' => [new class implements Stringable {
            public function __toString(): string
            {
                return 'named';
            }
        }, 'named'];
        yield 'object without text' => [new ArrayObject(), ''];
    }

    #[DataProvider('values')]
    public function testTheValueOfAColumnBecomesAText(mixed $value, string $expected): void
    {
        $this->assertSame($expected, $this->configurator()->getStringValue(['col' => $value], 'col'));
    }

    public function testABooleanBecomesAnIcon(): void
    {
        $this->assertStringContainsString('fa-check', $this->configurator()->getStringValue(['col' => true], 'col'));
        $this->assertStringContainsString('fa-ban', $this->configurator()->getStringValue(['col' => false], 'col'));
    }

    private function configurator(): AbstractAdminListConfigurator
    {
        return new class extends AbstractAdminListConfigurator {
            public function getBundleName(): string
            {
                return 'x';
            }

            public function getEntityName(): string
            {
                return 'x';
            }

            public function getEntityClass(): string
            {
                return 'x';
            }

            public function buildFields(): void
            {
            }

            public function getEditUrlFor($item): array
            {
                return [];
            }

            public function getDeleteUrlFor($item): array
            {
                return [];
            }

            public function getCount(): int
            {
                return 0;
            }

            public function getItems(): iterable
            {
                return [];
            }

            public function getPagerfanta(): ?Pagerfanta
            {
                return null;
            }

            public function getIterator(): Iterator
            {
                return new ArrayIterator([]);
            }
        };
    }
}
