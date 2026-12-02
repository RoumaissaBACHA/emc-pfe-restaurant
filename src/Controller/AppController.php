<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

abstract class AppController extends AbstractController
{
    protected function verifierCsrf(Request $request, string $id): void
    {
        if (!$this->isCsrfTokenValid($id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    /** @param array<string, mixed> $paramsRetour */
    protected function supprimer(EntityManagerInterface $em, object $entite, Request $request, string $tokenId, string $routeRetour, array $paramsRetour = []): RedirectResponse
    {
        $this->verifierCsrf($request, $tokenId);
        try {
            $em->remove($entite);
            $em->flush();
            $this->addFlash('success', 'Élément supprimé.');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('danger', 'Suppression impossible : cet élément est référencé ailleurs (recettes, historique…).');
        }

        return $this->redirectToRoute($routeRetour, $paramsRetour);
    }

    /** @param array<string, mixed> $paramsRetour */
    protected function formulaire(string $titre, FormInterface $form, string $retour, array $paramsRetour = []): Response
    {
        return $this->render('admin/form.html.twig', [
            'titre' => $titre,
            'form' => $form,
            'retour' => $retour,
            'params_retour' => $paramsRetour,
        ]);
    }
}
