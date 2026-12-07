<?php

declare(strict_types=1);

namespace App\Persistence\Entity\Media;

use App\Persistence\Entity\Bibliography\BibliographicRecord;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** @ORM\Entity
 * @ORM\Table(name="file_bibliographic_source", uniqueConstraints={@ORM\UniqueConstraint(name="uniq_file_citation", columns={"file_id", "source_id", "page_numbers_in_source", "number_in_source"})}) */
class FileBibliographicSource
{
    /** @ORM\Id @ORM\GeneratedValue @ORM\Column(type="integer") */
    private ?int $id = null;
    /** @ORM\ManyToOne(targetEntity="File", inversedBy="bibliographicSources") @ORM\JoinColumn(nullable=false, onDelete="CASCADE") */
    private ?File $file = null;
    /** @ORM\ManyToOne(targetEntity="App\Persistence\Entity\Bibliography\BibliographicRecord") @ORM\JoinColumn(nullable=false) @Assert\NotNull(message="Выберите публикацию.") */
    private ?BibliographicRecord $source = null;
    /** @ORM\Column(name="page_numbers_in_source", type="string", length=255) */
    private string $pageNumbersInSource = '';
    /** @ORM\Column(name="number_in_source", type="string", length=255) */
    private string $numberInSource = '';

    public function getId(): ?int { return $this->id; }
    public function getFile(): ?File { return $this->file; }
    public function setFile(?File $value): self { $this->file = $value; return $this; }
    public function getSource(): ?BibliographicRecord { return $this->source; }
    public function setSource(?BibliographicRecord $value): self { $this->source = $value; return $this; }
    public function getPageNumbersInSource(): string { return $this->pageNumbersInSource; }
    public function setPageNumbersInSource(?string $value): self { $this->pageNumbersInSource = $value ?? ''; return $this; }
    public function getNumberInSource(): string { return $this->numberInSource; }
    public function setNumberInSource(?string $value): self { $this->numberInSource = $value ?? ''; return $this; }
    public function __toString(): string { return $this->source ? (string) $this->source : 'Источник файла'; }
}
