<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

final class SecurityController extends AppController
{
    #[Route('/', name: 'app_accueil')]
    public function accueil(): Response
    {
        if ($this->isGranted('ROLE_GERANT')) {
            return $this->redirectToRoute('app_dashboard');
        }
        if ($this->isGranted('ROLE_CUISINE')) {
            return $this->redirectToRoute('cuisine_index');
        }

        return $this->redirectToRoute('salle_index');
    }

    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $utils): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('app_accueil');
        }

        return $this->render('security/login.html.twig', [
            'last_username' => $utils->getLastUsername(),
            'error' => $utils->getLastAuthenticationError(),
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): never
    {
        throw new \LogicException('Intercepté par le pare-feu.');
    }
}
