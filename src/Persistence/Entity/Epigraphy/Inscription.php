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

namespace App\Persistence\Entity\Epigraphy;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * @ORM\Entity()
 */
class Inscription implements StringifiableEntityInterface
{
    /**
     * @var int|null
     *
     * @ORM\Id()
     * @ORM\GeneratedValue()
     * @ORM\Column(name="id", type="integer")
     */
    private $id;

    /**
     * @var string|null
     *
     * @ORM\Column(name="number", type="string", length=255, nullable=true)
     */
    private $number;

    /**
     * @var Carrier|null
     *
     * @ORM\ManyToOne(targetEntity="App\Persistence\Entity\Epigraphy\Carrier", cascade={"persist"})
     * @ORM\JoinTable(name="inscription_carrier")
     */
    private $carrier;

    /**
     * @var string|null
     *
     * @ORM\Column(name="conventional_date", type="string", length=255, nullable=true)
     */
    private $conventionalDate;

    /**
     * @var string|null
     *
     * @ORM\Column(name="rssda_render", type="string", length=128, nullable=true)
     */
    private $rssdaRender;

    /**
     * @var string|null
     *
     * @ORM\Column(name="date_explanation", type="text", length=16777215, nullable=true)
     */
    private $dateExplanation;

    /**
     * @var string|null
     *
     * @ORM\Column(name="comment", type="text", length=16777215, nullable=true)
     */
    private $comment;

    /**
     * @var bool
     *
     * @ORM\Column(name="is_shown_on_site", type="boolean", options={"default": false})
     */
    private $isShownOnSite;

    /**
     * @var bool
     *
     * @ORM\Column(name="is_part_of_corpus", type="boolean", options={"default": true})
     */
    private $isPartOfCorpus;

    /**
     * @var EpidocDocument|null
     *
     * @ORM\OneToOne(
     *     targetEntity="App\Persistence\Entity\Epigraphy\EpidocDocument",
     *     cascade={"persist", "remove"}
     * )
     * @ORM\JoinColumn(name="epidoc_document_id", referencedColumnName="id", nullable=true, onDelete="SET NULL", unique=true)
     */
    private $epidocDocument;

    /**
     * @var ZeroRow|null
     *
     * @ORM\OneToOne(
     *     targetEntity="App\Persistence\Entity\Epigraphy\ZeroRow",
     *     cascade={"persist", "remove"},
     *     inversedBy="inscription"
     * )
     */
    private $zeroRow;

    /**
     * @var Collection|Interpretation[]
     *
     * @ORM\OneToMany(
     *     targetEntity="App\Persistence\Entity\Epigraphy\Interpretation",
     *     cascade={"persist"},
     *     mappedBy="inscription",
     *     orphanRemoval=true
     * )
     * @ORM\OrderBy({"source" = "ASC"})
     * @Assert\Valid
     */
    private $interpretations;

    /** @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\WritingMethod")
     * @ORM\JoinTable(name="inscription_writing_method") */
    private Collection $writingMethods;

    /** @ORM\ManyToOne(targetEntity="App\Persistence\Entity\Epigraphy\PreservationState")
     * @ORM\JoinColumn(name="preservation_state_id", nullable=true) */
    private ?PreservationState $preservationState = null;

    /** @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\Alphabet")
     * @ORM\JoinTable(name="inscription_alphabet") */
    private Collection $alphabets;

    /** @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\ContentCategory")
     * @ORM\JoinTable(name="inscription_content_category") */
    private Collection $contentCategories;

    /** @ORM\Column(name="description", type="text", nullable=true) */
    private ?string $description = null;

    /** @ORM\Column(name="date_in_text", type="text", nullable=true) */
    private ?string $dateInText = null;

    public const DESCRIPTION_FIELDS = [
        'Расположение на носителе' => 'placeOnCarrier',
        'Датировка по палеографии и языку' => 'nonStratigraphicalDate',
        '«Историческая» дата' => 'historicalDate',
        'Датировка по иным признакам' => 'origin',
        'Обоснование датировки' => 'dateExplanation',
        'Комментарий к надписи' => 'comment',
    ];

    /** @ORM\Column(name="place_on_carrier", type="text", length=16777215, nullable=true) */
    private ?string $placeOnCarrier = null;

    /** @ORM\Column(name="non_stratigraphical_date", type="text", length=16777215, nullable=true) */
    private ?string $nonStratigraphicalDate = null;

