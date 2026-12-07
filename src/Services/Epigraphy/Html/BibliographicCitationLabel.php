<?php

declare(strict_types=1);

namespace App\Services\Epigraphy\Html;

/** Formats the existing publication label and page locator without changing its target. */
final class BibliographicCitationLabel
{
    public static function format(string $text, string $fragment = ''): string
    {
        $text = trim(preg_replace('/[\s\p{Z}]+/u', ' ', $text));
        $fragment = mb_check_encoding($fragment, 'UTF-8') ? trim($fragment) : '';
        if ($fragment !== '' && preg_match('~^'.preg_quote($fragment, '~').'(?:\s*[,;:]\s*(.*))?$~u', $text, $match)) {
            $publication = $fragment;
            $locator = $match[1] ?? '';
        } elseif (preg_match('/^(.+?\b[12]\d{3}\p{L}?)(?=[\s,:;]|$)(.*)$/u', $text, $match)) {
            $publication = $match[1];
            $locator = $match[2];
        } else {
            return $text;
        }
        $locator = preg_replace('/\([^)]*\)/u', '', $locator);
        $locator = preg_split('/№/u', $locator, 2)[0];
        // Some historical citations put another page locator after their plate numbers.
        preg_match_all('/\bс(?:тр)?\.\s*(\d+[а-яa-z]?(?:\s*[-–—−]\s*\d+[а-яa-z]?)?(?:\s*[,;]\s*\d+[а-яa-z]?(?:\s*[-–—−]\s*\d+[а-яa-z]?)?)*)/iu', $locator, $explicitPages);
        $leadingExplicit = preg_match('/^[\s,:;]*с(?:тр)?\./u', $locator) === 1;
        $locator = preg_replace('/^[\s,:;]*(?:с(?:тр)?\.\s*)?/u', '', $locator);
        // Read only the leading page list; illustration, plate and inscription numbers are not pages.
        $page = '\d+[а-яa-z]?(?:\s*[-–—−]\s*\d*[а-яa-z]?)?';
        if (!preg_match('/^('.$page.'(?:\s*[,;]\s*'.$page.')*)/iu', $locator, $match)) {
            return $publication;
        }
        $pages = self::normalizeRanges($match[1]);
        $pages = preg_replace('/\s*[,;]\s*/u', ', ', $pages);
        foreach (array_slice($explicitPages[1], $leadingExplicit ? 1 : 0) as $additional) {
            $additional = self::normalizeRanges($additional);
            $additional = preg_replace('/\s*[,;]\s*/u', ', ', $additional);
            $pages .= ', '.$additional;
        }
        return $publication.': '.$pages;
    }

    private static function normalizeRanges(string $pages): string
    {
        return preg_replace_callback('/(\s*)[-–—−](\s*)/u', static fn(array $match): string =>
            $match[1].($match[1] !== '' || $match[2] !== '' ? '—' : '–').$match[2], $pages);
    }
}
