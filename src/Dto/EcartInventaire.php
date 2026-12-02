<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Ingredient;

final readonly class EcartInventaire
{
    public function __construct(
        public Ingredient $ingredient,
        public float $theorique,
        public float $compte,
        public float $ecart,
        public float $valeur,
    ) {
    }
}
