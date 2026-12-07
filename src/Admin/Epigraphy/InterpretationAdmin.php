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
use Sonata\AdminBundle\Form\FormMapper;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\Form\FormInterface;

use FOS\CKEditorBundle\Form\Type\CKEditorType;

final class InterpretationAdmin extends AbstractEntityAdmin
{
    /** @var array<string, ?LocalizedText> */
    private array $localizedTextEntityCache = [];

    private const TRANSLATABLE_FIELDS = [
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
    private const TEXTCONFIG_FIELDS = [
        'text',
        'transliteration',
        'reconstruction',
        'normalization',
    ];

    protected $baseRouteName = 'epigraphy_interpretation';

    protected $baseRoutePattern = 'epigraphy/interpretation';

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

    protected function configureFormFields(FormMapper $formMapper): void
    {
        $authorshipChoices = ['Научная публикация' => Interpretation::AUTHOR_PUBLICATION, 'Коллектив сайта' => Interpretation::AUTHOR_COLLECTIVE];
        $formMapper
            ->with($this->getSectionLabel('identification'), ['class' => 'col-md-6'])
                ->add(
                    'id',
                    HiddenType::class,
                    ['attr' => ['data-interpretation-id' => $this->getSubject()->getId()]]
                )
                ->add('authorship', ChoiceType::class, ['label' => 'Происхождение интерпретации', 'choices' => $authorshipChoices, 'required' => true, 'placeholder' => false, 'attr' => ['data-interpretation-authorship' => 'true']])
                ->add('source', null, $this->createFormOptions('source', ['required' => false, 'attr' => ['data-interpretation-identification' => 'source']]))
                ->add('pageNumbersInSource', null, $this->createFormOptions('pageNumbersInSource', ['attr' => ['data-interpretation-identification' => 'pageNumbersInSource']]))
                ->add('numberInSource', null, $this->createFormOptions('numberInSource', ['attr' => ['data-interpretation-identification' => 'numberInSource']]))
            ->end()
            ->with($this->getSectionLabel('linguisticAspect'), ['class' => 'col-md-6'])
                ->add('text', CKEditorType::class, $this->createReadingFormOptions('text'))
                ->add('textFirst', CheckboxType::class, ['label' => 'Показывать первым', 'required' => false, 'attr' => ['data-reading-preference' => 'text']])
                ->add(
                    $this->getTranslationFieldName('text'),
                    CKEditorType::class,
                    $this->createTranslationFieldOptions('text')
                )
                ->add('translation', CKEditorType::class, $this->createReadingFormOptions('translation'))
                ->add('translationFirst', CheckboxType::class, ['label' => 'Показывать первым', 'required' => false, 'attr' => ['data-reading-preference' => 'translation']])
                ->add('interpretationComment', CKEditorType::class, $this->createReadingFormOptions('interpretationComment'))
                ->add(
                    $this->getTranslationFieldName('interpretationComment'),
                    CKEditorType::class,
                    $this->createTranslationFieldOptions('interpretationComment')
                )
                ->add('transliteration', CKEditorType::class, $this->createReadingFormOptions('transliteration'))
                ->add('transliterationFirst', CheckboxType::class, ['label' => 'Показывать первым', 'required' => false, 'attr' => ['data-reading-preference' => 'transliteration']])
                ->add(
                    $this->getTranslationFieldName('transliteration'),
                    CKEditorType::class,
                    $this->createTranslationFieldOptions('transliteration')
                )
                ->add('reconstruction', CKEditorType::class, $this->createReadingFormOptions('reconstruction'))
                ->add('reconstructionFirst', CheckboxType::class, ['label' => 'Показывать первым', 'required' => false, 'attr' => ['data-reading-preference' => 'reconstruction']])
                ->add(
                    $this->getTranslationFieldName('reconstruction'),
                    CKEditorType::class,
                    $this->createTranslationFieldOptions('reconstruction')
                )
                ->add('normalization', CKEditorType::class, $this->createReadingFormOptions('normalization'))
                ->add('normalizationFirst', CheckboxType::class, ['label' => 'Показывать первым', 'required' => false, 'attr' => ['data-reading-preference' => 'normalization']])
                ->add(
                    $this->getTranslationFieldName('normalization'),
                    CKEditorType::class,
                    $this->createTranslationFieldOptions('normalization')
                )
                ->add(
                    $this->getTranslationFieldName('translation'),
                    CKEditorType::class,
                    $this->createTranslationFieldOptions('translation')
                )
            ->end()
        ;
        $this->configureIdentificationLock($formMapper);
        foreach (self::TEXTCONFIG_FIELDS as $fieldName) {
            $formMapper->getFormBuilder()->get($fieldName)->addEventListener(FormEvents::PRE_SUBMIT, self::preserveUnchangedText(...));
        }
    }

    private static function preserveUnchangedText(FormEvent $event): void
    {
        $storedText = $event->getForm()->getData();
        $submittedText = $event->getData();
        if (!is_string($storedText) || !is_string($submittedText)) {
            return;
        }

        // Textareas normalize line endings. Keep the stored bytes when the text itself is unchanged.
        $normalize = static fn (string $text): string => str_replace(["\r\n", "\r"], "\n", $text);
        if ($normalize($submittedText) === $normalize($storedText)) {
            $event->setData($storedText);
        }
    }

    private function configureIdentificationLock(FormMapper $formMapper): void
    {
        $configure = static function (FormInterface $form, bool $locked): void {
            foreach (['source', 'pageNumbersInSource', 'numberInSource'] as $name) {
                $config = $form->get($name)->getConfig();
                $form->add($name, get_class($config->getType()->getInnerType()), array_replace($config->getOptions(), ['disabled' => $locked]));
            }
        };
        $formMapper->getFormBuilder()->addEventListener(FormEvents::PRE_SET_DATA, static function (FormEvent $event) use ($configure): void {
            $reading = $event->getData();
            $configure($event->getForm(), $reading instanceof Interpretation && $reading->getAuthorship() === Interpretation::AUTHOR_COLLECTIVE);
        });
        $formMapper->getFormBuilder()->addEventListener(FormEvents::PRE_SUBMIT, static function (FormEvent $event) use ($configure): void {
            $data = $event->getData();
            $reading = $event->getForm()->getData();
            $authorship = is_array($data) && array_key_exists('authorship', $data) ? $data['authorship'] : ($reading instanceof Interpretation ? $reading->getAuthorship() : null);
            // Disabled inputs are omitted by browsers. Preserve stored values and ignore new input.
            $configure($event->getForm(), $authorship === Interpretation::AUTHOR_COLLECTIVE);
        });
    }

    private function createReadingFormOptions(string $fieldName): array
    {
        $options = ['required' => false, 'autoload' => false, 'config_name' => 'interpretation_html'];
        if (in_array($fieldName, self::TEXTCONFIG_FIELDS, true)) {
            $options['config_name'] = $fieldName === 'text' ? 'interpretation_original_text' : 'interpretation_text';
            $options['attr']['data-epigraphic-text'] = 'true';
            $options['trim'] = false;
        }

        return $this->createFormOptions($fieldName, $options);
    }

    private function createZeroRowPartOptions(
        string $label,
        array $options = []
    ): array {
        $options['attr'] = array_merge(
            [
                'data-zero-row-part' => $label.'References',
            ],
            \array_key_exists('attr', $options) ? $options['attr'] : []
        );

        return $this->createFormOptions($label, array_merge(['required' => false], $options));
    }

    public function postPersist($object): void
    {
        $this->storeLocalizedTexts($object);
    }

    public function postUpdate($object): void
    {
        $this->storeLocalizedTexts($object);
    }

    private function getTranslationFieldName(string $fieldName): string
    {
        return 'localizedEn__interpretation__'.$fieldName;
    }

    private function createTranslationFieldOptions(string $fieldName): array
    {
        $options = [
            'mapped' => false,
            'disabled' => true,
            'required' => false,
            'label' => sprintf('%s (EN)', $fieldName),
            'data' => $this->getLocalizedTextValue($fieldName),
            'autoload' => false,
            'attr' => [
                'data-auto-translate-ai-generated' => $this->isLocalizedTextAiGenerated($fieldName) ? '1' : '0',
                'data-auto-translate-target-type' => LocalizedText::TARGET_INTERPRETATION,
                'data-auto-translate-target-id' => (string) (($this->getSubject() && null !== $this->getSubject()->getId()) ? $this->getSubject()->getId() : ''),
                'data-auto-translate-target-field' => $fieldName,
                'data-auto-translate-target-locale' => 'en',
            ],
        ];

        if ('text' !== $fieldName) {
            $options['attr']['data-auto-translate-source-suffix'] = sprintf('[%s]', $fieldName);
            $options['attr']['data-auto-translate-target-lang'] = 'en';
            $options['attr']['data-auto-translate-source-lang'] = 'ru';
        }

        if (in_array($fieldName, self::TEXTCONFIG_FIELDS, true)) {
            $options['config_name'] = 'textconfig';
            $options['enable'] = false;
        }

        return $options;
    }

    private function getLocalizedTextValue(string $fieldName): ?string
    {
        $localizedText = $this->getLocalizedTextEntity($fieldName);

        return null === $localizedText ? null : $localizedText->getValue();
    }

    private function isLocalizedTextAiGenerated(string $fieldName): bool
    {
        $localizedText = $this->getLocalizedTextEntity($fieldName);

        if (null === $localizedText) {
            return false;
        }

        return $localizedText->isAiGenerated();
    }

    private function getLocalizedTextEntity(string $fieldName): ?LocalizedText
    {
        $subject = $this->getSubject();
        if (null === $subject || null === $subject->getId()) {
            return null;
        }

        $targetId = (int) $subject->getId();
        $cacheKey = sprintf('%s|%d|%s|en', LocalizedText::TARGET_INTERPRETATION, $targetId, $fieldName);
        if (array_key_exists($cacheKey, $this->localizedTextEntityCache)) {
            return $this->localizedTextEntityCache[$cacheKey];
        }

        $entity = $this->getModelManager()->getEntityManager(LocalizedText::class);
        $localizedText = $entity->getRepository(LocalizedText::class)->findOneBy(
            [
                'targetType' => LocalizedText::TARGET_INTERPRETATION,
                'targetId' => $targetId,
                'field' => $fieldName,
                'locale' => 'en',
            ]
        );
        $this->localizedTextEntityCache[$cacheKey] = $localizedText;

        return $localizedText;
    }

    private function storeLocalizedTexts(Interpretation $interpretation): void
    {
        // English localizations are frozen during the full local transfer.
    }

    private function getSubmittedTranslationFieldName(string $fieldName): string
    {
        return str_replace(['__', '.'], ['____', '__'], $this->getTranslationFieldName($fieldName));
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
