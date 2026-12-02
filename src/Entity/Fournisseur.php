<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
#[ORM\Table(name: 'fournisseur')]
class Fournisseur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    public string $nom = '';

    #[ORM\Column(length: 120, nullable: true)]
    public ?string $contact = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Assert\Email]
    public ?string $email = null;

    #[ORM\Column(length: 30, nullable: true)]
    public ?string $telephone = null;

    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public int $delaiLivraisonJours = 2;

    /** @var Collection<int, ProduitFournisseur> */
    #[ORM\OneToMany(targetEntity: ProduitFournisseur::class, mappedBy: 'fournisseur')]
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
}
