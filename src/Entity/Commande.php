<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\StatutCommande;
use App\Enum\StatutLigne;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'commande')]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    public string $numeroTable = '';

    #[ORM\Column]
    public int $couverts = 1;

    #[ORM\Column(length: 12, enumType: StatutCommande::class)]
    public StatutCommande $statut = StatutCommande::OUVERTE;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    public ?Utilisateur $serveur = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $closedAt = null;

    /** @var Collection<int, LigneCommande> */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->lignes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return Collection<int, LigneCommande> */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneCommande $ligne): void
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
        }
        $ligne->commande = $this;
    }

    public function totalTtc(): float
    {
        $total = 0.0;
        foreach ($this->lignes as $ligne) {
            if (StatutLigne::ANNULEE !== $ligne->statut) {
                $total += $ligne->totalTtc();
            }
        }

        return round($total, 2);
    }
}