    /** @ORM\Column(name="historical_date", type="text", length=16777215, nullable=true) */
    private ?string $historicalDate = null;

    /** @ORM\Column(name="origin", type="text", length=16777215, nullable=true) */
    private ?string $origin = null;

    /** @ORM\OneToMany(targetEntity="ReadingPreference", mappedBy="inscription", cascade={"persist", "remove"}, orphanRemoval=true)
     * @Assert\Valid */
    private Collection $readingPreferences;

    /** @ORM\OneToMany(targetEntity="InscriptionMedia", mappedBy="inscription", cascade={"persist", "remove"}, orphanRemoval=true)
     * @ORM\OrderBy({"id"="ASC"}) @Assert\Valid */
    private Collection $media;

    public function getMedia(): Collection { return $this->media; }
    public function setMedia(iterable $values): self
    {
        $values = is_array($values) ? $values : iterator_to_array($values);
        foreach ($this->media->toArray() as $value) { if (!in_array($value, $values, true)) { $this->removeMedia($value); } }
        foreach ($values as $value) { $this->addMedia($value); }
        return $this;
    }
    public function addMedia(InscriptionMedia $value): self
    {
        if (!$this->media->contains($value)) { $this->media->add($value); $value->setInscription($this); }
        return $this;
    }
    public function removeMedia(InscriptionMedia $value): self
    {
        if ($this->media->removeElement($value) && $value->getInscription() === $this) { $value->setInscription(null); }
        return $this;
    }

    public function __construct()
    {
        $this->media = new ArrayCollection();
        $this->isShownOnSite = false;
        $this->isPartOfCorpus = false;
        $this->zeroRow = new ZeroRow();
        $this->writingMethods = new ArrayCollection();
        $this->alphabets = new ArrayCollection();
        $this->contentCategories = new ArrayCollection();
        $this->interpretations = new ArrayCollection();
        $this->readingPreferences = new ArrayCollection();
    }

    public function __toString(): string
    {
        return (string) $this->getId();
    }

    public function __clone()
    {
        $this->id = null;
        $this->writingMethods = new ArrayCollection($this->writingMethods->toArray());
        $this->alphabets = new ArrayCollection($this->alphabets->toArray());
        $this->contentCategories = new ArrayCollection($this->contentCategories->toArray());
        $this->number = null;
        $this->isShownOnSite = false;

        $oldMedia = $this->media;
        $this->media = new ArrayCollection();
        foreach ($oldMedia as $attachment) {
            $this->addMedia(clone $attachment);
        }
        $oldPreferences = $this->readingPreferences;
        $oldInterpretations = $this->interpretations;
        $this->interpretations = new ArrayCollection();
        $this->readingPreferences = new ArrayCollection();

        $clonesById = [];
        foreach ($oldInterpretations as $oldInterpretation) {
            $clonedInterpretation = clone $oldInterpretation;
            $clonedInterpretation->setInscription($this);

            $this->interpretations->add($clonedInterpretation);

            $clonesById[$oldInterpretation->getId()] = $clonedInterpretation;
        }

        foreach ($oldPreferences as $preference) {
            $original = $preference->getInterpretation();
            if ($original && isset($clonesById[$original->getId()])) {
                $this->preferReading($preference->getFieldKey(), $clonesById[$original->getId()]);
            }
        }

        if (null !== $this->epidocDocument) {
            $this->epidocDocument = clone $this->epidocDocument;
        }

        $oldZeroRow = $this->zeroRow;
        $this->zeroRow = clone $this->zeroRow;

        $f = fn (Interpretation $oldInterpretation): Interpretation => $clonesById[$oldInterpretation->getId()];

        $this->zeroRow->setOriginReferences($oldZeroRow->getOriginReferences()->map($f));
        $this->zeroRow->setPlaceOnCarrierReferences($oldZeroRow->getPlaceOnCarrierReferences()->map($f));
        $this->zeroRow->setWritingMethodsReferences($oldZeroRow->getWritingMethodsReferences()->map($f));
        $this->zeroRow->setPreservationStatesReferences($oldZeroRow->getPreservationStatesReferences()->map($f));
        $this->zeroRow->setMaterialsReferences($oldZeroRow->getMaterialsReferences()->map($f));
        $this->zeroRow->setAlphabetsReferences($oldZeroRow->getAlphabetsReferences()->map($f));
        $this->zeroRow->setTextReferences($oldZeroRow->getTextReferences()->map($f));
        $this->zeroRow->setTransliterationReferences($oldZeroRow->getTransliterationReferences()->map($f));
        $this->zeroRow->setTranslationReferences($oldZeroRow->getTranslationReferences()->map($f));
        $this->zeroRow->setContentCategoriesReferences($oldZeroRow->getContentCategoriesReferences()->map($f));
        $this->zeroRow->setDescriptionReferences($oldZeroRow->getDescriptionReferences()->map($f));
        $this->zeroRow->setDateInTextReferences($oldZeroRow->getDateInTextReferences()->map($f));
        $this->zeroRow->setStratigraphicalDateReferences($oldZeroRow->getStratigraphicalDateReferences()->map($f));
        $this->zeroRow->setNonStratigraphicalDateReferences($oldZeroRow->getNonStratigraphicalDateReferences()->map($f));
        $this->zeroRow->setHistoricalDateReferences($oldZeroRow->getHistoricalDateReferences()->map($f));
        $this->zeroRow->setPhotosReferences($oldZeroRow->getPhotosReferences()->map($f));
        $this->zeroRow->setDrawingsReferences($oldZeroRow->getDrawingsReferences()->map($f));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): self
    {
        if ($id === null) {
            return $this;
        }
        $this->id = $id;
        return $this;
    }
    
    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function setNumber(?string $number): void
    {
        $this->number = $number;
    }

