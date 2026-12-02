<?php

declare(strict_types=1);

namespace App\Enum;

/** Fiabilité de l’information allergène d’un produit acheté. */
enum StatutAllergenes: string
{
    case INCONNU = 'inconnu';
    case CONFIRME = 'confirme';
    case MANUEL = 'manuel';
    case INCOHERENT = 'incoherent';

    public function label(): string
    {
        return match ($this) {
            self::INCONNU => 'Inconnu',
            self::CONFIRME => 'Confirmé (Open Food Facts)',
            self::MANUEL => 'Saisi manuellement',
            self::INCOHERENT => 'Incohérent : à vérifier',
        };
    }
}
