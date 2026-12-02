<?php

declare(strict_types=1);

namespace App\Enum;

enum StatutLigne: string
{
    case EN_ATTENTE = 'en_attente';
    case EN_PREPARATION = 'en_preparation';
    case PRETE = 'prete';
    case SERVIE = 'servie';
    case ANNULEE = 'annulee';

    /** @return list<self> */
    public function transitions(): array
    {
        return match ($this) {
            self::EN_ATTENTE => [self::EN_PREPARATION, self::ANNULEE],
            self::EN_PREPARATION => [self::PRETE],
            self::PRETE => [self::SERVIE],
            default => [],
        };
    }

    public function peutPasserA(self $cible): bool
    {
        return in_array($cible, $this->transitions(), true);
    }

    public function estTerminal(): bool
    {
        return $this === self::SERVIE || $this === self::ANNULEE;
    }

    public function label(): string
    {
        return match ($this) {
            self::EN_ATTENTE => 'En attente',
            self::EN_PREPARATION => 'En préparation',
            self::PRETE => 'Prête',
            self::SERVIE => 'Servie',
            self::ANNULEE => 'Annulée',
        };
    }
}
