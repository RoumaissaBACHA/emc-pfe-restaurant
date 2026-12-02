<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

trait SchemaTrait
{
    /** Recrée un schéma vide (base de TEST uniquement). */
    protected function reinitialiserSchema(EntityManagerInterface $em): void
    {
        if ('test' !== ($_SERVER['APP_ENV'] ?? '')) {
            throw new \LogicException('Les tests de base de données ne tournent qu’avec APP_ENV=test.');
        }
        $outil = new SchemaTool($em);
        $outil->dropDatabase();
        $outil->createSchema($em->getMetadataFactory()->getAllMetadata());
        $em->clear();
    }
}
