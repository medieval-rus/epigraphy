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

namespace App\Services\Epigraphy\ActualValue\Extractor;

use App\Models\FilesActualValue;
use App\Models\InscriptionActualFile;
use App\Models\StringActualValue;
use App\Persistence\Entity\Epigraphy\Inscription;
use App\Persistence\Entity\Epigraphy\Interpretation;
use App\Persistence\Entity\Epigraphy\NamedEntityInterface;
use App\Services\Epigraphy\Localization\LocalizedTextService;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

final class ActualValueExtractor implements ActualValueExtractorInterface
{
    private PropertyAccessorInterface $propertyAccessor;
    private TranslatorInterface $translator;
    private LocalizedTextService $localizedTextService;

    /** @var string[] */
    private array $localizedZeroRowFields = [
        'origin',
        'placeOnCarrier',
        'interpretationComment',
        'text',
        'transliteration',
        'reconstruction',
        'normalization',
        'translation',
        'description',
        'dateInText',
        'nonStratigraphicalDate',
        'historicalDate',
    ];

    /** @var string[] */
    private array $localizedInterpretationFields = [
        'comment',
        'origin',
        'placeOnCarrier',
        'interpretationComment',
        'text',
        'transliteration',
        'reconstruction',
        'normalization',
        'translation',
        'description',
        'dateInText',
        'nonStratigraphicalDate',
        'historicalDate',
    ];

    public function __construct(
        PropertyAccessorInterface $propertyAccessor,
        TranslatorInterface $translator,
        LocalizedTextService $localizedTextService
    )
    {
        $this->propertyAccessor = $propertyAccessor;
        $this->translator = $translator;
        $this->localizedTextService = $localizedTextService;
    }

    /**
     * @return StringActualValue[]
     */
    public function extractFromZeroRowAsStrings(
        Inscription $inscription,
        string $propertyName,
        ?string $locale = null,
        bool $allowLocaleFallback = true
    ): array
    {
        if ($propertyName === 'materials' && ($locale ?? 'ru') === 'ru') {
            $value = $this->getStringValue($inscription->getCarrier()?->getMaterials());
            return $value === null || $value === '' ? [] : [new StringActualValue($value, null)];
        }
        $referenceValueFormatter = function (
            Interpretation $interpretation
        ) use ($propertyName, $locale, $allowLocaleFallback): ?StringActualValue {
            $value = $this->getStringValue($this->propertyAccessor->getValue($interpretation, $propertyName));
            $isAiGenerated = false;
            if (in_array($propertyName, $this->localizedInterpretationFields, true)) {
                $value = $this->localizedTextService->resolveForEntity(
                    $interpretation,
                    $propertyName,
                    $value,
                    $locale,
                    $allowLocaleFallback
                );
                $isAiGenerated = $this->localizedTextService->isAiGeneratedForEntity($interpretation, $propertyName, $locale);
            }

            if (null === $value) {
                return null;
            }

            return new StringActualValue(
                $value,
                $this->getInterpretationRef($interpretation),
                $isAiGenerated
            );
        };

        $zeroRow = $inscription->getZeroRow();

        $references = $this->propertyAccessor->getValue($zeroRow, $propertyName.'References')->toArray();

        usort($references, fn(Interpretation $a, Interpretation $b) =>  $b->getSource()->getYear() - $a->getSource()->getYear());

        $referenceValues = array_map($referenceValueFormatter, $references);

        $zeroRowValue = $this->getStringValue($this->propertyAccessor->getValue($zeroRow, $propertyName));
        $zeroRowIsAiGenerated = false;
        if (in_array($propertyName, $this->localizedZeroRowFields, true)) {
            $zeroRowValue = $this->localizedTextService->resolveForEntity(
                $zeroRow,
                $propertyName,
                $zeroRowValue,
                $locale,
                $allowLocaleFallback
            );
            $zeroRowIsAiGenerated = $this->localizedTextService->isAiGeneratedForEntity($zeroRow, $propertyName, $locale);
        }

        if (null !== $zeroRowValue) {
            $allValues = [
                new StringActualValue($zeroRowValue, null, $zeroRowIsAiGenerated),
                ...$referenceValues,
            ];
        } else {
            $allValues = $referenceValues;
        }

        return array_filter($allValues, [$this, 'isNotNull']);
    }

