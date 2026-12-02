<?php

declare(strict_types=1);

namespace App\Enum;

enum TypeMouvement: string
{
    case ACHAT = 'achat';
    case CONSOMMATION = 'consommation';
    case PERTE = 'perte';
    case INVENTAIRE = 'inventaire';

    public function label(): string
    {
        return match ($this) {
            self::ACHAT => 'Achat',
            self::CONSOMMATION => 'Consommation',
            self::PERTE => 'Perte',
            self::INVENTAIRE => 'Inventaire',
        };
    }
}
