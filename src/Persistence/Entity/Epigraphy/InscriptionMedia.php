<?php

declare(strict_types=1);

namespace App\Persistence\Entity\Epigraphy;

use App\Persistence\Entity\Media\File;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/** @ORM\Entity
 * @ORM\Table(name="inscription_media", uniqueConstraints={@ORM\UniqueConstraint(name="uniq_inscription_media", columns={"inscription_id", "file_id", "role"})})
 * @UniqueEntity(fields={"inscription", "file", "role"}, message="Этот файл уже прикреплён к надписи в этой категории.") */
class InscriptionMedia
{
    public const ROLES = ['Фотография' => 'photos', 'Прорись' => 'drawings'];

    /** @ORM\Id @ORM\GeneratedValue @ORM\Column(type="integer") */
    private ?int $id = null;
    /** @ORM\ManyToOne(targetEntity="Inscription", inversedBy="media") @ORM\JoinColumn(nullable=false, onDelete="CASCADE") */
    private ?Inscription $inscription = null;
    /** @ORM\ManyToOne(targetEntity="App\Persistence\Entity\Media\File") @ORM\JoinColumn(nullable=false) @Assert\NotNull */
    private ?File $file = null;
    /** @ORM\Column(type="string", length=20) @Assert\Choice(choices={"photos", "drawings"}) */
    private string $role = 'photos';
    /** @ORM\Column(name="is_shown_on_site", type="boolean") */
    private bool $isShownOnSite = true;

    public function getId(): ?int { return $this->id; }
    public function getInscription(): ?Inscription { return $this->inscription; }
    public function setInscription(?Inscription $value): self { $this->inscription = $value; return $this; }
    public function getFile(): ?File { return $this->file; }
    public function setFile(?File $value): self { $this->file = $value; return $this; }
    public function getRole(): string { return $this->role; }
    public function setRole(string $value): self { $this->role = $value; return $this; }
    public function isShownOnSite(): bool { return $this->isShownOnSite; }
    public function setIsShownOnSite(bool $value): self { $this->isShownOnSite = $value; return $this; }
    public function __toString(): string { return $this->file ? (string) $this->file : 'Медиафайл'; }
    public function __clone() { $this->id = null; $this->inscription = null; }
}
