<?php

declare(strict_types=1);

namespace App\Dto;

use App\Enum\Allergene;
use App\Enum\StatutOff;

final readonly class OffResultat
{
    /**
     * @param list<Allergene> $allergenes
     * @param list<string>    $incoherences
     */
    public function __construct(
        public StatutOff $statut,
        public ?string $nom = null,
        public array $allergenes = [],
        public array $incoherences = [],
        public bool $informationAbsente = false,
        public ?string $message = null,
    ) {
    }
}
