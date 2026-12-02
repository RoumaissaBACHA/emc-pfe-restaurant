<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Unite;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity]
#[ORM\Table(name: 'preparation_ingredient')]
class PreparationIngredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Preparation $preparation = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Choisissez un ingrédient.')]
    public ?Ingredient $ingredient = null;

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
        if (null !== $this->ingredient && $this->unite->base() !== $this->ingredient->uniteBase) {
            $context->buildViolation('Unité incompatible : cet ingrédient est géré en {{ base }}.')
                ->setParameter('{{ base }}', $this->ingredient->uniteBase->value)
                ->atPath('unite')
                ->addViolation();
        }
    }

    public function quantiteBase(): float
    {
        return $this->unite->versBaseAttendue($this->quantite, $this->ingredient->uniteBase, $this->ingredient->nom);
    }
}
