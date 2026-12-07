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

use App\Persistence\Entity\Bibliography\BibliographicRecord;
use App\Persistence\Entity\Media\File;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * @ORM\Table(
 *     name="interpretation",
 *     uniqueConstraints={
 *         @ORM\UniqueConstraint(
 *             name="source_is_unique_within_inscription",
 *             columns={"inscription_id", "source_id"}
 *         )
 *     }
 * )
 * @ORM\Entity()
 * @UniqueEntity(fields={"inscription", "source"}, errorPath="source", message="Для этой надписи уже есть интерпретация из выбранной публикации. Дополните её.")
 */
class Interpretation implements StringifiableEntityInterface
{
    public const READING_FIELDS = ['text', 'interpretationComment', 'transliteration', 'reconstruction', 'normalization', 'translation'];
    public const AUTHOR_PUBLICATION = 'publication';
    public const AUTHOR_COLLECTIVE = 'collective';
    public const AUTHOR_UNRESOLVED = 'unresolved';

    /** @ORM\Column(name="authorship", type="string", length=20) */
    private string $authorship = self::AUTHOR_PUBLICATION;
    /** @ORM\Column(name="migration_key", type="string", length=100, nullable=true, unique=true) */
    private ?string $migrationKey = null;
    /** Preferences submitted before a new interpretation is attached to its inscription. */
    private array $pendingPreferences = [];

    /**
     * @var int|null
     *
     * @ORM\Id()
     * @ORM\GeneratedValue()
     * @ORM\Column(name="id", type="integer")
     */
    private $id;

    /**
     * @var Inscription|null
     *
     * @ORM\ManyToOne(
     *     targetEntity="App\Persistence\Entity\Epigraphy\Inscription",
     *     cascade={"persist"},
     *     inversedBy="interpretations"
     * )
     * @ORM\JoinColumn(name="inscription_id", referencedColumnName="id", nullable=false)
     */
    private $inscription;

    /**
     * @var BibliographicRecord|null
     *
     * @ORM\ManyToOne(targetEntity="App\Persistence\Entity\Bibliography\BibliographicRecord", cascade={"persist"})
     * @ORM\JoinColumn(name="source_id", referencedColumnName="id", nullable=true)
     * @ORM\OrderBy({"year" = "DESC"})
     */
    private $source;

    /**
     * @var string|null
     *
     * @ORM\Column(name="page_numbers_in_source", type="string", length=255, nullable=true)
     */
    private $pageNumbersInSource;

    /**
     * @var string|null
     *
     * @ORM\Column(name="number_in_source", type="string", length=255, nullable=true)
     */
    private $numberInSource;

    /**
     * @var string|null
     *
     * @ORM\Column(name="origin", type="text", length=65535, nullable=true)
     */
    private $origin;

    /**
     * @var string|null
     *
     * @ORM\Column(name="place_on_carrier", type="text", length=65535, nullable=true)
     */
    private $placeOnCarrier;


    /**
     * @var Collection|WritingMethod[]
     *
     * @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\WritingMethod", cascade={"persist"})
     * @ORM\JoinTable(name="interpretation_writing_method")
     */
    private $writingMethods;

    /**
     * @var Collection|PreservationState[]
     *
     * @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\PreservationState", cascade={"persist"})
     * @ORM\JoinTable(name="interpretation_preservation_state")
     */
    private $preservationStates;

    /**
     * @var Collection|Material[]
     *
     * @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\Material", cascade={"persist"})
     * @ORM\JoinTable(name="interpretation_material")
     */
    private $materials;

    /**
     * @var Collection|Alphabet[]
     *
     * @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\Alphabet", cascade={"persist"})
     * @ORM\JoinTable(name="interpretation_alphabet")
     */
    private $alphabets;

    /**
     * @var string|null
     *
     * @ORM\Column(name="interpretation_comment", type="text", length=65535, nullable=true)
     */
    private $interpretationComment; 

    /**
     * @var string|null
     *
     * @ORM\Column(name="text", type="text", length=65535, nullable=true)
     */
    private $text;


    /**
     * @var string|null
     *
     * @ORM\Column(name="transliteration", type="text", length=65535, nullable=true)
     */
    private $transliteration;

    /**
     * @var string|null
     *
     * @ORM\Column(name="reconstruction", type="text", length=65535, nullable=true)
     */
    private $reconstruction;

    /**
     * @var string|null
     *
     * @ORM\Column(name="normalization", type="text", length=65535, nullable=true)
     */
    private $normalization;

    /**
     * @var string|null
     *
     * @ORM\Column(name="translation", type="text", length=65535, nullable=true)
     */
    private $translation;

    /**
     * @var Collection|ContentCategory[]
     *
     * @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Epigraphy\ContentCategory", cascade={"persist"})
     * @ORM\JoinTable(name="interpretation_content_category")
     */
    private $contentCategories;

    /**
     * @var string|null
     *
     * @ORM\Column(name="description", type="text", length=65535, nullable=true)
     */
    private $description;

    /**
     * @var string|null
     *
     * @ORM\Column(name="date_in_text", type="text", length=65535, nullable=true)
     */
    private $dateInText;

