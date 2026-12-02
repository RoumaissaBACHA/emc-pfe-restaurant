<?php

declare(strict_types=1);

namespace App\Service;

/** Validation d’un code-barres GS1 (EAN-8, UPC-12, EAN-13, GTIN-14) avec clé de contrôle. */
final class Ean
{
    public static function estValide(string $ean): bool
    {
        if (1 !== preg_match('/^(\d{8}|\d{12,14})$/', $ean)) {
            return false;
        }
        $chiffres = array_map('intval', str_split($ean));
        $cle = array_pop($chiffres);
        $somme = 0;
        $poids = 3;
        foreach (array_reverse($chiffres) as $chiffre) {
            $somme += $chiffre * $poids;
            $poids = 3 === $poids ? 1 : 3;
        }

        return (10 - $somme % 10) % 10 === $cle;
    }
}
