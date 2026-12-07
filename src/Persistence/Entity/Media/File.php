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

namespace App\Persistence\Entity\Media;

use Doctrine\ORM\Mapping as ORM;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use RuntimeException;
use App\Persistence\Entity\Bibliography\BibliographicRecord;

/**
 * @ORM\Entity()
 */
class File
{
    public const SOURCE_PUBLICATION = 'publication';
    public const SOURCE_MUSEUM = 'museum';
    public const SOURCE_PERSONAL = 'personal';
    public const SOURCE_OTHER = 'other';

    /** @ORM\Column(name="source_type", type="string", length=20, nullable=true)
     * @Assert\Choice(choices={"publication", "museum", "personal", "other"}) */
    private ?string $sourceType = null;
    /** @ORM\ManyToOne(targetEntity="App\Persistence\Entity\Bibliography\BibliographicRecord")
     * @ORM\JoinColumn(name="source_publication_id", nullable=true) */
    private ?BibliographicRecord $sourcePublication = null;
    /** @ORM\Column(name="source_pages", type="string", length=255) @Assert\Length(max=255) */
    private string $sourcePages = '';
    /** @ORM\Column(name="source_number", type="string", length=255) @Assert\Length(max=255) */
    private string $sourceNumber = '';
    /** @ORM\Column(name="source_institution", type="string", length=255, nullable=true) @Assert\Length(max=255) */
    private ?string $sourceInstitution = null;
    /** @ORM\Column(name="source_inventory_number", type="string", length=255, nullable=true) @Assert\Length(max=255) */
    private ?string $sourceInventoryNumber = null;
    /** @ORM\Column(name="source_date", type="string", length=255, nullable=true) @Assert\Length(max=255) */
    private ?string $sourceDate = null;
    /** @ORM\Column(name="source_note", type="text", nullable=true) */
    private ?string $sourceNote = null;

    public function getSourceType(): ?string { return $this->sourceType; }
    public function setSourceType(?string $v): self { $this->sourceType = $v; return $this; }
    public function getSourcePublication(): ?BibliographicRecord { return $this->sourcePublication; }
    public function setSourcePublication(?BibliographicRecord $v): self { $this->sourcePublication = $v; return $this; }
    public function getSourcePages(): string { return $this->sourcePages; }
    public function setSourcePages(?string $v): self { $this->sourcePages = $v ?? ''; return $this; }
    public function getSourceNumber(): string { return $this->sourceNumber; }
    public function setSourceNumber(?string $v): self { $this->sourceNumber = $v ?? ''; return $this; }
    public function getSourceInstitution(): ?string { return $this->sourceInstitution; }
    public function setSourceInstitution(?string $v): self { $this->sourceInstitution = $v === '' ? null : $v; return $this; }
    public function getSourceInventoryNumber(): ?string { return $this->sourceInventoryNumber; }
    public function setSourceInventoryNumber(?string $v): self { $this->sourceInventoryNumber = $v === '' ? null : $v; return $this; }
    public function getSourceDate(): ?string { return $this->sourceDate; }
    public function setSourceDate(?string $v): self { $this->sourceDate = $v === '' ? null : $v; return $this; }
    public function getSourceNote(): ?string { return $this->sourceNote; }
    public function setSourceNote(?string $v): self { $this->sourceNote = $v === '' ? null : $v; return $this; }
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
     * @ORM\Column(name="file_name", type="string", length=255, unique=true)
     */
    private $fileName;

    /**
     * @var string|null
     *
     * @ORM\Column(name="media_type", type="string", length=255)
     */
    private $mediaType;

    /**
     * @var string|null
     *
     * @ORM\Column(name="url", type="string", length=2048, nullable=true)
     */
    private $url;

    /**
     * @var string|null
     *
     * @ORM\Column(name="description", type="text", length=65535, nullable=true)
     */
    private $description;

    /**
     * @var string|null
     *
     * @ORM\Column(name="binary_content", type="binary", length=16777215, nullable=true)
     */
    private $binaryContent;

    /**
     * @var string|null
     *
     * @ORM\Column(name="hash", type="string", length=32, options={"fixed" = true}, unique=true)
     */
    private $hash;

    /**
     * @var array|null
     *
     * @ORM\Column(name="metadata", type="json", nullable=true)
     */
    private $metadata;

    /** @ORM\OneToMany(targetEntity="FileBibliographicSource", mappedBy="file", cascade={"persist", "remove"}, orphanRemoval=true)
     * @ORM\OrderBy({"id"="ASC"}) @Assert\Valid */
    private Collection $bibliographicSources;

