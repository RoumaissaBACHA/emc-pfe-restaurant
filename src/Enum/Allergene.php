<?php

declare(strict_types=1);

namespace App\Enum;

/** Les 14 allergènes à déclaration obligatoire (valeurs = tags Open Food Facts sans préfixe de langue). */
enum Allergene: string
{
    case GLUTEN = 'gluten';
    case CRUSTACES = 'crustaceans';
    case OEUFS = 'eggs';
    case POISSON = 'fish';
    case ARACHIDES = 'peanuts';
    case SOJA = 'soybeans';
    case LAIT = 'milk';
    case FRUITS_A_COQUE = 'nuts';
    case CELERI = 'celery';
    case MOUTARDE = 'mustard';
    case SESAME = 'sesame-seeds';
    case SULFITES = 'sulphur-dioxide-and-sulphites';
    case LUPIN = 'lupin';
    case MOLLUSQUES = 'molluscs';

    public function label(): string
    {
        return match ($this) {
            self::GLUTEN => 'Gluten',
            self::CRUSTACES => 'Crustacés',
            self::OEUFS => 'Œufs',
            self::POISSON => 'Poisson',
            self::ARACHIDES => 'Arachides',
            self::SOJA => 'Soja',
            self::LAIT => 'Lait',
            self::FRUITS_A_COQUE => 'Fruits à coque',
            self::CELERI => 'Céleri',
            self::MOUTARDE => 'Moutarde',
            self::SESAME => 'Sésame',
            self::SULFITES => 'Sulfites',
            self::LUPIN => 'Lupin',
            self::MOLLUSQUES => 'Mollusques',
        };
    }

    /** @return list<string> mots-clés (FR/EN) servant à repérer une incohérence dans un texte d’ingrédients */
    public function motsCles(): array
    {
        return match ($this) {
            self::GLUTEN => ['blé', 'gluten', 'seigle', 'orge', 'avoine', 'épeautre', 'wheat', 'rye', 'barley', 'oats'],
            self::CRUSTACES => ['crevette', 'crevettes', 'crustacé', 'crustacés', 'crabe', 'homard', 'langoustine', 'shrimp', 'crab', 'lobster'],
            self::OEUFS => ['oeuf', 'oeufs', 'œuf', 'œufs', 'egg', 'eggs'],
            self::POISSON => ['poisson', 'saumon', 'thon', 'anchois', 'cabillaud', 'fish', 'salmon', 'tuna'],
            self::ARACHIDES => ['arachide', 'arachides', 'cacahuète', 'cacahuètes', 'peanut', 'peanuts'],
            self::SOJA => ['soja', 'soy', 'soya'],
            self::LAIT => ['lait', 'beurre', 'crème', 'fromage', 'lactose', 'milk', 'butter', 'cream', 'cheese'],
            self::FRUITS_A_COQUE => ['amande', 'amandes', 'noisette', 'noisettes', 'noix', 'pistache', 'cajou', 'almond', 'hazelnut', 'walnut', 'cashew'],
            self::CELERI => ['céleri', 'celeri', 'celery'],
            self::MOUTARDE => ['moutarde', 'mustard'],
            self::SESAME => ['sésame', 'sesame'],
            self::SULFITES => ['sulfite', 'sulfites', 'sulphite', 'sulphites', 'anhydride sulfureux', 'dioxyde de soufre'],
            self::LUPIN => ['lupin'],
            self::MOLLUSQUES => ['moule', 'moules', 'huître', 'huîtres', 'calmar', 'escargot', 'mollusque', 'mussel', 'oyster', 'squid'],
        };
    }

    public function mentionneDans(string $texte): bool
    {
        foreach ($this->motsCles() as $mot) {
            if (1 === preg_match('/(?<!\p{L})'.preg_quote($mot, '/').'(?!\p{L})/iu', $texte)) {
                return true;
            }
        }

        return false;
    }

    /** Accepte « en:milk », « fr:lait » (ignoré si inconnu) ou « milk ». */
    public static function depuisTag(string $tag): ?self
    {
        $tag = strtolower(trim($tag));
        $tag = (string) preg_replace('/^[a-z]{2}:/', '', $tag);

        return self::tryFrom($tag);
    }
}
