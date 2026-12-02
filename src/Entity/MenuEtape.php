<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'menu_etape')]
class MenuEtape
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'etapes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    public ?Menu $menu = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    public string $nom = '';

    #[ORM\Column]
    public int $ordre = 1;

    /** @var Collection<int, Plat> */
    #[ORM\ManyToMany(targetEntity: Plat::class)]
    #[ORM\JoinTable(name: 'menu_etape_plat')]
    #[ORM\JoinColumn(name: 'menu_etape_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    #[ORM\InverseJoinColumn(name: 'plat_id', referencedColumnName: 'id', onDelete: 'CASCADE')]
    private Collection $plats;

    public function __construct()
    {
        $this->plats = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /** @return Collection<int, Plat> */
    public function getPlats(): Collection
    {
        return $this->plats;
    }

    public function addPlat(Plat $plat): void
    {
        if (!$this->plats->contains($plat)) {
            $this->plats->add($plat);
        }
    }

    public function removePlat(Plat $plat): void
    {
        $this->plats->removeElement($plat);
    }
}
