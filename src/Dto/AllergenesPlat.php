<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\Allergene;

final readonly class AllergenesPlat
{
    /**
     * @param list<Allergene> $allergenes
     * @param list<string>    $ingredientsInconnus   aucune information allergène exploitable
     * @param list<string>    $ingredientsAVerifier  information incohérente (principe de précaution appliqué)
     */
    public function __construct(
        public array $allergenes,
        public array $ingredientsInconnus,
        public array $ingredientsAVerifier,
    ) {
    }

    public function estComplet(): bool
    {
        return [] === $this->ingredientsInconnus && [] === $this->ingredientsAVerifier;
    }
}
