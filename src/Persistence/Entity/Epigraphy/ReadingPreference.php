<?php

declare(strict_types=1);

namespace App\Persistence\Entity\Epigraphy;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * @ORM\Entity
 * @ORM\Table(name="inscription_field_preference", uniqueConstraints={@ORM\UniqueConstraint(name="one_preference_per_field", columns={"inscription_id", "field_key"})})
 */
class ReadingPreference
{
    /** @ORM\Id @ORM\GeneratedValue @ORM\Column(type="integer") */
    private ?int $id = null;
    /** @ORM\ManyToOne(targetEntity="Inscription", inversedBy="readingPreferences")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE") */
    private Inscription $inscription;
    /** @ORM\Column(name="field_key", type="string", length=40) */
    private string $fieldKey;
    /** @ORM\ManyToOne(targetEntity="Interpretation")
     * @ORM\JoinColumn(nullable=true, onDelete="SET NULL") */
    private ?Interpretation $interpretation = null;

    public function __construct(Inscription $inscription, string $fieldKey)
    {
        if (!in_array($fieldKey, Interpretation::READING_FIELDS, true)) {
            throw new \InvalidArgumentException('Unknown reading field.');
        }
        $this->inscription = $inscription;
        $this->fieldKey = $fieldKey;
    }

    public function getFieldKey(): string { return $this->fieldKey; }
    public function getInterpretation(): ?Interpretation { return $this->interpretation; }
    public function setInterpretation(?Interpretation $value): void { $this->interpretation = $value; }

    /** @Assert\Callback */
    public function validate(ExecutionContextInterface $context): void
    {
        if (!$this->interpretation) { return; }
        if ($this->interpretation->getInscription() !== $this->inscription) {
            $context->buildViolation('Выбранная интерпретация должна относиться к этой надписи.')->addViolation();
        }
        if (!$this->interpretation->hasReading($this->fieldKey)) {
            $context->buildViolation('Нельзя показывать первым пустое поле.')->addViolation();
        }
    }
}
