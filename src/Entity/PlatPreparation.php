<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Unite;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Quantité de préparation de base entrant dans un plat (exprimée dans la famille d’unités du rendement). */
#[ORM\Entity]
#[ORM\Table(name: 'plat_preparation')]
class PlatPreparation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'preparations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Plat $plat = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez une préparation.')]
    public ?Preparation $preparation = null;

    #[ORM\Column]
    #[Assert\Positive(message: 'La quantité doit être strictement positive.')]
    public float $quantite = 0.0;

    #[ORM\Column(length: 10, enumType: Unite::class)]
    public Unite $unite = Unite::G;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Assert\Callback]
    public function valider(ExecutionContextInterface $context): void
    {
        if (null !== $this->preparation && $this->unite->base() !== $this->preparation->rendementUnite) {
            $context->buildViolation('Unité incompatible : cette préparation est exprimée en {{ base }}.')
                ->setParameter('{{ base }}', $this->preparation->rendementUnite->value)
                ->atPath('unite')
                ->addViolation();
        }
    }

    public function quantiteBase(): float
    {
        return $this->unite->versBaseAttendue($this->quantite, $this->preparation->rendementUnite, $this->preparation->nom);
    }
}