    public function getCarrier(): ?Carrier
    {
        return $this->carrier;
    }

    public function setCarrier(?Carrier $carrier): self
    {
        $this->carrier = $carrier;

        return $this;
    }

    public function getConventionalDate(): ?string
    {
        return $this->conventionalDate;
    }

    public function setConventionalDate(?string $conventionalDate): self
    {
        $this->conventionalDate = $conventionalDate;

        return $this;
    }

    public function getRssdaRender(): ?string
    {
        return $this->rssdaRender;
    }

    public function setRssdaRender(?string $rssdaRender): self
    {
        $this->rssdaRender = $rssdaRender;

        return $this;
    }

    public function getDateExplanation(): ?string
    {
        return $this->dateExplanation;
    }

    public function setDateExplanation(?string $dateExplanation): self
    {
        $this->dateExplanation = $this->normalizeDescription($dateExplanation);

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): self
    {
        $this->comment = $this->normalizeDescription($comment);

        return $this;
    }

    public function getIsShownOnSite(): ?bool
    {
        return $this->isShownOnSite;
    }

    public function setIsShownOnSite(bool $isShownOnSite): self
    {
        $this->isShownOnSite = $isShownOnSite;

        return $this;
    }

    public function getIsPartOfCorpus(): ?bool
    {
        return $this->isPartOfCorpus;
    }

    public function setIsPartOfCorpus(bool $isPartOfCorpus): self
    {
        $this->isPartOfCorpus = $isPartOfCorpus;

        return $this;
    }

    public function getEpidocDocument(): ?EpidocDocument
    {
        return $this->epidocDocument;
    }

    public function setEpidocDocument(?EpidocDocument $epidocDocument): self
    {
        $this->epidocDocument = $epidocDocument;

        return $this;
    }

    public function getEpidocXml(): ?string
    {
        if (null === $this->epidocDocument) {
            return null;
        }

        return $this->epidocDocument->getXml();
    }

    public function setEpidocXml(?string $epidocXml): self
    {
        $trimmedXml = null === $epidocXml ? null : trim($epidocXml);
        if (null === $trimmedXml || '' === $trimmedXml) {
            $this->epidocDocument = null;

            return $this;
        }

        if (null === $this->epidocDocument) {
            $this->epidocDocument = new EpidocDocument();
        }

        $this->epidocDocument->setXml($trimmedXml);

        return $this;
    }

    public function getZeroRow(): ?ZeroRow
    {
        return $this->zeroRow;
    }

    public function setZeroRow(?ZeroRow $zeroRow): self
    {
        $this->zeroRow = $zeroRow;

        if (null !== $zeroRow) {
            $this->zeroRow->setInscription($this);
        }

        return $this;
    }

    /**
     * @return Collection|Interpretation[]
     */
    public function getInterpretations(): Collection
    {
        return $this->interpretations;
    }

    public function addInterpretation(Interpretation $interpretation): self
    {
        if (!$this->interpretations->contains($interpretation)) {
            $this->interpretations[] = $interpretation;

            $interpretation->setInscription($this);
        }

        return $this;
    }

