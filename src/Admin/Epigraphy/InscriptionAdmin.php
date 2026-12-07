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

use App\Admin\AbstractEntityAdmin;
use App\DataStorage\DataStorageManagerInterface;
use App\Persistence\Entity\Epigraphy\LocalizedText;
use App\Persistence\Entity\Epigraphy\Interpretation;
use App\Persistence\Entity\Epigraphy\Inscription;
use App\Persistence\Entity\Media\File;
use Doctrine\ORM\EntityRepository;
use Knp\Menu\ItemInterface;
use Sonata\AdminBundle\Admin\AdminInterface;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Form\Type\ModelType;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\Form\Type\CollectionType;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use FOS\CKEditorBundle\Form\Type\CKEditorType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;

final class InscriptionAdmin extends AbstractEntityAdmin
{
    /** @var array<string, ?LocalizedText> */
    private array $localizedTextEntityCache = [];

    private const INSCRIPTION_TRANSLATABLE_FIELDS = [
        'dateExplanation' => CKEditorType::class,
        'comment' => CKEditorType::class,
    ];

    private const ZERO_ROW_TRANSLATABLE_FIELDS = [
        'origin' => CKEditorType::class,
        'placeOnCarrier' => CKEditorType::class,
        'interpretationComment' => CKEditorType::class,
        'text' => CKEditorType::class,
        'transliteration' => CKEditorType::class,
        'reconstruction' => CKEditorType::class,
        'normalization' => CKEditorType::class,
        'translation' => CKEditorType::class,
        'description' => CKEditorType::class,
        'dateInText' => CKEditorType::class,
        'nonStratigraphicalDate' => CKEditorType::class,
        'historicalDate' => CKEditorType::class,
    ];

    private const INTERPRETATION_TRANSLATABLE_FIELDS = [
        'origin' => CKEditorType::class,
        'placeOnCarrier' => CKEditorType::class,
        'interpretationComment' => CKEditorType::class,
        'text' => CKEditorType::class,
        'transliteration' => CKEditorType::class,
        'reconstruction' => CKEditorType::class,
        'normalization' => CKEditorType::class,
        'translation' => CKEditorType::class,
        'description' => CKEditorType::class,
        'dateInText' => CKEditorType::class,
        'nonStratigraphicalDate' => CKEditorType::class,
        'historicalDate' => CKEditorType::class,
    ];

    /** @var string[] */
    private const TEXTCONFIG_ZERO_ROW_FIELDS = [
        'text',
        'transliteration',
        'reconstruction',
        'normalization',
        'description',
    ];

    protected $baseRouteName = 'epigraphy_inscription';

    protected $baseRoutePattern = 'epigraphy/inscription';

    private DataStorageManagerInterface $dataStorageManager;

    public function __construct(
        string $code,
        string $class,
        string $baseControllerName,
        DataStorageManagerInterface $dataStorageManager
    ) {
        parent::__construct($code, $class, $baseControllerName);
        $this->dataStorageManager = $dataStorageManager;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->add('clone', $this->getRouterIdParameter().'/clone');
    }

    protected function configureActionButtons(array $buttonList, string $action, ?object $object = null): array
    {
        if ('edit' === $action) {
            $buttonList['clone'] = ['template' => 'admin/clone_button.html.twig'];
        }

        return $buttonList;
    }

    protected function configureListFields(ListMapper $listMapper): void
    {
        $listMapper
            ->addIdentifier('id', null, $this->createListOptions('id'))
            ->addIdentifier('number', null, $this->createListOptions('number'))
            ->add('carrier', null, $this->createListOptions('carrier'))
            ->add('interpretations', null, $this->createListOptions('interpretations'))
        ;
    }

