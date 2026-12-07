<?php

declare(strict_types=1);

/*
 * This file is part of «Epigraphy of Medieval Rus» database.
 *
 * Copyright (c) National Research University Higher School of Economics
 *
 * «Epigraphy of Medieval Rus» database is free software:
 * you can redistribute it and/or modify it under the terms of the
 * GNU General Public License as published by the Free Software Foundation, version 3.
 *
 * «Epigraphy of Medieval Rus» database is distributed
 * in the hope that it will be useful, but WITHOUT ANY WARRANTY; without even
 * the implied warranty of MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.
 * See the GNU General Public License for more details.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code. If you have not received
 * a copy of the GNU General Public License along with
 * «Epigraphy of Medieval Rus» database,
 * see <http://www.gnu.org/licenses/>.
 */

namespace App\Admin\Epigraphy;

use App\Admin\AbstractNamedEntityAdmin;
use App\Form\CarrierCategoryTranslationType;
use Sonata\AdminBundle\Form\FormMapper;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use App\Persistence\Entity\Epigraphy\CarrierCategory;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;

final class CarrierCategoryAdmin extends AbstractNamedEntityAdmin
{
    protected $baseRouteName = 'epigraphy_carrier_category';

    protected $baseRoutePattern = 'epigraphy/carrier-category';

    protected function configureFormFields(FormMapper $formMapper): void
    {
        $formMapper
            ->add('name', null, $this->createFormOptions('name'))
            ->add(
                'supercategory',
                EntityType::class, 
                $this->createFilteredEntityOptions('supercategory', CarrierCategory::class, 'isSuperCategory')
            )
            ->add(
                'isSuperCategory',
                CheckboxType::class,
                $this->createFormOptions('isSuperCategory', ['required' => false])
            )
            ->add(
                'translations',
                CollectionType::class,
                $this->createFormOptions(
                    'translations',
                    [
                        'entry_type' => CarrierCategoryTranslationType::class,
                        'disabled' => true,
                        'allow_add' => true,
                        'allow_delete' => true,
                        'delete_empty' => true,
                        'required' => false,
                        'by_reference' => false,
                    ]
                )
            )
        ;
    }
}
