<?php
declare(strict_types=1);

namespace App\Tests\Unit;

use App\Services\Epigraphy\Html\BibliographicCitationLabel;
use PHPUnit\Framework\TestCase;

final class BibliographicCitationLabelTest extends TestCase
{
    public function testPageLocatorsKeepTheirPagesAndDropOtherNumbers(): void
    {
        foreach ([
            ['Гиппиус, Михеев 2019б, с. 227-228, ил. 6, 7, № 3', 'Гиппиус, Михеев 2019б: 227–228'],
            ['Гиппиус, Щеголькова 2024, с. 508 (схема VI), 509, 539 (ил. 49), № 83 [N11c]', 'Гиппиус, Щеголькова 2024: 508, 509, 539'],
            ['Высоцкий 1976а, с. 32; XIV: 1, 2, № 107', 'Высоцкий 1976а: 32'],
            ['Рыбаков 1947, с. 56, сноска 6', 'Рыбаков 1947: 56'],
            ['Иванов 2000, № 3', 'Иванов 2000'],
            ['Иванов 2000', 'Иванов 2000'],
            ['Иванов 2000: 168 — 171, 174', 'Иванов 2000: 168 — 171, 174'],
            ['Иванов 2000, с. 168 - 171, № 7', 'Иванов 2000: 168 — 171'],
            ['Иванов 2000, с. 168-171, № 7', 'Иванов 2000: 168–171'],
            ['Иванов 2000: 168—171', 'Иванов 2000: 168–171'],
            ['Иванов 2000: 168 -171', 'Иванов 2000: 168 —171'],
            ['Рождественская 1992, 146–', 'Рождественская 1992: 146–'],
            ['Высоцкий 1976а, 9–12, табл. I, II, 1; с. 52–54, табл. XLV, XLVI', 'Высоцкий 1976а: 9–12, 52–54'],
            ['Высоцкий 1976а, с. 9–12, табл. I, II, 1; с. 52–54, табл. XLV, XLVI', 'Высоцкий 1976а: 9–12, 52–54'],
        ] as [$before, $after]) {
            self::assertSame($after, BibliographicCitationLabel::format($before));
            self::assertSame($after, BibliographicCitationLabel::format($after));
        }
        self::assertSame('НГБ XI: 139', BibliographicCitationLabel::format('НГБ XI, с. 139, № 12', 'НГБ XI'));
        self::assertSame('Шляпкин 1914: 39', BibliographicCitationLabel::format('Шляпкин 1914, 39', 'Шляпкин 1913'));
    }
}