    protected function configureFormFields(FormMapper $formMapper): void
    {
        $formMapper->tab('Справочная информация')->with('Сведения о надписи', ['label' => false, 'class' => 'col-md-12 inscription-tab-fields']);
        $referenceFields = [
            'number' => 'Номер',
            'carrier' => 'Носитель',
            'contentCategories' => 'Категория по содержанию',
            'description' => 'Содержание',
            'alphabets' => 'Алфавит',
            'conventionalDate' => 'Датировка',
            'writingMethods' => 'Способ нанесения',
            'preservationState' => 'Состояние сохранности',
            'isShownOnSite' => 'Показывать на сайте',
            'isPartOfCorpus' => 'Часть корпуса',
            'rssdaRender' => '3D модель',
        ];
        foreach ($referenceFields as $field => $label) {
            if (in_array($field, ['contentCategories', 'alphabets', 'writingMethods'], true)) {
                $formMapper->add($field, ModelType::class, $this->createManyToManyFormOptions('zeroRow.'.$field, ['label' => $label]));
            } elseif ($field === 'description') {
                $formMapper->add($field, TextareaType::class, ['label' => $label, 'required' => false]);
            } else {
                $options = ['label' => $label];
                if ($field === 'preservationState') { $options['required'] = false; }
                $formMapper->add($field, null, $this->createFormOptions($field, $options));
            }
        }
        $formMapper->end()->end()->tab('Описательная информация')->with('Описания и источники', ['label' => false, 'class' => 'col-md-12 inscription-tab-fields']);
        $descriptionFields = array_flip(Inscription::DESCRIPTION_FIELDS);
        $descriptionFields = ['comment' => $descriptionFields['comment']] + $descriptionFields;
        foreach ($descriptionFields as $field => $label) {
            if ($field === 'nonStratigraphicalDate') {
                $formMapper->add('dateInText', CKEditorType::class, ['label' => 'Дата в тексте', 'required' => false, 'autoload' => false]);
            }
            $formMapper->add($field, CKEditorType::class, ['label' => $label, 'required' => false, 'autoload' => false]);
        }
        // Preserve the full transfer's original English IDs as read-only controls.
        foreach (self::INSCRIPTION_TRANSLATABLE_FIELDS as $field => $type) {
            $formMapper->add($this->getTranslationFieldName(LocalizedText::TARGET_INSCRIPTION, $field), $type, $this->createTranslationFieldOptions(LocalizedText::TARGET_INSCRIPTION, $field));
        }
        foreach (self::ZERO_ROW_TRANSLATABLE_FIELDS as $field => $type) {
            if (in_array($field, Interpretation::READING_FIELDS, true)) { continue; }
            $formMapper->add($this->getTranslationFieldName(LocalizedText::TARGET_ZERO_ROW, $field), $type, $this->createTranslationFieldOptions(LocalizedText::TARGET_ZERO_ROW, $field));
        }
        $formMapper->end()->end()->tab('Медиафайлы')->with('Изображения', ['label' => false, 'class' => 'col-md-12 inscription-tab-fields']);
        $formMapper->add('media', CollectionType::class, ['label' => false, 'required' => false, 'by_reference' => false, 'btn_add' => 'Новое изображение', 'btn_translation_domain' => false], ['edit' => 'inline', 'inline' => 'natural', 'admin_code' => 'admin.inscription_media']);
        $formMapper->end()->end()->tab($this->getTabLabel('interpretations'))->with($this->getSectionLabel('interpretations'), ['label' => false, 'class' => 'col-md-12 inscription-tab-fields']);
        // Keep existing English fields bound to their original records during the language freeze.
        foreach (Interpretation::READING_FIELDS as $field) {
            $formMapper->add($this->getTranslationFieldName(LocalizedText::TARGET_ZERO_ROW, $field), CKEditorType::class, $this->createTranslationFieldOptions(LocalizedText::TARGET_ZERO_ROW, $field));
        }
        $formMapper
            ->add('interpretations', CollectionType::class, $this->createFormOptions('interpretations', ['label' => false, 'required' => false, 'by_reference' => false]), ['edit' => 'inline', 'admin_code' => 'admin.interpretation'])
            ->end()->end()->tab($this->getTabLabel('criticalApparatus'))->with($this->getSectionLabel('criticalApparatus'), ['label' => false, 'class' => 'col-md-12 inscription-tab-fields'])
            ->add('epidocXml', TextareaType::class, $this->createFormOptions('epidocXml', ['required' => false, 'attr' => ['data-epidoc-draft-editor' => 'true', 'spellcheck' => 'false', 'rows' => 24]]))
            ->end()->end();

        $formMapper->getFormBuilder()->addEventListener(\Symfony\Component\Form\FormEvents::PRE_SUBMIT, static function (\Symfony\Component\Form\FormEvent $event): void {
            $data = $event->getData();
            if (!is_array($data) || !is_array($data['interpretations'] ?? null)) {
                return;
            }
            $selected = [];
            foreach ($data['interpretations'] as $entry) {
                if (!is_array($entry)) {
                    continue;
                }
                foreach (Interpretation::READING_FIELDS as $field) {
                    if (!isset($entry[$field.'First']) || $entry[$field.'First'] === false) {
                        continue;
                    }
                    if (isset($selected[$field])) {
                        $event->getForm()->addError(new \Symfony\Component\Form\FormError('Для каждого поля можно выбрать только один вариант «Показывать первым».'));
                        return;
                    }
                    $selected[$field] = true;
                }
            }
        });

    }

