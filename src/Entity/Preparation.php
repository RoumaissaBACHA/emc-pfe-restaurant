<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\UniteBase;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/** Préparation de base réutilisable (sauce, pâte, fond…), non stockée : décomposée en ingrédients. */
#[ORM\Entity]
#[ORM\Table(name: 'preparation')]
#[UniqueEntity(fields: ['nom'], message: 'Une préparation porte déjà ce nom.')]
class Preparation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank]
    public string $nom = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $description = null;

    /** Quantité produite par la recette, en unité de base (ex. 2000 g de sauce). */
    #[ORM\Column]
    #[Assert\Positive(message: 'Le rendement doit être strictement positif.')]
    public float $rendementQuantite = 1000.0;

    #[ORM\Column(length: 10, enumType: UniteBase::class)]
    public UniteBase $rendementUnite = UniteBase::G;

    /** @var Collection<int, PreparationIngredient> */
    #[ORM\OneToMany(targetEntity: PreparationIngredient::class, mappedBy: 'preparation', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return Collection<int, PreparationIngredient> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(PreparationIngredient $ligne): void
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
        }
        $ligne->preparation = $this;
    }
}
