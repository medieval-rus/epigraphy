<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\Epigraphy\ReadingGroups;
use PHPUnit\Framework\TestCase;

final class ReadingGroupsTest extends TestCase
{
    public function testOnlyExactStoredStringsMergeAndEveryMemberKeepsItsOrder(): void
    {
        $texts = ['Текст', 'Текст ', "Текст\n", "Текст\r\n", 'текст', '«Текст»', 'Текст', '1', '01', '1', "й", "и\u{0306}"];
        $readings = [];
        foreach ($texts as $id => $text) {
            $readings[] = ['id' => $id, 'text' => $text];
        }

        $groups = ReadingGroups::byText($readings, static fn (array $reading): string => $reading['text']);

        self::assertSame([[0, 6], [1], [2], [3], [4], [5], [7, 9], [8], [10], [11]], array_map(static fn (array $group): array => array_column($group, 'id'), $groups));
        self::assertSame([], ReadingGroups::byText([], static fn (array $reading): string => $reading['text']));
    }

    public function testEqualVisibleTextWithDifferentStoredMarkupDoesNotMerge(): void
    {
        $readings = [['text' => 'Текст'], ['text' => '<p>Текст</p>'], ['text' => 'Те&#1082;ст']];

        self::assertCount(3, ReadingGroups::byText($readings, static fn (array $reading): string => $reading['text']));
    }
}
