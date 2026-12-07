<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Persistence\Entity\Bibliography\BibliographicRecord;
use App\Services\Epigraphy\Bibliography\LiteratureList;
use PHPUnit\Framework\TestCase;

final class LiteratureListTest extends TestCase
{
    private function publication(int $id, string $name = 'Михеев 2012в'): BibliographicRecord
    {
        $source = (new BibliographicRecord())->setShortName($name);
        (new \ReflectionProperty(BibliographicRecord::class, 'id'))->setValue($source, $id);

        return $source;
    }

    public function testInterpretationAndImageProduceOneLinkWithTheKnownPage(): void
    {
        $source = $this->publication(198);
        self::assertSame([
            ['source' => $source, 'pages' => '19', 'number' => null],
        ], LiteratureList::groupByPublication([
            ['source' => $source, 'pages' => null, 'number' => null],
            ['source' => $source, 'pages' => '19', 'number' => ''],
        ]));
    }

    public function testAllDistinctLocatorsSurviveWithoutRepeatingThePublication(): void
    {
        $source = $this->publication(198);
        $records = [
            ['source' => $source, 'pages' => '12–14', 'number' => '3'],
            ['source' => $this->publication(198), 'pages' => ' 19 ', 'number' => '4–5'],
            ['source' => $source, 'pages' => '19', 'number' => '3'],
            ['source' => $source, 'pages' => ' ', 'number' => null],
        ];
        $grouped = LiteratureList::groupByPublication($records);
        self::assertSame([
            ['source' => $source, 'pages' => '12–14, 19', 'number' => '3, 4–5'],
        ], $grouped);
        self::assertSame($grouped, LiteratureList::groupByPublication($grouped));
    }

    public function testDifferentPublicationIdsStaySeparateEvenWithTheSameShortName(): void
    {
        $first = $this->publication(198);
        $second = $this->publication(199);
        $records = [
            ['source' => $first, 'pages' => null, 'number' => null],
            ['source' => $second, 'pages' => '0', 'number' => '0'],
        ];
        self::assertSame($records, LiteratureList::groupByPublication($records));
        self::assertSame([], LiteratureList::groupByPublication([]));
    }
}