    /**
     * @return FilesActualValue[]
     */
    public function extractFromZeroRowAsFiles(Inscription $inscription, string $propertyName): array
    {
        $referenceValueFormatter = function (Interpretation $interpretation) use ($propertyName): ?FilesActualValue {
            $files = $this->propertyAccessor->getValue($interpretation, $propertyName);

            if ($files instanceof Collection) {
                return new FilesActualValue($files->toArray(), $interpretation);
            }

            return null;
        };

        $zeroRow = $inscription->getZeroRow();

        $references = $this->propertyAccessor->getValue($zeroRow, $propertyName.'References')->toArray();

        $referenceValues = array_map($referenceValueFormatter, $references);

        $zeroRowValue = $this->propertyAccessor->getValue($zeroRow, $propertyName);

        if ($zeroRowValue instanceof Collection) {
            $allValues = [
                new FilesActualValue($zeroRowValue->toArray(), null),
                ...$referenceValues,
            ];
        } else {
            $allValues = $referenceValues;
        }

        return array_filter($allValues, [$this, 'isNotNull']);
    }

    /**
     * @return InscriptionActualFile[]
     */
    public function extractActualFiles(Inscription $inscription, array $properties): array
    {
        $actualValues = array_merge(
            ...array_map(
                fn (string $propertyName): array => $this->extractFromZeroRowAsFiles($inscription, $propertyName),
                $properties
            )
        );
        usort($actualValues, function(FilesActualValue $a, FilesActualValue $b) {
            $year1 = $b->getInterpretation() ? $b->getInterpretation()->getSource()->getYear() : 2500;
            $year2 = $a->getInterpretation() ? $a->getInterpretation()->getSource()->getYear() : 2500;
            return $year1 - $year2;
        });

        $result = [];
        foreach ($actualValues as $actualValue) {
            $files = $actualValue->getValue();

            if (0 === \count($files)) {
                continue;
            }

            $formattedInterpretation = null;
            if (null !== $actualValue->getInterpretation()) {
                $formattedInterpretation = $this->translator->trans(
                    'image.source',
                    [
                        '%source%' => $this->getInterpretationRef($actualValue->getInterpretation()),
                    ]
                );
            }

            foreach ($files as $file) {
                $descriptionParts = [];
                if (null !== $formattedInterpretation) {
                    $descriptionParts[] = $formattedInterpretation;
                }

                if (null !== $file->getDescription()) {
                    $descriptionParts[] = $file->getDescription();
                }

                $description = implode(' ', $descriptionParts);

                $result[] = new InscriptionActualFile($file, $description);
            }
        }

        return $result;
    }

    private function getStringValue($value): ?string
    {
        if (\is_string($value) || null === $value) {
            return $value;
        }

        if ($value instanceof NamedEntityInterface) {
            return $this->localizedTextService->resolveForEntity($value, 'name', $value->getName());
        }

        if ($value instanceof Collection) {
            if (0 === $value->count()) {
                return null;
            }

            return implode(
                ', ',
                array_map(
                    static function ($value): string {
                        return (string) $value;
                    },
                    array_filter(
                        array_map([$this, 'getStringValue'], $value->toArray()),
                        [$this, 'isNotNull']
                    )
                )
            );
        }

        return (string) $value;
    }

    private function getInterpretationRef($interpretation): string 
    {
        $shortName = $interpretation
            ->getSource()
            ->getShortName();
        if (null === $interpretation->getPageNumbersInSource()) {
            return '<a href="/epigraphy/bibliography/record/list#'.$shortName.'">'.$shortName.'</a>';
        } else {
            return '<a href="/epigraphy/bibliography/record/list#'.$shortName.'">'.$shortName.'</a>';
        }           
    }

    private function isNotNull($formattedValue): bool
    {
        return null !== $formattedValue;
    }
}