    /**
     * @var string|null
     *
     * @ORM\Column(name="non_stratigraphical_date", type="text", length=65535, nullable=true)
     */
    private $nonStratigraphicalDate;

    /**
     * @var string|null
     *
     * @ORM\Column(name="historical_date", type="text", length=65535, nullable=true)
     */
    private $historicalDate;

    /**
     * @var Collection|File[]
     *
     * @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Media\File", cascade={"persist"})
     * @ORM\JoinTable(name="interpretation_photos")
     */
    private $photos;

    /**
     * @var Collection|File[]
     *
     * @ORM\ManyToMany(targetEntity="App\Persistence\Entity\Media\File", cascade={"persist"})
     * @ORM\JoinTable(name="interpretation_drawings")
     */
    private $drawings;

    public function __construct()
    {
        $this->writingMethods = new ArrayCollection();
        $this->preservationStates = new ArrayCollection();
        $this->materials = new ArrayCollection();
        $this->alphabets = new ArrayCollection();
        $this->contentCategories = new ArrayCollection();
        $this->photos = new ArrayCollection();
        $this->drawings = new ArrayCollection();
    }

    public function __toString(): string
    {
        $name = $this->authorship === self::AUTHOR_COLLECTIVE ? 'Коллектив сайта' : ($this->source ? (string) $this->source->getShortName() : 'Источник требует уточнения');
        return $name;
    }

