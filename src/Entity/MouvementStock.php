<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\MotifPerte;
use App\Enum\TypeMouvement;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/** Journal immuable de tout changement de stock (quantité signée en unité de base). */
#[ORM\Entity]
#[ORM\Table(name: 'mouvement_stock')]
#[ORM\Index(columns: ['ingredient_id', 'created_at'], name: 'idx_mvt_ingredient_date')]
class MouvementStock
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    public Ingredient $ingredient;

    #[ORM\Column(length: 15, enumType: TypeMouvement::class)]
    public TypeMouvement $type;

    #[ORM\Column]
    public float $quantite;

    #[ORM\Column]
    public float $stockApres;

    /** Coût par unité de base au moment du mouvement (valorisation). */
    #[ORM\Column]
    public float $coutUnitaire;

    #[ORM\Column(length: 20, nullable: true, enumType: MotifPerte::class)]
    public ?MotifPerte $motif = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $commentaire = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?LigneCommande $ligneCommande = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?ProduitFournisseur $produit = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Utilisateur $utilisateur = null;

    public function __construct(Ingredient $ingredient, TypeMouvement $type, float $quantite, float $stockApres, float $coutUnitaire)
    {
        $this->ingredient = $ingredient;
        $this->type = $type;
        $this->quantite = $quantite;
        $this->stockApres = $stockApres;
        $this->coutUnitaire = $coutUnitaire;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }
}
