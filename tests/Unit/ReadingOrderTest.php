<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\Epigraphy\ReadingOrder;
use PHPUnit\Framework\TestCase;

final class ReadingOrderTest extends TestCase
{
    public function testCollectivePrecedesEvenPreferredPublicationsAndYearsDescend(): void
    {
        $rows = [
            ['id'=>1, 'collective'=>false, 'year'=>1900, 'preferred'=>true],
            ['id'=>2, 'collective'=>false, 'year'=>2020, 'preferred'=>false],
            ['id'=>3, 'collective'=>true, 'year'=>1800, 'preferred'=>false],
            ['id'=>4, 'collective'=>false, 'year'=>null, 'preferred'=>true],
            ['id'=>5, 'collective'=>false, 'year'=>2000, 'preferred'=>false],
        ];

        self::assertSame([3, 2, 5, 1, 4], array_column(ReadingOrder::texts($rows, static fn ($row) => $row), 'id'));
        self::assertSame([2, 5, 1, 4], array_column(ReadingOrder::texts(array_values(array_filter($rows, static fn ($row) => !$row['collective'])), static fn ($row) => $row), 'id'));
    }

    public function testTiesKeepThePreferenceThenIdAndIgnoreStaleCollectiveSourceYears(): void
    {
        $rows = [
            ['id'=>2, 'collective'=>true, 'year'=>2025, 'preferred'=>false],
            ['id'=>3, 'collective'=>true, 'year'=>null, 'preferred'=>true],
            ['id'=>5, 'collective'=>false, 'year'=>2000, 'preferred'=>false],
            ['id'=>4, 'collective'=>false, 'year'=>2000, 'preferred'=>false],
            ['id'=>6, 'collective'=>false, 'year'=>2000, 'preferred'=>true],
        ];

        self::assertSame([3, 2, 6, 4, 5], array_column(ReadingOrder::texts($rows, static fn ($row) => $row), 'id'));
    }
}
