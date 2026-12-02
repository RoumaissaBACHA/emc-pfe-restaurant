<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\StatutLigne;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Un plat commandé. Le prix et le coût matière sont FIGÉS sur la ligne :
 * l’historique des marges ne bouge plus quand les prix évoluent.
 */
#[ORM\Entity]
#[ORM\Table(name: 'ligne_commande')]
class LigneCommande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'lignes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Commande $commande = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    public ?Plat $plat = null;

    #[ORM\Column]
    public int $quantite = 1;

    #[ORM\Column(length: 15, enumType: StatutLigne::class)]
    public StatutLigne $statut = StatutLigne::EN_ATTENTE;

    /** Prix unitaire TTC figé (part du prix du menu pour une ligne issue d’un menu). */
    #[ORM\Column]
    public float $prixUnitaireTtc = 0.0;

    /** Coût matière TOTAL de la ligne, figé à la consommation du stock (null avant). */
    #[ORM\Column(nullable: true)]
    public ?float $coutMatiere = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Menu $menu = null;

    #[ORM\Column(length: 200, nullable: true)]
    public ?string $menuLibelle = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $commentaire = null;

    #[ORM\Column]
    public bool $stockConsomme = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $consommeAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function totalTtc(): float
    {
        return round($this->quantite * $this->prixUnitaireTtc, 2);
    }
}
