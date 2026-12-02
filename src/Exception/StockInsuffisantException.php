<?php

declare(strict_types=1);

namespace App\Exception;

use App\Enum\UniteBase;

/** Le stock ne peut jamais devenir négatif : l’opération est refusée. */
final class StockInsuffisantException extends \DomainException
{
    public function __construct(string $ingredient, float $requis, float $disponible, UniteBase $unite)
    {
        parent::__construct(sprintf(
            'Stock insuffisant pour « %s » : %s %s requis, %s %s disponible.',
            $ingredient,
            rtrim(rtrim(number_format($requis, 3, '.', ''), '0'), '.'),
            $unite->value,
            rtrim(rtrim(number_format($disponible, 3, '.', ''), '0'), '.'),
            $unite->value
        ));
    }
}
