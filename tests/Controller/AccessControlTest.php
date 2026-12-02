<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Utilisateur;
use App\Tests\Support\SchemaTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessControlTest extends WebTestCase
{
    use SchemaTrait;

    private function client(?string $role = null): KernelBrowser
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $this->reinitialiserSchema($em);
        if (null !== $role) {
            $u = new Utilisateur();
            $u->email = strtolower($role).'@test.local';
            $u->nom = $role;
            $u->roles = ['ROLE_'.$role];
            $u->password = 'x';
            $em->persist($u);
            $em->flush();
            $client->loginUser($u, 'main');
        }

        return $client;
    }

    public function testPagesPubliques(): void
    {
        $client = $this->client();
        $client->request('GET', '/login');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/carte');
        self::assertResponseIsSuccessful();
    }

    public function testAnonymeRedirigeVersLaConnexion(): void
    {
        $client = $this->client();
        foreach (['/gerant/dashboard', '/salle', '/cuisine', '/'] as $url) {
            $client->request('GET', $url);
            self::assertResponseRedirects('http://localhost/login');
        }
    }

    public function testServeurNAccedePasAuBackOffice(): void
    {
        $client = $this->client('SERVEUR');
        $client->request('GET', '/gerant/dashboard');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/cuisine');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/salle');
        self::assertResponseIsSuccessful();
    }

    public function testCuisineNAccedePasALaSalleNiAuBackOffice(): void
    {
        $client = $this->client('CUISINE');
        $client->request('GET', '/cuisine');
        self::assertResponseIsSuccessful();
        $client->request('GET', '/salle');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/gerant/plats');
        self::assertResponseStatusCodeSame(403);
    }

    public function testGerantAccedeATout(): void
    {
        $client = $this->client('GERANT');
        foreach (['/gerant/dashboard', '/gerant/plats', '/gerant/ingredients', '/gerant/stock', '/salle', '/cuisine'] as $url) {
            $client->request('GET', $url);
            self::assertResponseIsSuccessful($url);
        }
    }
}
