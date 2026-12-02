<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Menu composé : une suite d’étapes, chacune au choix parmi plusieurs plats. */
#[ORM\Entity]
#[ORM\Table(name: 'menu')]
class Menu
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 140)]
    #[Assert\NotBlank]
    public string $nom = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    public ?string $description = null;

    /** Prix TTC du menu complet. */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public float $prix = 0.0;

    #[ORM\Column]
    public bool $actif = true;

    /** @var Collection<int, MenuEtape> */
    #[ORM\OneToMany(targetEntity: MenuEtape::class, mappedBy: 'menu', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['ordre' => 'ASC'])]
    private Collection $etapes;

    public function __construct()
    {
        $this->etapes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return Collection<int, MenuEtape> */
    public function getEtapes(): Collection
    {
        return $this->etapes;
    }

    public function addEtape(MenuEtape $etape): void
    {
        if (!$this->etapes->contains($etape)) {
            $this->etapes->add($etape);
        }
        $etape->menu = $this;
    }

    /** Disponible si actif et si chaque étape a au moins un plat commandable. */
    public function estDisponible(): bool
    {
        if (!$this->actif || $this->etapes->isEmpty()) {
            return false;
        }
        foreach ($this->etapes as $etape) {
            $ok = false;
            foreach ($etape->getPlats() as $plat) {
                if ($plat->actif && $plat->disponible) {
                    $ok = true;
                    break;
                }
            }
            if (!$ok) {
                return false;
            }
        }

        return true;
    }
}
