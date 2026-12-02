<?php

declare(strict_types=1);

namespace App\Enum;

use App\Exception\UniteIncompatibleException;

/** Unités de saisie (recettes, conditionnements, comptages) convertibles vers l’unité de base. */
enum Unite: string
{
    case G = 'g';
    case KG = 'kg';
    case ML = 'ml';
    case CL = 'cl';
    case L = 'l';
    case PIECE = 'piece';

    public function base(): UniteBase
    {
        return match ($this) {
            self::G, self::KG => UniteBase::G,
            self::ML, self::CL, self::L => UniteBase::ML,
            self::PIECE => UniteBase::PIECE,
        };
    }

    public function facteur(): float
    {
        return match ($this) {
            self::G, self::ML, self::PIECE => 1.0,
            self::CL => 10.0,
            self::KG, self::L => 1000.0,
        };
    }

    public function versBase(float $quantite): float
    {
        return round($quantite * $this->facteur(), 3);
    }

    /** Convertit en vérifiant que la famille d’unités correspond à celle attendue. */
    public function versBaseAttendue(float $quantite, UniteBase $attendue, string $contexte = ''): float
    {
        if ($this->base() !== $attendue) {
            throw new UniteIncompatibleException(sprintf(
                'Unité « %s » incompatible avec l’unité de base « %s »%s.',
                $this->value,
                $attendue->value,
                $contexte !== '' ? ' ('.$contexte.')' : ''
            ));
        }

        return $this->versBase($quantite);
    }

    /** @return list<self> */
    public static function pourBase(UniteBase $base): array
    {
        return array_values(array_filter(self::cases(), static fn (self $u): bool => $u->base() === $base));
    }

    public function label(): string
    {
        return match ($this) {
            self::G => 'g (gramme)',
            self::KG => 'kg (kilogramme)',
            self::ML => 'ml (millilitre)',
            self::CL => 'cl (centilitre)',
            self::L => 'l (litre)',
            self::PIECE => 'pièce',
        };
    }
}
