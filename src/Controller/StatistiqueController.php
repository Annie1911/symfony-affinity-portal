<?php

namespace App\Controller;

use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Affiche les statistiques globales de la plateforme et alimente les graphiques SVG.
 */
class StatistiqueController extends AbstractController
{
    #[Route('/statistiques', name: 'stats_index', methods: ['GET'])]
    public function index(ProfilRepository $profilRepo, CoeurRepository $coeurRepo): Response
    {
        $nbCoeurs = $coeurRepo->count([]);
        $nbMatchs = $coeurRepo->compterMatchsTotaux();
        $tauxMatch = $nbCoeurs > 0 ? (int) round(($nbMatchs * 2 / $nbCoeurs) * 100) : 0;

        return $this->render('statistique/index.html.twig', [
            'nbActifs'    => $profilRepo->count(['actif' => true]),
            'nbCoeurs'    => $nbCoeurs,
            'nbMatchs'    => $nbMatchs,
            'tauxMatch'   => min(100, $tauxMatch),
            'parVille'    => $profilRepo->compterParVille(),
            'parAge'      => $profilRepo->compterParTrancheAge(),
            'topAimes'    => $coeurRepo->lesPlusAimes(5),
            'historique'  => $coeurRepo->historiqueParJour(10),
        ]);
    }
}
