<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\CategoriePlat;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'plat')]
class Plat
{
    /** TVA de la restauration (Maroc : 10 %). Les prix de vente sont TTC. */
    public const TAUX_TVA = 0.10;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 140)]
    #[Assert\NotBlank]
    public string $nom = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $description = null;

    #[ORM\Column(length: 12, enumType: CategoriePlat::class)]
    public CategoriePlat $categorie = CategoriePlat::PLAT;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public float $prixVente = 0.0;

    /** Présent à la carte (choix du gérant). */
    #[ORM\Column]
    public bool $actif = true;

    /** Calculé : faux dès qu’un ingrédient manque (voir StockManager::rafraichirDisponibilites). */
    #[ORM\Column]
    public bool $disponible = true;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    /** @var Collection<int, PlatIngredient> */
    #[ORM\OneToMany(targetEntity: PlatIngredient::class, mappedBy: 'plat', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $ingredients;

    /** @var Collection<int, PlatPreparation> */
    #[ORM\OneToMany(targetEntity: PlatPreparation::class, mappedBy: 'plat', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $preparations;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->ingredients = new ArrayCollection();
        $this->preparations = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return Collection<int, PlatIngredient> */
    public function getIngredients(): Collection
    {
        return $this->ingredients;
    }

    /** @return Collection<int, PlatPreparation> */
    public function getPreparations(): Collection
    {
        return $this->preparations;
    }

    public function addIngredient(PlatIngredient $ligne): void
    {
        if (!$this->ingredients->contains($ligne)) {
            $this->ingredients->add($ligne);
        }
        $ligne->plat = $this;
    }

    public function addPreparation(PlatPreparation $ligne): void
    {
        if (!$this->preparations->contains($ligne)) {
            $this->preparations->add($ligne);
        }
        $ligne->plat = $this;
    }

    public function prixHt(): float
    {
        return $this->prixVente / (1 + self::TAUX_TVA);
    }
}
