<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\DashboardService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AppController
{
    #[Route('/gerant/dashboard', name: 'app_dashboard')]
    public function index(DashboardService $dashboard): Response
    {
        $marges = $dashboard->margesParPlat();
        $totaux = ['ca' => 0.0, 'cout' => 0.0, 'marge' => 0.0, 'quantite' => 0];
        foreach ($marges as $m) {
            $totaux['ca'] += $m['caHt'];
            $totaux['cout'] += $m['coutReel'];
            $totaux['marge'] += $m['margeReelle'];
            $totaux['quantite'] += $m['quantite'];
        }

        return $this->render('dashboard/index.html.twig', [
            'marges' => $marges,
            'totaux' => $totaux,
            'top' => $dashboard->platsLesPlusVendus(10),
            'suggestions' => $dashboard->suggestionsReapprovisionnement(),
            'indisponibles' => $dashboard->platsIndisponibles(),
        ]);
    }
}
