<?php

declare(strict_types=1);

namespace App\Services\Epigraphy\Bibliography;

use App\Persistence\Entity\Bibliography\BibliographicRecord;

final class LiteratureList
{
    /**
     * @param array<array{source: BibliographicRecord, pages: ?string, number: ?string}> $records
     * @return array<array{source: BibliographicRecord, pages: ?string, number: ?string}>
     */
    public static function groupByPublication(array $records): array
    {
        $publications = [];
        foreach ($records as $record) {
            $id = $record['source']->getId();
            if (!isset($publications[$id])) {
                $publications[$id] = ['source' => $record['source'], 'pages' => [], 'number' => []];
            }
            foreach (['pages', 'number'] as $field) {
                $value = trim($record[$field] ?? '');
                if ($value !== '' && !in_array($value, $publications[$id][$field], true)) {
                    $publications[$id][$field][] = $value;
                }
            }
        }

        return array_values(array_map(static fn (array $publication): array => [
            'source' => $publication['source'],
            'pages' => $publication['pages'] ? implode(', ', $publication['pages']) : null,
            'number' => $publication['number'] ? implode(', ', $publication['number']) : null,
        ], $publications));
    }
}
