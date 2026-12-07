<?php

declare(strict_types=1);

namespace App\Services\Epigraphy;

use App\Models\StringActualValue;
use App\Persistence\Entity\Bibliography\BibliographicRecord;
use App\Persistence\Entity\Media\File;
use App\Services\Epigraphy\ActualValue\Formatter\ActualValueFormatterInterface;
use App\Services\Epigraphy\Bibliography\LiteratureList;
use App\Services\Media\MediaCaptionFormatter;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use RuntimeException;

final class RussianCardData
{
    public function __construct(
        private Connection $connection,
        private EntityManagerInterface $entityManager,
        private ActualValueFormatterInterface $readingFormatter,
        private MediaCaptionFormatter $mediaFormatter,
        private string $currentSchema
    ) {
    }

    public function forInscription(int $id): array
    {
        $fields = $this->fields($id);

        return [
            'fullCardFields' => $fields,
            'fullLiterature' => $this->literature($id, $fields),
            'fullReadings' => $this->readings($id),
            'fullMedia' => $this->media($id),
        ];
    }

    private function schema(): string
    {
        return $this->connection->getDatabasePlatform()->quoteSingleIdentifier(
            $this->currentSchema ?: $this->connection->getDatabase()
        );
    }

    /** Match the pilot: preserve HTML paragraphs and explicit breaks, format legacy plain lines. */
    private function richText(?string $value): string
    {
        $value = $value ?? '';
        return preg_match('~<(?:p|br|div|blockquote|h[1-6]|ul|ol|li|dl|pre|table|hr)(?=[\s/>])~i', $value)
            ? $value : nl2br($value);
    }

