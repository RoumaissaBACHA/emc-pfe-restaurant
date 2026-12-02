<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\Allergene;
use App\Enum\StatutAllergenes;
use App\Enum\Unite;
use App\Service\Ean;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/** Produit acheté chez un fournisseur (référence commerciale) rattaché à un ingrédient. */
#[ORM\Entity]
#[ORM\Table(name: 'produit_fournisseur')]
class ProduitFournisseur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'produits')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    public ?Ingredient $ingredient = null;

    #[ORM\ManyToOne(inversedBy: 'produits')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull]
    public ?Fournisseur $fournisseur = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    public string $designation = '';

    #[ORM\Column(length: 14, nullable: true)]
    public ?string $codeBarres = null;

    /** Quantité contenue dans un conditionnement d’achat (ex. 5 pour un sac de 5 kg). */
    #[ORM\Column]
    #[Assert\Positive]
    public float $conditionnementQuantite = 1.0;

    #[ORM\Column(length: 10, enumType: Unite::class)]
    public Unite $conditionnementUnite = Unite::KG;

    /** Prix d’achat HT d’un conditionnement. */
    #[ORM\Column]
    #[Assert\PositiveOrZero]
    public float $prixAchat = 0.0;

    /** @var list<string> valeurs de l’enum Allergene (cache local, voir OpenFoodFactsService) */
    #[ORM\Column(type: Types::JSON)]
    public array $allergenes = [];

    #[ORM\Column(length: 12, enumType: StatutAllergenes::class)]
    public StatutAllergenes $statutAllergenes = StatutAllergenes::INCONNU;

    #[ORM\Column(length: 20, nullable: true)]
    public ?string $sourceAllergenes = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    public ?\DateTimeImmutable $allergenesMajAt = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $offNom = null;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $offMessage = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Assert\Callback]
    public function valider(ExecutionContextInterface $context): void
    {
        if (null !== $this->ingredient && $this->conditionnementUnite->base() !== $this->ingredient->uniteBase) {
            $context->buildViolation('Le conditionnement doit être dans la même famille d’unités que l’ingrédient ({{ base }}).')
                ->setParameter('{{ base }}', $this->ingredient->uniteBase->value)
                ->atPath('conditionnementUnite')
                ->addViolation();
        }
        if (null !== $this->codeBarres && !Ean::estValide($this->codeBarres)) {
            $context->buildViolation('Code-barres invalide (clé de contrôle EAN incorrecte).')
                ->atPath('codeBarres')
                ->addViolation();
        }
    }

    public function quantiteBase(): float
    {
        return $this->conditionnementUnite->versBase($this->conditionnementQuantite);
    }

    public function prixParUniteBase(): float
    {
        $q = $this->quantiteBase();

        return $q > 0 ? $this->prixAchat / $q : 0.0;
    }

    /** @return list<Allergene> */
    public function allergenesEnum(): array
    {
        return array_values(array_filter(array_map(
            static fn (string $v): ?Allergene => Allergene::tryFrom($v),
            $this->allergenes
        )));
    }

    /** @param list<Allergene> $allergenes */
    public function definirAllergenes(array $allergenes): void
    {
        $valeurs = array_map(static fn (Allergene $a): string => $a->value, $allergenes);
        $this->allergenes = array_values(array_unique($valeurs));
    }
}