    /**
     * @param string $action
     */
    protected function configureTabMenu(ItemInterface $menu, $action, ?AdminInterface $childAdmin = null): void
    {
        if ('edit' === $action || null !== $childAdmin) {
            $admin = $this->isChild() ? $this->getParent() : $this;

            if ((null !== $inscription = $this->getSubject()) && (null !== ($inscriptionId = $inscription->getId()))) {
                $menu->addChild(
                    'tabMenu.inscription.viewOnSite',
                    [
                        'uri' => $admin->getRouteGenerator()->generate('inscription__show', ['id' => $inscriptionId]),
                    ]
                );
            }
        }
    }

    private function createLabeledReferencesFormOptions(string $fieldName, array $options = []): array
    {
        $subject = $this->getSubject();

        $parentInscriptionId = null === $subject ? null : $subject->getId();

        return $this->createManyToManyFormOptions(
            'zeroRow.'.$fieldName,
            array_merge(
                $options,
                [
                    'class' => Interpretation::class,
                    'query_builder' => static function (EntityRepository $entityRepository) use ($parentInscriptionId) {
                        return $entityRepository
                            ->createQueryBuilder('interpretation')
                            ->innerJoin('interpretation.source', 'src')
                            ->where('interpretation.inscription IS NOT NULL')
                            ->where('interpretation.inscription = :inscriptionId')
                            ->setParameter(':inscriptionId', $parentInscriptionId)
                            ->orderBy('src.year', 'DESC');
                    },
                    'attr' => [
                        'data-zero-row-references' => $fieldName,
                        'data-sonata-select2' => 'false',
                    ],
                ]
            )
        );
    }

    public function postPersist($object): void
    {
        $this->storeLocalizedTexts($object);
    }

    public function postUpdate($object): void
    {
        $this->storeLocalizedTexts($object);
    }

    private function getTranslationFieldName(string $targetType, string $fieldName): string
    {
        return 'localizedEn__'.$targetType.'__'.$fieldName;
    }

