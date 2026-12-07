<?php

declare(strict_types=1);

namespace App\Services\Epigraphy;

final class ReadingGroups
{
    /**
     * Keep the first occurrence and its order. Compare stored strings without normalization.
     *
     * @template T
     * @param list<T> $readings
     * @param callable(T): string $text
     * @return list<non-empty-list<T>>
     */
    public static function byText(array $readings, callable $text): array
    {
        $groups = $positions = [];
        foreach ($readings as $reading) {
            // A prefix keeps numeric strings from becoming integer array keys.
            $key = 'text:'.$text($reading);
            if (!isset($positions[$key])) {
                $positions[$key] = count($groups);
                $groups[] = [];
            }
            $groups[$positions[$key]][] = $reading;
        }

        return $groups;
    }
}
