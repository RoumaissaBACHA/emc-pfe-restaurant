<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\UniteBase;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'ingredient')]
#[UniqueEntity(fields: ['nom'], message: 'Un ingrédient porte déjà ce nom.')]
class Ingredient
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    public string $nom = '';

    #[ORM\Column(length: 10, enumType: UniteBase::class)]
    public UniteBase $uniteBase = UniteBase::G;

    /** Stock courant, en unité de base. Modifié uniquement par StockManager (jamais négatif). */
    #[ORM\Column]
    public float $stockActuel = 0.0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public float $seuilAlerte = 0.0;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public float $stockCible = 0.0;

    /** Coût moyen pondéré par unité de base (CUMP). */
    #[ORM\Column]
    public float $coutMoyenUnitaire = 0.0;

    /** @var Collection<int, ProduitFournisseur> */
    #[ORM\OneToMany(targetEntity: ProduitFournisseur::class, mappedBy: 'ingredient')]
    private Collection $produits;

    public function __construct()
    {
        $this->produits = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return Collection<int, ProduitFournisseur> */
    public function getProduits(): Collection
    {
        return $this->produits;
    }

    public function estEnAlerte(): bool
    {
        return $this->seuilAlerte > 0 && $this->stockActuel <= $this->seuilAlerte;
    }
}
