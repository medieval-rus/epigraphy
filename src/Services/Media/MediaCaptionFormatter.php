<?php

declare(strict_types=1);

namespace App\Services\Media;

use App\Persistence\Entity\Media\File;

final class MediaCaptionFormatter
{
    public function format(File $file): string
    {
        return $this->formatData([
            'file_name'=>$file->getFileName(), 'description'=>$file->getDescription(),
            'source_type'=>$file->getSourceType(), 'source_publication_id'=>$file->getSourcePublication()?->getId(),
            'short_name'=>$file->getSourcePublication()?->getShortName(), 'source_pages'=>$file->getSourcePages(),
            'source_number'=>$file->getSourceNumber(), 'source_institution'=>$file->getSourceInstitution(),
            'source_inventory_number'=>$file->getSourceInventoryNumber(), 'original_author'=>$file->getOriginalAuthor(),
            'source_date'=>$file->getSourceDate(), 'source_note'=>$file->getSourceNote(),
        ]);
    }

    public function formatData(array $row): string
    {
        $escape = static fn(?string $v): string => htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
        $parts = [];
        if (($row['source_type'] ?? null) === 'publication' && !empty($row['source_publication_id'])) {
            $label = $row['short_name'];
            if ($row['source_pages'] !== '') { $label .= ', с. '.$row['source_pages']; }
            if ($row['source_number'] !== '') { $label .= ', № '.$row['source_number']; }
            $parts[] = '<a data-bibliography-id="'.(int)$row['source_publication_id'].'" href="/epigraphy/bibliography/record/list#'.rawurlencode($row['short_name']).'">'.$escape($label).'</a>';
        } elseif (in_array($row['source_type'] ?? null, ['museum', 'personal'], true)) {
            if ($row['source_type'] === 'museum') {
                $parts[] = $escape($row['source_institution']);
                if ($row['source_inventory_number']) { $parts[] = 'инв. № '.$escape($row['source_inventory_number']); }
            }
            if ($row['original_author']) {
                $parts[] = (str_starts_with($row['file_name'] ?? '', 'drawing_') ? 'Прорись ' : 'Фото ').$escape($row['original_author']);
            }
            if ($row['source_date']) { $parts[] = $escape($row['source_date']); }
            if ($row['source_note']) { $parts[] = $escape($row['source_note']); }
        } elseif (($row['source_type'] ?? null) === 'other' && trim($row['source_note'] ?? '') !== '') {
            $parts[] = $escape($row['source_note']);
        }
        $citation = $parts ? '('.implode('; ', $parts).')' : (($row['source_type'] ?? null) === 'other' ? '' : 'Источник требует уточнения');
        $text = trim($row['description'] ?? '');
        if ($citation === '') { return $text; }
        if ($text === '') { return $citation; }
        if (preg_match('~(?:\s|&nbsp;|<br\s*/?>)*(</(?:p|div)>)\s*$~iu', $text, $ending, PREG_OFFSET_CAPTURE)) {
            return substr($text, 0, $ending[0][1]).' '.$citation.$ending[1][0];
        }
        return preg_replace('~(?:\s|&nbsp;|<br\s*/?>)+$~iu', '', $text).' '.$citation;
    }
}
