<?php

declare(strict_types=1);

namespace App\Enum;

/** Unités canoniques de stockage : tout le stock est exprimé dans l’une d’elles. */
enum UniteBase: string
{
    case G = 'g';
    case ML = 'ml';
    case PIECE = 'piece';

    public function label(): string
    {
        return match ($this) {
            self::G => 'Grammes (g)',
            self::ML => 'Millilitres (ml)',
            self::PIECE => 'Pièces',
        };
    }
}
