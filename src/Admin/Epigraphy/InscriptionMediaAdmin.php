<?php

declare(strict_types=1);

namespace App\Admin\Epigraphy;

use App\Admin\AbstractEntityAdmin;
use App\Persistence\Entity\Epigraphy\InscriptionMedia;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelListType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;

final class InscriptionMediaAdmin extends AbstractEntityAdmin
{
    protected function configureFormFields(FormMapper $formMapper): void
    {
        $formMapper
            ->with('media', ['label' => false, 'translation_domain' => false])
            ->add('role', ChoiceType::class, ['label' => 'Тип изображения', 'choices' => InscriptionMedia::ROLES])
            ->add('file', ModelListType::class, ['label' => 'Файл', 'required' => true, 'btn_delete' => false, 'btn_add' => false], ['admin_code' => 'admin.media.file', 'link_parameters' => ['image_preview' => true]])
            ->add('isShownOnSite', CheckboxType::class, ['label' => 'Показывать на сайте', 'required' => false])
            ->end();
    }
}