    public function removeInterpretation(Interpretation $interpretation): self
    {
        if ($this->interpretations->contains($interpretation)) {
            $this->interpretations->removeElement($interpretation);
            foreach ($this->readingPreferences as $preference) {
                if ($preference->getInterpretation() === $interpretation) { $preference->setInterpretation(null); }
            }

            if ($interpretation->getInscription() === $this) {
                $interpretation->setInscription(null);
            }
        }

        return $this;
    }
    public function getWritingMethods(): Collection { return $this->writingMethods; }
    public function setWritingMethods(Collection $value): self { $this->writingMethods = $value; return $this; }
    public function getAlphabets(): Collection { return $this->alphabets; }
    public function setAlphabets(Collection $value): self { $this->alphabets = $value; return $this; }
    public function getContentCategories(): Collection { return $this->contentCategories; }
    public function setContentCategories(Collection $value): self { $this->contentCategories = $value; return $this; }
    public function getPreservationState(): ?PreservationState { return $this->preservationState; }
    public function setPreservationState(?PreservationState $value): self { $this->preservationState = $value; return $this; }
    public function getDescription(): ?string { return $this->description; }
    public function setDescription(?string $value): self { $this->description = $value; return $this; }
    public function getDateInText(): ?string { return $this->dateInText; }
    public function setDateInText(?string $value): self { $this->dateInText = $this->normalizeDescription($value); return $this; }

    public function getPlaceOnCarrier(): ?string { return $this->placeOnCarrier; }
    public function setPlaceOnCarrier(?string $value): self { $this->placeOnCarrier = $this->normalizeDescription($value); return $this; }
    public function getNonStratigraphicalDate(): ?string { return $this->nonStratigraphicalDate; }
    public function setNonStratigraphicalDate(?string $value): self { $this->nonStratigraphicalDate = $this->normalizeDescription($value); return $this; }
    public function getHistoricalDate(): ?string { return $this->historicalDate; }
    public function setHistoricalDate(?string $value): self { $this->historicalDate = $this->normalizeDescription($value); return $this; }
    public function getOrigin(): ?string { return $this->origin; }
    public function setOrigin(?string $value): self { $this->origin = $this->normalizeDescription($value); return $this; }

    private function normalizeDescription(?string $value): ?string
    {
        return $value === null ? null : \App\Services\Epigraphy\Html\InlineBibliographicReferences::normalize($value);
    }

    public function getPreferredReading(string $field): ?Interpretation
    {
        foreach ($this->readingPreferences as $preference) {
            if ($preference->getFieldKey() === $field) { return $preference->getInterpretation(); }
        }
        return null;
    }

    /** @Assert\Callback */
    public function validateReadingSources(ExecutionContextInterface $context): void
    {
        $seen = [];
        foreach ($this->interpretations as $interpretation) {
            $source = $interpretation->getSource();
            if (!$source) { continue; }
            $id = $source->getId();
            if (isset($seen[$id])) {
                $context->buildViolation('Для одной надписи допускается только одна интерпретация из каждой публикации.')->atPath('interpretations')->addViolation();
                return;
            }
            $seen[$id] = true;
        }
    }
    public function preferReading(string $field, ?Interpretation $interpretation): void
    {
        if (!in_array($field, Interpretation::READING_FIELDS, true)) { throw new \InvalidArgumentException('Unknown reading field.'); }
        if ($interpretation && $interpretation->getInscription() !== $this) { throw new \InvalidArgumentException('The reading belongs to another inscription.'); }
        foreach ($this->readingPreferences as $preference) {
            if ($preference->getFieldKey() === $field) { $preference->setInterpretation($interpretation); return; }
        }
        if ($interpretation) {
            $preference = new ReadingPreference($this, $field);
            $preference->setInterpretation($interpretation);
            $this->readingPreferences->add($preference);
        }
    }
    /** @Assert\Callback */
    public function validateMedia(ExecutionContextInterface $context): void
    {
        $seen = [];
        foreach ($this->media as $attachment) {
            if (!$attachment->getFile()) { continue; }
            $key = $attachment->getFile()->getId().':'.$attachment->getRole();
            if (isset($seen[$key])) { $context->buildViolation('Этот файл уже прикреплён к надписи в этой категории.')->atPath('media')->addViolation(); return; }
            $seen[$key] = true;
        }
    }

}
