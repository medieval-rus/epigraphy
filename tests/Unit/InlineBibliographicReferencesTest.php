<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\Epigraphy\Html\InlineBibliographicReferences;
use PHPUnit\Framework\TestCase;

final class InlineBibliographicReferencesTest extends TestCase
{
    private const SOURCE = '<a data-bibliography-id="7" href="/epigraphy/bibliography/record/list#Источник">Источник, с. 169</a>';
    private const LINK = '<a data-bibliography-id="7" href="/epigraphy/bibliography/record/list#Источник">Источник: 169</a>';

    public function testCitationJoinsLastParagraphAndPreservesFormattingAndLink(): void
    {
        $text = '<p>Первый абзац.</p>'."\r\n".'<p><em>Рубеж</em> XII–XIII веков.</p>';
        $expected = '<p>Первый абзац.</p>'."\r\n".'<p><em>Рубеж</em> XII–XIII веков ('.self::LINK.').</p>';
        self::assertSame($expected, InlineBibliographicReferences::normalize($text.'<p>('.self::SOURCE.')</p>'));
        self::assertSame($expected, InlineBibliographicReferences::normalize($expected));
    }

    public function testEachCitationStaysWithItsTextAndTrailingBreakIsRemoved(): void
    {
        $html = '<p>А.<br /></p><p>('.self::LINK.')</p><p>Б.</p><p>('.self::LINK.')</p>';
        self::assertSame('<p>А. ('.self::LINK.').</p><p>Б. ('.self::LINK.').</p>', InlineBibliographicReferences::normalize($html));
        self::assertSame('<p>А. ('.self::LINK.') ('.self::LINK.').</p>', InlineBibliographicReferences::normalize('<p>А.</p><p>('.self::LINK.')</p><p>('.self::LINK.')</p>'));
        self::assertSame('<p>А. ('.self::LINK.').</p>', InlineBibliographicReferences::normalize('<p>А.</p><p>&nbsp;<br /></p><p>('.self::LINK.')</p>'));
    }

    public function testOrdinaryParagraphsAndUnrelatedOrUnattributedLinksRemainUnchanged(): void
    {
        foreach ([
            '<p>А.</p><p>(<a href="https://example.org">Сайт</a>)</p>',
            '<p>А.</p><p>Б.</p>',
        ] as $html) {
            self::assertSame($html, InlineBibliographicReferences::normalize($html));
        }
    }

    public function testPeriodsMoveAcrossFormattingButAbbreviationsRemain(): void
    {
        foreach ([
            ['<p><em>Предложение.</em> ('.self::SOURCE.')</p>', '<p><em>Предложение</em> ('.self::LINK.').</p>'],
            ['<p>«Предложение.» ('.self::SOURCE.'). Далее.</p>', '<p>«Предложение» ('.self::LINK.'). Далее.</p>'],
            ['<p>В XII в. ('.self::SOURCE.')</p>', '<p>В XII в. ('.self::LINK.').</p>'],
            ['<p>В 1200 г. ('.self::SOURCE.')</p>', '<p>В 1200 г. ('.self::LINK.').</p>'],
            ['<p>Сказал я. ('.self::SOURCE.')</p>', '<p>Сказал я ('.self::LINK.').</p>'],
            ['<p>См. ('.self::SOURCE.') далее.</p>', '<p>См. ('.self::LINK.') далее.</p>'],
            ['<p>Текст ('.self::SOURCE.'; '.self::SOURCE.')</p>', '<p>Текст ('.self::LINK.'; '.self::LINK.').</p>'],
            ['<p>'.self::SOURCE.' предлагал датировать XII в.</p>', '<p>'.self::LINK.' предлагал датировать XII в.</p>'],
        ] as [$before, $expected]) {
            self::assertSame($expected, InlineBibliographicReferences::normalize($before));
            self::assertSame($expected, InlineBibliographicReferences::normalize($expected));
        }
    }

    public function testAllSevenCurrentDescriptionSettersNormalizeCitations(): void
    {
        $inscription = new \App\Persistence\Entity\Epigraphy\Inscription();
        foreach (['Comment', 'DateInText', 'NonStratigraphicalDate', 'HistoricalDate', 'PlaceOnCarrier', 'Origin', 'DateExplanation'] as $field) {
            $inscription->{'set'.$field}('<p>Предложение. ('.self::SOURCE.')</p>');
            self::assertSame('<p>Предложение ('.self::LINK.').</p>', $inscription->{'get'.$field}());
        }
    }

    public function testSplitRangesAndPageListsBecomePartOfTheSameLink(): void
    {
        $link=static fn(string $text):string=>'<a href="/epigraphy/bibliography/record/list#Зализняк%202000">'.$text.'</a>';
        foreach ([
            ['<p>Текст. ('.$link('Зализняк 2000, 152').'&ndash;153, № 3)</p>', '<p>Текст ('.$link('Зализняк 2000: 152–153').').</p>'],
            ['<p>Текст ['.$link('Зализняк 2000, 2').'47].</p>', '<p>Текст ['.$link('Зализняк 2000: 247').'].</p>'],
            ['<p>Текст (см.:&nbsp;'.$link('Зализняк 2000').', с. 152, 156, 158, 180).</p>', '<p>Текст (см.:&nbsp;'.$link('Зализняк 2000: 152, 156, 158, 180').').</p>'],
        ] as [$before,$expected]) {
            self::assertSame($expected,InlineBibliographicReferences::normalize($before));
            self::assertSame($expected,InlineBibliographicReferences::normalize($expected));
        }
    }
}
