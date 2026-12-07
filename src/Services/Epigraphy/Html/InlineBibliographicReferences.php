<?php

declare(strict_types=1);

namespace App\Services\Epigraphy\Html;

/** Keeps descriptive citations inline, with consistent labels and sentence punctuation. */
final class InlineBibliographicReferences
{
    public static function normalize(string $html): string
    {
        if (!str_contains($html, 'bibliography/record/list')) {
            return $html;
        }
        $html = self::inlineLocators($html);
        preg_match_all('~<p\b[^>]*>((?:(?!<p\b).)*?)</p>~isu', $html, $paragraphs, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $offsetChange = 0;
        foreach ($paragraphs as $paragraph) {
            $citation = trim($paragraph[1][0]);
            if (!self::isCitationOnly($citation)) {
                continue;
            }
            $start = $paragraph[0][1] + $offsetChange;
            $prefix = substr($html, 0, $start);
            $prefix = (string) preg_replace('~(?:<p\b[^>]*>(?:\s|&nbsp;|<br\s*/?>)*</p>\s*)+$~iu', '', $prefix);
            // Only remove the boundary immediately before an unambiguous citation.
            // All preceding paragraphs and inline formatting remain byte-for-byte intact.
            if (!preg_match('~(?:\s|&nbsp;|<br\s*/?>)*</p>\s*$~iu', $prefix, $ending, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            $head = substr($prefix, 0, $ending[0][1]);
            if (trim(html_entity_decode(strip_tags($head), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === '') {
                continue;
            }
            $updated = $head.' '.$citation.'</p>'.substr($html, $start + strlen($paragraph[0][0]));
            $offsetChange += strlen($updated) - strlen($html);
            $html = $updated;
        }
        $html = preg_replace_callback('~(<a\b[^>]*>)(.*?)(</a>)~isu', static function (array $match): string {
            if (!preg_match('~\bhref\s*=\s*([\x22\x27])(.*?)\1~isu', $match[1], $attribute)) { return $match[0]; }
            // Read the fragment before parse_url: locale-dependent URL sanitizing can alter raw Cyrillic bytes.
            $address = explode('#', html_entity_decode($attribute[2], ENT_QUOTES | ENT_HTML5, 'UTF-8'), 2);
            $url = parse_url($address[0]);
            if (($url['path'] ?? '') !== '/epigraphy/bibliography/record/list') { return $match[0]; }
            $text = html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $label = BibliographicCitationLabel::format($text, rawurldecode($address[1] ?? ''));
            if ($label === $text) { return $match[0]; }
            return $match[1].htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').$match[3];
        }, $html);
        return self::normalizePunctuation($html);
    }

    /** Reunites page ranges/lists that were accidentally split by the closing anchor tag. */
    public static function inlineLocators(string $html): string
    {
        return preg_replace_callback('~(<a\b[^>]*>)(.*?)(</a>)([^<()\]]*)~isu', static function (array $match): string {
            if (!str_contains($match[1], '/epigraphy/bibliography/record/list')) { return $match[0]; }
            $tail = html_entity_decode($match[4], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (!preg_match('/^[\s\p{Z}]*(?:[,;][\s\p{Z}]*(?:с\.|стр\.|табл\.|рис\.|ил\.|сноска|схема|\d)|[–—−-][\s\p{Z}]*\d|\d)/u', $tail)
                || !preg_match('/^(?:[\s\p{Z}\d,;:.–—−№-]|с\.|стр\.|табл\.|рис\.|ил\.|сноска|схема|ср\.|и|[IVXLCDMІХС])+$/iu', $tail)) {
                return $match[0];
            }
            $separator = '';
            if (preg_match('/([,;](?:\s|&nbsp;)*)$/u', $match[4], $ending)) {
                $separator = $ending[1];
                $tail = html_entity_decode(substr($match[4], 0, -strlen($separator)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            $text = html_entity_decode(strip_tags($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8').$tail;
            return $match[1].htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').$match[3].$separator;
        }, $html);
    }

    private static function normalizePunctuation(string $html): string
    {
        // Flatten visible characters while retaining their exact positions in the original HTML.
        $plain = '';
        $positions = [];
        preg_match_all('~<a\b[^>]*>.*?</a>|<[^>]*>|&(?:\#[xX][0-9a-fA-F]+|\#\d+|[a-zA-Z][a-zA-Z0-9]+);|.~us', $html, $tokens, PREG_OFFSET_CAPTURE);
        foreach ($tokens[0] as [$token, $offset]) {
            if (preg_match('~^<a\b~i', $token) && str_contains($token, '/epigraphy/bibliography/record/list')) {
                $value = "\x01";
            } elseif (preg_match('~^<a\b~i', $token)) {
                $value = html_entity_decode(strip_tags($token), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            } elseif ($token[0] === '<') {
                $value = preg_match('~^</?(?:p|div|br|li|blockquote|h[1-6])\b~i', $token) ? "\n" : '';
            } else {
                $value = html_entity_decode($token, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
            preg_match_all('/./us', $value, $characters);
            foreach ($characters[0] as $character) {
                $positions[strlen($plain)] = [$offset, $offset + strlen($token)];
                $plain .= $character;
            }
        }
        $space = '[\t \p{Z}]*';
        $group = '[\[(]'.$space.'(?:(?:см|ср)\.:?'.$space.')?\x01(?:'.$space.'[;,]'.$space.'\x01)*'.$space.'[)\]]';
        preg_match_all('~'.$group.'(?:'.$space.$group.')*~u', $plain, $groups, PREG_OFFSET_CAPTURE);
        $edits = [];
        foreach ($groups[0] as [$groupText, $start]) {
            $end = $start + strlen($groupText);
            $prefix = substr($plain, 0, $start);
            $moveDot = false;
            if (preg_match('/\.([»”’\x22\x27)\]]*)[\t \p{Z}]*$/u', $prefix, $dot, PREG_OFFSET_CAPTURE)) {
                $dotOffset = $dot[0][1];
                $word = substr($prefix, 0, $dotOffset);
                $abbreviation = preg_match('/(?:(?i:\b(?:гг?|вв?|см|ср|ст|т|д|п|н|э|е|с|л|др|ок|рис|ил|табл))|\b[А-ЯA-Z])$/u', $word);
                if (!$abbreviation && !str_ends_with($word, '.')) {
                    [$from, $to] = $positions[$dotOffset];
                    $edits[$from] = [$to, ''];
                    $moveDot = true;
                }
            }
            $suffix = substr($plain, $end);
            $terminal = preg_match('/^[\t \p{Z}]*(?:\n|$)/u', $suffix);
            if (($moveDot || $terminal) && !preg_match('/^[\t \p{Z}]*[.!?…]/u', $suffix)) {
                $at = $positions[$end - 1][1];
                $edits[$at] = [$at, '.'];
            }
        }
        krsort($edits);
        foreach ($edits as $from => [$to, $replacement]) {
            $html = substr($html, 0, $from).$replacement.substr($html, $to);
        }
        return $html;
    }

    private static function isCitationOnly(string $html): bool
    {
        $document = new \DOMDocument();
        $previous = libxml_use_internal_errors(true);
        try {
            $document->loadHTML('<html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            $body = $document->getElementsByTagName('body')->item(0);
            if (!$body) { return false; }
            foreach ($body->getElementsByTagName('*') as $element) {
                if (!in_array($element->tagName, ['a', 'span', 'em', 'strong', 'i', 'b', 'u', 's', 'small', 'sup', 'sub'], true)) { return false; }
            }
            $links = iterator_to_array($body->getElementsByTagName('a'));
            if ($links === []) { return false; }
            foreach ($links as $link) {
                $path = parse_url($link->getAttribute('href'), PHP_URL_PATH);
                if ($path !== '/epigraphy/bibliography/record/list' || trim($link->textContent) === '') { return false; }
            }
            foreach ($links as $link) { $link->parentNode->removeChild($link); }
            return preg_match('/^[\s\p{Z}()\[\],;:.]*$/u', $body->textContent) === 1;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