    private function createTranslationFieldOptions(string $targetType, string $fieldName): array
    {
        $fields = [
            LocalizedText::TARGET_INSCRIPTION => self::INSCRIPTION_TRANSLATABLE_FIELDS,
            LocalizedText::TARGET_ZERO_ROW => self::ZERO_ROW_TRANSLATABLE_FIELDS,
        ];

        $sourceFieldSuffix = sprintf('[%s]', $fieldName);
        if (LocalizedText::TARGET_ZERO_ROW === $targetType) {
            $sourceFieldSuffix = sprintf('[zeroRow__%s]', $fieldName);
        }

        $options = [
            'mapped' => false,
                'disabled' => true,
            'required' => false,
            'label' => sprintf('%s (EN)', $fieldName),
            'data' => $this->getLocalizedTextValue($targetType, $fieldName),
            'attr' => [
                'data-auto-translate-ai-generated' => $this->isLocalizedTextAiGenerated($targetType, $fieldName) ? '1' : '0',
                'data-auto-translate-target-type' => $targetType,
                'data-auto-translate-target-id' => (string) ($this->getTargetIdByType($targetType) ?? ''),
                'data-auto-translate-target-field' => $fieldName,
                'data-auto-translate-target-locale' => 'en',
            ],
        ];

        if ('text' !== $fieldName) {
            $options['attr']['data-auto-translate-source-suffix'] = $sourceFieldSuffix;
            $options['attr']['data-auto-translate-target-lang'] = 'en';
            $options['attr']['data-auto-translate-source-lang'] = 'ru';
        }

        if (CKEditorType::class === $fields[$targetType][$fieldName]) {
            $options['autoload'] = false;
            if (
                LocalizedText::TARGET_ZERO_ROW === $targetType
                && in_array($fieldName, self::TEXTCONFIG_ZERO_ROW_FIELDS, true)
            ) {
                $options['config_name'] = 'textconfig';
                $options['enable'] = false;
            }
        }

        return $options;
    }

    private function getTargetIdByType(string $targetType): ?int
    {
        $subject = $this->getSubject();
        if (null === $subject) {
            return null;
        }

        if (LocalizedText::TARGET_INSCRIPTION === $targetType) {
            return $subject->getId();
        }

        if (LocalizedText::TARGET_ZERO_ROW === $targetType && null !== $subject->getZeroRow()) {
            return $subject->getZeroRow()->getId();
        }

        return null;
    }

    private function getLocalizedTextValue(string $targetType, string $fieldName): ?string
    {
        $localizedText = $this->getLocalizedTextEntity($targetType, $fieldName);

        return null === $localizedText ? null : $localizedText->getValue();
    }

    private function isLocalizedTextAiGenerated(string $targetType, string $fieldName): bool
    {
        $localizedText = $this->getLocalizedTextEntity($targetType, $fieldName);

        if (null === $localizedText) {
            return false;
        }

        return $localizedText->isAiGenerated();
    }

    private function getLocalizedTextEntity(string $targetType, string $fieldName): ?LocalizedText
    {
        $targetId = $this->getTargetIdByType($targetType);
        if (null === $targetId) {
            return null;
        }

        $cacheKey = sprintf('%s|%d|%s|en', $targetType, (int) $targetId, $fieldName);
        if (array_key_exists($cacheKey, $this->localizedTextEntityCache)) {
            return $this->localizedTextEntityCache[$cacheKey];
        }

        $entity = $this->getModelManager()->getEntityManager(LocalizedText::class);
        $localizedText = $entity->getRepository(LocalizedText::class)->findOneBy(
            [
                'targetType' => $targetType,
                'targetId' => (int) $targetId,
                'field' => $fieldName,
                'locale' => 'en',
            ]
        );
        $this->localizedTextEntityCache[$cacheKey] = $localizedText;

        return $localizedText;
    }

    private function storeLocalizedTexts($inscription): void
    {
        // English localizations are frozen during the full local transfer.
    }

    private function getSubmittedTranslationFieldName(string $targetType, string $fieldName): string
    {
        return str_replace(['__', '.'], ['____', '__'], $this->getTranslationFieldName($targetType, $fieldName));
    }

    private function extractAiFlagsFromRequest(): array
    {
        $request = $this->getRequest();
        if (null === $request) {
            return [];
        }

        $allData = $request->request->all();
        if (!isset($allData['localized_ai_flags']) || !is_array($allData['localized_ai_flags'])) {
            return [];
        }

        return $allData['localized_ai_flags'];
    }

    private function resolveAiGeneratedFlag(array $flags, string $formFieldName, bool $fallback): bool
    {
        if (!array_key_exists($formFieldName, $flags)) {
            return $fallback;
        }

        return in_array((string) $flags[$formFieldName], ['1', 'true', 'on'], true);
    }
}
