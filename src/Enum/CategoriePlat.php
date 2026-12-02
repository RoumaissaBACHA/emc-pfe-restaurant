<?php

declare(strict_types=1);

namespace App\Enum;

enum CategoriePlat: string
{
    case ENTREE = 'entree';
    case PLAT = 'plat';
    case DESSERT = 'dessert';
    case BOISSON = 'boisson';

    public function label(): string
    {
        return match ($this) {
            self::ENTREE => 'Entrées',
            self::PLAT => 'Plats',
            self::DESSERT => 'Desserts',
            self::BOISSON => 'Boissons',
        };
    }

    public function ordre(): int
    {
        return match ($this) {
            self::ENTREE => 1,
            self::PLAT => 2,
            self::DESSERT => 3,
            self::BOISSON => 4,
        };
    }
}