    /** Read the same current Russian fields for public cards and protected previews. */
    private function fields(int $id): array
    {
        $schema = $this->schema();
        $row = $this->connection->fetchAssociative("SELECT i.*,p.name preservation_name FROM $schema.inscription i
            LEFT JOIN $schema.preservation_state p ON p.id=i.preservation_state_id WHERE i.id=?", [$id]);
        if (!$row) {
            throw new RuntimeException('Inscription is missing.');
        }
        $escape = static fn (?string $value): string => htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
        $fields = ['conventionalDate' => $escape($row['conventional_date']),
            'description' => nl2br($escape($row['description'])),'preservationStates' => $escape($row['preservation_name'])];
        foreach (['placeOnCarrier' => 'place_on_carrier','nonStratigraphicalDate' => 'non_stratigraphical_date',
            'dateInText' => 'date_in_text','historicalDate' => 'historical_date','origin' => 'origin',
            'dateExplanation' => 'date_explanation','comment' => 'comment'] as $name => $column) {
            $fields[$name] = $this->richText($row[$column]);
        }
        foreach (['alphabets' => 'alphabet','writingMethods' => 'writing_method'] as $name => $table) {
            $names = $this->connection->fetchFirstColumn("SELECT t.name FROM $schema.$table t JOIN $schema.inscription_$table r ON r.{$table}_id=t.id WHERE r.inscription_id=? ORDER BY t.id", [$id]);
            $fields[$name] = implode(', ', array_map($escape, $names));
        }
        $names = $this->connection->fetchFirstColumn("SELECT m.name FROM $schema.material m JOIN $schema.carrier_material r ON r.material_id=m.id WHERE r.carrier_id=? ORDER BY m.id", [$row['carrier_id']]);
        $fields['materials'] = implode(', ', array_map($escape, $names));
        return $fields;
    }

    /** Include publication sources of visible media and references in descriptions, as in the pilot. */
    private function literature(int $id, array $fields): array
    {
        $schema = $this->schema();
        $records = [];
        $known = [];
        $keys = [];
        $add = function (int $sourceId, ?string $pages, ?string $number) use (&$records, &$known, &$keys): void {
            $key = serialize([$sourceId, $pages, $number]);
            if (isset($keys[$key])) {
                return;
            }
            $source = $this->entityManager->find(BibliographicRecord::class, $sourceId);
            if (!$source) {
                return;
            }
            $records[] = ['source' => $source,'pages' => $pages,'number' => $number];
            $known[$sourceId] = true;
            $keys[$key] = true;
        };
        foreach ($this->connection->fetchAllAssociative("SELECT source_id,page_numbers_in_source pages,number_in_source number FROM $schema.interpretation WHERE inscription_id=? AND source_id IS NOT NULL ORDER BY id", [$id]) as $r) {
            $add($r['source_id'], $r['pages'], $r['number']);
        }
        foreach ($this->connection->fetchAllAssociative("SELECT DISTINCT f.source_publication_id source_id,f.source_pages pages,f.source_number number FROM $schema.inscription_media m JOIN $schema.file f ON f.id=m.file_id WHERE m.inscription_id=? AND m.is_shown_on_site=1 AND f.source_type='publication'", [$id]) as $r) {
            $add($r['source_id'], $r['pages'] !== '' ? $r['pages'] : null, $r['number'] !== '' ? $r['number'] : null);
        }
        $ids = $names = [];
        $texts = [];
        foreach (['placeOnCarrier', 'nonStratigraphicalDate', 'dateInText', 'historicalDate', 'origin', 'dateExplanation', 'comment'] as $field) {
            $texts[] = $fields[$field];
        }
        $carrier = $this->connection->fetchAssociative("SELECT c.characteristics,c.material_description,c.stratigraphical_date,c.find_circumstances,c.archaeology,c.previous_storage,c.storage_localization FROM $schema.carrier c JOIN $schema.inscription i ON i.carrier_id=c.id WHERE i.id=?", [$id]);
        foreach ($carrier ?: [] as $text) {
            $texts[] = $text;
        }
        foreach (array_unique($texts) as $text) {
            if (!$text) {
                continue;
            }
            $document = new \DOMDocument();
            $previous = libxml_use_internal_errors(true);
            try {
                $document->loadHTML('<?xml encoding="UTF-8">'.$text, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                foreach ($document->getElementsByTagName('a') as $link) {
                    $bib = $link->getAttribute('data-bibliography-id');
                    if (ctype_digit($bib)) {
                        $ids[] = (int)$bib;
                    }
                    $url = parse_url($link->getAttribute('href'));
                    if (is_array($url) && ($url['path'] ?? '') === '/epigraphy/bibliography/record/list' && isset($url['fragment'])) {
                        $names[] = rawurldecode($url['fragment']);
                    }
                }
            } finally {
                libxml_clear_errors();
                libxml_use_internal_errors($previous);
            }
        }
        if ($ids || $names) {
            foreach ($this->connection->executeQuery("SELECT id FROM $schema.bibliography__bibliographic_record WHERE id IN (?) OR short_name IN (?)", [$ids,$names], [Connection::PARAM_INT_ARRAY,Connection::PARAM_STR_ARRAY])->fetchFirstColumn() as $sourceId) {
                if (!isset($known[$sourceId])) {
                    $add($sourceId, null, null);
                }
            }
        }
        return LiteratureList::groupByPublication($records);
    }

    /** Present the migrated readings with the historical epigraphic text parser and the pilot's per-field ordering. */
    private function readings(int $id): array
    {
        $schema = $this->schema();
        $rows = $this->connection->fetchAllAssociative("SELECT p.*,b.short_name,b.year FROM $schema.interpretation p
            LEFT JOIN $schema.bibliography__bibliographic_record b ON b.id=p.source_id
            WHERE p.inscription_id=? ORDER BY COALESCE(b.year,2147483647),p.id", [$id]);
        $choices = $this->connection->fetchAllKeyValue("SELECT field_key,interpretation_id FROM $schema.inscription_field_preference WHERE inscription_id=?", [$id]);
        $hasText = static fn (?string $value): bool => preg_match('/[^\s\p{Z}]/u', html_entity_decode(strip_tags($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === 1;
        $source = static function (array $row): ?array {
            if ($row['authorship'] === 'unresolved') {
                return ['label' => 'Источник требует уточнения'];
            }
            if ($row['authorship'] === 'collective') {
                return null;
            }
            $label = $row['short_name'];
            if ($row['page_numbers_in_source']) {
                $label .= ', с. '.$row['page_numbers_in_source'];
            }
            if ($row['number_in_source']) {
                $label .= ', № '.$row['number_in_source'];
            }
            return ['label' => $label, 'href' => '/epigraphy/bibliography/record/list#'.rawurlencode($row['short_name']), 'id' => $row['source_id']];
        };
        $groups = [];
        foreach (['text','transliteration','reconstruction','normalization','translation','interpretationComment'] as $field) {
            $groups[$field] = [];
            $column = $field === 'interpretationComment' ? 'interpretation_comment' : $field;
            $preferred = $choices[$field] ?? null;
            $fieldRows = $field === 'text'
                ? ReadingOrder::texts($rows, static fn (array $row): array => [
                    'collective' => $row['authorship'] === 'collective',
                    'year' => $row['year'] === null ? null : (int) $row['year'],
                    'preferred' => $row['id'] === $preferred,
                    'id' => (int) $row['id'],
                ])
                : $rows;
            foreach ($fieldRows as $row) {
                if (!$hasText($row[$column])) {
                    continue;
                }
                if ($field === 'interpretationComment' && ($hasText($row['text']) || $hasText($row['reconstruction']))) {
                    continue;
                }
                $item = [
                    'id' => $row['id'], 'preferred' => $row['id'] === $preferred,
                    'html' => $field === 'text' ? $this->readingFormatter->format(new StringActualValue($row[$column], null, false), 'original-text') : $this->richText($row[$column]),
                    'source' => $field === 'interpretationComment' && $row['authorship'] === 'publication' ? null : $source($row),
                ];
                if ($field === 'text') {
                    $item['rawText'] = $row['text'];
                }
                if ($field === 'text' && $hasText($row['interpretation_comment'])) {
                    $item['comment'] = $this->richText($row['interpretation_comment']);
                    $item['commentPreferred'] = $row['id'] === ($choices['interpretationComment'] ?? null);
                }
                if ($field === 'reconstruction' && !$hasText($row['text']) && $hasText($row['interpretation_comment'])) {
                    $item['comments'] = [[
                        'id' => $row['id'], 'html' => $this->richText($row['interpretation_comment']),
                        'preferred' => $row['id'] === ($choices['interpretationComment'] ?? null),
                    ]];
                }
                if ($item['preferred'] && $field !== 'text') {
                    array_unshift($groups[$field], $item);
                } else {
                    $groups[$field][] = $item;
                }
            }
            if ($field === 'text') {
                $merged = [];
                foreach (ReadingGroups::byText($groups[$field], static fn (array $item): string => $item['rawText']) as $members) {
                    $item = $members[0];
                    $item['ids'] = array_column($members, 'id');
                    $item['sources'] = $item['comments'] = [];
                    $knownSources = [];
                    foreach ($members as $member) {
                        $sourceKey = serialize($member['source']);
                        if ($member['source'] && !isset($knownSources[$sourceKey])) {
                            $item['sources'][] = $member['source'];
                            $knownSources[$sourceKey] = true;
                        }
                        if (isset($member['comment'])) {
                            $item['comments'][] = ['id' => $member['id'], 'html' => $member['comment'], 'preferred' => $member['commentPreferred']];
                        }
                    }
                    unset($item['rawText'], $item['comment'], $item['commentPreferred']);
                    $merged[] = $item;
                }
                $groups[$field] = $merged;
            }
        }
        return $groups;
    }

    private function media(int $id): array
    {
        $schema = $this->schema();
        $result = ['photos' => [], 'drawings' => []];
        $rows = $this->connection->fetchAllAssociative("SELECT m.role,m.file_id,f.*,b.short_name
            FROM $schema.inscription_media m JOIN $schema.file f ON f.id=m.file_id
            LEFT JOIN $schema.bibliography__bibliographic_record b ON b.id=f.source_publication_id
            WHERE m.inscription_id=? AND m.is_shown_on_site=1 ORDER BY m.id", [$id]);
        foreach ($rows as $row) {
            $caption = $this->mediaFormatter->formatData($row);
            $result[$row['role']][] = ['file' => $this->entityManager->find(File::class,$row['file_id']),'description' => trim($caption)];
        }
        return $result;
    }
}
