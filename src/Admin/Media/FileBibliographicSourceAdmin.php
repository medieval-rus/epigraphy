<?php

declare(strict_types=1);

namespace App\Admin\Media;

use App\Admin\AbstractEntityAdmin;
use Sonata\AdminBundle\Form\FormMapper;

final class FileBibliographicSourceAdmin extends AbstractEntityAdmin
{
    protected function configureFormFields(FormMapper $formMapper): void
    {
        $formMapper
            ->with('source', ['label' => 'Источник файла', 'translation_domain' => false])
            ->add('source', null, ['label' => 'Публикация', 'required' => true])
            ->add('pageNumbersInSource', null, ['label' => 'Страницы', 'required' => false])
            ->add('numberInSource', null, ['label' => 'Номер в публикации', 'required' => false])
            ->end();
    }
}