    public function __clone()
    {
        $this->id = null;
        $this->migrationKey = null;
        $this->pendingPreferences = [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getInscription(): ?Inscription
    {
        return $this->inscription;
    }

    public function setInscription(?Inscription $inscription): self
    {
        $this->inscription = $inscription;
        if ($inscription) {
            foreach ($this->pendingPreferences as $field => $selected) {
                $this->setReadingFirst($field, $selected);
            }
            $this->pendingPreferences = [];
        }

        return $this;
    }

    public function getSource(): ?BibliographicRecord
    {
        return $this->source;
    }

    public function setSource(?BibliographicRecord $source): self
    {
        $this->source = $source;

        return $this;
    }

    public function getPageNumbersInSource(): ?string
    {
        return $this->pageNumbersInSource;
    }

    public function setPageNumbersInSource(?string $pageNumbersInSource): self
    {
        $this->pageNumbersInSource = $pageNumbersInSource;

        return $this;
    }

    public function getNumberInSource(): ?string
    {
        return $this->numberInSource;
    }

    public function setNumberInSource(?string $numberInSource): self
    {
        $this->numberInSource = $numberInSource;

        return $this;
    }

    public function getOrigin(): ?string
    {
        return $this->origin;
    }

    public function setOrigin(?string $origin): self
    {
        $this->origin = $origin;

        return $this;
    }

    public function getPlaceOnCarrier(): ?string
    {
        return $this->placeOnCarrier;
    }

    public function setPlaceOnCarrier(?string $placeOnCarrier): self
    {
        $this->placeOnCarrier = $placeOnCarrier;

        return $this;
    }



    /**
     * @return Collection|WritingMethod[]
     */
    public function getWritingMethods(): Collection
    {
        return $this->writingMethods;
    }

    /**
     * @param Collection|WritingMethod[] $writingMethods
     */
    public function setWritingMethods(Collection $writingMethods): self
    {
        $this->writingMethods = $writingMethods;

        return $this;
    }

    /**
     * @return Collection|PreservationState[]
     */
    public function getPreservationStates(): Collection
    {
        return $this->preservationStates;
    }

    /**
     * @param Collection|PreservationState[] $preservationStates
     */
    public function setPreservationStates(Collection $preservationStates): self
    {
        $this->preservationStates = $preservationStates;

        return $this;
    }

    /**
     * @return Collection|Material[]
     */
    public function getMaterials(): Collection
    {
        return $this->materials;
    }

    /**
     * @param Collection|Material[] $materials
     */
    public function setMaterials(Collection $materials): self
    {
        $this->materials = $materials;

        return $this;
    }

    public function getAlphabets(): Collection
    {
        return $this->alphabets;
    }

    public function setAlphabets(Collection $alphabets): self
    {
        $this->alphabets = $alphabets;

        return $this;
    }

    public function getInterpretationComment(): ?string
    {
        return $this->interpretationComment;
    }

    public function setInterpretationComment(?string $interpretationComment): self
    {
        $this->interpretationComment = $interpretationComment;

        return $this;
    }

    public function getText(): ?string
    {
        return $this->text;
    }

    public function setText(?string $text): self
    {
        $this->text = $text;

        return $this;
    }



    public function getTransliteration(): ?string
    {
        return $this->transliteration;
    }

    public function setTransliteration(?string $transliteration): self
    {
        $this->transliteration = $transliteration;

        return $this;
    }

    public function getReconstruction(): ?string
    {
        return $this->reconstruction;
    }

    public function setReconstruction(?string $reconstruction): self
    {
        $this->reconstruction = $reconstruction;

        return $this;
    }

    public function getNormalization(): ?string
    {
        return $this->normalization;
    }

    public function setNormalization(?string $normalization): self
    {
        $this->normalization = $normalization;

        return $this;
    }

    public function getTranslation(): ?string
    {
        return $this->translation;
    }

    public function setTranslation(?string $translation): self
    {
        $this->translation = $translation;

        return $this;
    }

    /**
     * @return Collection|ContentCategory[]
     */
    public function getContentCategories(): Collection
    {
        return $this->contentCategories;
    }

    /**
     * @return Collection|ContentCategory[]
     */
    public function setContentCategories(Collection $contentCategories): self
    {
        $this->contentCategories = $contentCategories;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;

        return $this;
    }

    public function getDateInText(): ?string
    {
        return $this->dateInText;
    }

    public function setDateInText(?string $dateInText): self
    {
        $this->dateInText = $dateInText;

        return $this;
    }

    public function getNonStratigraphicalDate(): ?string
    {
        return $this->nonStratigraphicalDate;
    }

    public function setNonStratigraphicalDate(?string $nonStratigraphicalDate): self
    {
        $this->nonStratigraphicalDate = $nonStratigraphicalDate;

        return $this;
    }

    public function getHistoricalDate(): ?string
    {
        return $this->historicalDate;
    }

    public function setHistoricalDate(?string $historicalDate): self
    {
        $this->historicalDate = $historicalDate;

        return $this;
    }

    /**
     * @return Collection|File[]
     */
    public function getPhotos(): Collection
    {
        return $this->photos;
    }

    /**
     * @param Collection|File[] $photos
     */
    public function setPhotos(Collection $photos): self
    {
        $this->photos = $photos;

        return $this;
    }

    /**
     * @return Collection|File[]
     */
    public function getDrawings(): Collection
    {
        return $this->drawings;
    }

    /**
     * @param Collection|File[] $drawings
     */
    public function setDrawings(Collection $drawings): self
    {
        $this->drawings = $drawings;

        return $this;
    }
    public function getAuthorship(): string { return $this->authorship; }
    public function setAuthorship(string $value): self { $this->authorship = $value; return $this; }
    public function isUnresolved(): bool { return $this->authorship === self::AUTHOR_UNRESOLVED; }
    public function hasReading(string $field): bool
    {
        if (!in_array($field, self::READING_FIELDS, true)) { return false; }
        $value = $this->{'get'.ucfirst($field)}();
        return preg_match('/[^\s\p{Z}]/u', html_entity_decode(strip_tags($value ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8')) === 1;
    }
    public function isReadingFirst(string $field): bool
    {
        return $this->inscription ? $this->inscription->getPreferredReading($field) === $this : ($this->pendingPreferences[$field] ?? false);
    }
    public function setReadingFirst(string $field, bool $selected): void
    {
        if (!in_array($field, self::READING_FIELDS, true)) { throw new \InvalidArgumentException('Unknown reading field.'); }
        if (!$this->inscription) { $this->pendingPreferences[$field] = $selected; return; }
        if ($selected) { $this->inscription->preferReading($field, $this); }
        elseif ($this->inscription->getPreferredReading($field) === $this) { $this->inscription->preferReading($field, null); }
    }

    /** @Assert\Callback */
    public function validateAuthorship(ExecutionContextInterface $context): void
    {
        if (!in_array($this->authorship, [self::AUTHOR_PUBLICATION, self::AUTHOR_COLLECTIVE], true)) {
            $context->buildViolation('Выберите научную публикацию или коллектив сайта.')->atPath('authorship')->addViolation();
        }
        if ($this->authorship === self::AUTHOR_PUBLICATION && !$this->source) {
            $context->buildViolation('Для интерпретации из публикации обязательно выберите литературу.')->atPath('source')->addViolation();
        }
        foreach (self::READING_FIELDS as $field) {
            if ($this->isReadingFirst($field) && !$this->hasReading($field)) {
                $context->buildViolation('Нельзя показывать первым пустое поле.')->atPath($field.'First')->addViolation();
            }
        }
    }

    public function isTextFirst(): bool { return $this->isReadingFirst('text'); }
    public function setTextFirst(bool $value): void { $this->setReadingFirst('text', $value); }

    public function isInterpretationCommentFirst(): bool { return $this->isReadingFirst('interpretationComment'); }
    public function setInterpretationCommentFirst(bool $value): void { $this->setReadingFirst('interpretationComment', $value); }

    public function isTransliterationFirst(): bool { return $this->isReadingFirst('transliteration'); }
    public function setTransliterationFirst(bool $value): void { $this->setReadingFirst('transliteration', $value); }

    public function isReconstructionFirst(): bool { return $this->isReadingFirst('reconstruction'); }
    public function setReconstructionFirst(bool $value): void { $this->setReadingFirst('reconstruction', $value); }

    public function isNormalizationFirst(): bool { return $this->isReadingFirst('normalization'); }
    public function setNormalizationFirst(bool $value): void { $this->setReadingFirst('normalization', $value); }

    public function isTranslationFirst(): bool { return $this->isReadingFirst('translation'); }
    public function setTranslationFirst(bool $value): void { $this->setReadingFirst('translation', $value); }
}
