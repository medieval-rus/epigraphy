<?php

declare(strict_types=1);

namespace App\Services\Epigraphy;

final class ReadingOrder
{
    /**
     * Site readings first, then publications from newest to oldest; undated sources last.
     * An explicit preference only breaks ties within the same authorship and year.
     *
     * @template T
     * @param list<T> $readings
     * @param callable(T): array{collective: bool, year: ?int, preferred: bool, id: ?int} $properties
     * @return list<T>
     */
    public static function texts(array $readings, callable $properties): array
    {
        usort($readings, static function ($a, $b) use ($properties): int {
            $a = $properties($a);
            $b = $properties($b);

            return ($b['collective'] <=> $a['collective'])
                ?: ($a['collective'] ? 0 : (($b['year'] ?? PHP_INT_MIN) <=> ($a['year'] ?? PHP_INT_MIN)))
                ?: ($b['preferred'] <=> $a['preferred'])
                ?: (($a['id'] ?? PHP_INT_MAX) <=> ($b['id'] ?? PHP_INT_MAX));
        });

        return $readings;
    }
}
