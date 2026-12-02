<?php

declare(strict_types=1);

namespace App\Enum;

enum StatutCommande: string
{
    case OUVERTE = 'ouverte';
    case ENVOYEE = 'envoyee';
    case TERMINEE = 'terminee';
    case ANNULEE = 'annulee';

    public function label(): string
    {
        return match ($this) {
            self::OUVERTE => 'Brouillon',
            self::ENVOYEE => 'En cuisine',
            self::TERMINEE => 'Terminée',
            self::ANNULEE => 'Annulée',
        };
    }

    public function estCloturee(): bool
    {
        return $this === self::TERMINEE || $this === self::ANNULEE;
    }
}