    /** @ORM\Column(name="original_author", type="string", length=255, nullable=true) @Assert\Length(max=255) */
    private ?string $originalAuthor = null;
    public function getOriginalAuthor(): ?string { return $this->originalAuthor; }
    public function setOriginalAuthor(?string $value): self { $this->originalAuthor = $value === '' ? null : $value; return $this; }

    public function __construct() { $this->bibliographicSources = new ArrayCollection(); }
    public function getBibliographicSources(): Collection { return $this->bibliographicSources; }
    public function addBibliographicSource(FileBibliographicSource $value): self
    {
        if (!$this->bibliographicSources->contains($value)) { $this->bibliographicSources->add($value); $value->setFile($this); }
        return $this;
    }
    public function removeBibliographicSource(FileBibliographicSource $value): self
    {
        if ($this->bibliographicSources->removeElement($value) && $value->getFile() === $this) { $value->setFile(null); }
        return $this;
    }

    /** @Assert\Callback */
    public function validateMediaSource(ExecutionContextInterface $context): void
    {
        $required = match ($this->sourceType) {
            self::SOURCE_PUBLICATION => ['sourcePublication' => $this->sourcePublication],
            self::SOURCE_MUSEUM => ['sourceInstitution' => trim($this->sourceInstitution ?? '')],
            self::SOURCE_PERSONAL => ['originalAuthor' => trim($this->originalAuthor ?? '')],
            default => [],
        };
        foreach ($required as $field => $value) {
            if (!$value) { $context->buildViolation('Заполните источник файла.')->atPath($field)->addViolation(); }
        }
        if ($this->sourceType !== self::SOURCE_PUBLICATION && ($this->sourcePublication || $this->sourcePages !== '' || $this->sourceNumber !== '')
            || $this->sourceType !== self::SOURCE_MUSEUM && ($this->sourceInstitution || $this->sourceInventoryNumber)
            || in_array($this->sourceType, [self::SOURCE_PUBLICATION, self::SOURCE_OTHER], true) && ($this->originalAuthor || $this->sourceDate)
            || $this->sourceType === self::SOURCE_PUBLICATION && $this->sourceNote) {
            $context->buildViolation('У файла может быть только один источник выбранного типа.')->atPath('sourceType')->addViolation();
        }
    }

    public function __toString(): string
    {
        return (string) $this->fileName;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFileName(): ?string
    {
        return $this->fileName;
    }

    public function setFileName(?string $fileName): self
    {
        $this->fileName = $fileName;

        return $this;
    }

    public function getMediaType(): ?string
    {
        return $this->mediaType;
    }

    public function setMediaType(?string $mediaType): self
    {
        $this->mediaType = $mediaType;

        return $this;
    }

    public function getUrl(): ?string
    {
        return $this->url;
    }

    public function setUrl(?string $url): self
    {
        $this->url = $url;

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

    public function getBinaryContent(): ?string
    {
        return $this->binaryContent;
    }

    public function setBinaryContent(?string $binaryContent): self
    {
        $this->binaryContent = $binaryContent;

        return $this;
    }

    public function getHash(): ?string
    {
        return $this->hash;
    }

    public function setHash(?string $hash): self
    {
        $this->hash = $hash;

        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;

        return $this;
    }

    public function getOsfFileId(): string
    {
        $metadata = $this->getMetadata() ?? [];

        if (!\array_key_exists('osf', $metadata)) {
            throw new RuntimeException(
                sprintf('File with id "%s" does not contain OSF metadata', $this->id)
            );
        }

        $osfMetadata = $metadata['osf'];

        if (!\array_key_exists('id', $osfMetadata)) {
            throw new RuntimeException(
                sprintf('OSF metadata of file with id "%s" does not contain OSF file id', $this->id)
            );
        }

        $id = $osfMetadata['id'];
        $idParts = explode('/', $id);

        if (2 !== \count($idParts)) {
            throw new RuntimeException(
                sprintf('OSF file id of file with id "%s" has unknown format: "%s" ', $this->id, $id)
            );
        }

        return $idParts[1];
    }

    public function setOsfFileId(string $osfFileId): self
    {
        $metadata = $this->getMetadata() ?? [];

        if (!\array_key_exists('osf', $metadata)) {
            $metadata['osf'] = [];
        }

        $metadata['osf']['id'] = $osfFileId;

        $this->setMetadata($metadata);

        return $this;
    }
}
