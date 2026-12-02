<?php

declare(strict_types=1);

namespace App\Enum;

enum MotifPerte: string
{
    case CASSE = 'casse';
    case PEREMPTION = 'peremption';
    case ERREUR_CUISINE = 'erreur_cuisine';
    case AUTRE = 'autre';

    public function label(): string
    {
        return match ($this) {
            self::CASSE => 'Casse',
            self::PEREMPTION => 'Péremption',
            self::ERREUR_CUISINE => 'Erreur en cuisine',
            self::AUTRE => 'Autre',
        };
    }
}
