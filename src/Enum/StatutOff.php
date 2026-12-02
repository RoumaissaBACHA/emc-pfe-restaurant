<?php

declare(strict_types=1);

namespace App\Enum;

enum StatutOff: string
{
    case TROUVE = 'trouve';
    case INTROUVABLE = 'introuvable';
    case EAN_INVALIDE = 'ean_invalide';
    case ERREUR_API = 'erreur_api';
}
