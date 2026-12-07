<?php
declare(strict_types=1);

namespace App\Tests\Unit;

use App\Persistence\Entity\Epigraphy\Carrier;
use PHPUnit\Framework\TestCase;

final class CarrierCitationFormattingTest extends TestCase
{
    public function testAllCurrentCarrierDescriptionsKeepTheCitationStyle(): void
    {
        $carrier=new Carrier();
        foreach(Carrier::DESCRIPTION_FIELDS as $field) {
            $carrier->{'set'.ucfirst($field)}('<p>Описание. (<a data-bibliography-id="39" href="/epigraphy/bibliography/record/list#Рыбаков%201964а">Рыбаков 1964а, с. 12-14, № 3</a>)</p>');
            self::assertSame('<p>Описание (<a data-bibliography-id="39" href="/epigraphy/bibliography/record/list#Рыбаков%201964а">Рыбаков 1964а: 12–14</a>).</p>',$carrier->{'get'.ucfirst($field)}());
            $carrier->{'set'.ucfirst($field)}(null);
            self::assertNull($carrier->{'get'.ucfirst($field)}());
        }
    }
}
