<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController
{
    #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
    public function index(Request $request, TuteurProvider $provider): Response
    {
        $colonnesTriables = ['nom', 'entreprise', 'nb_etudiants'];
        $sort = (string) $request->query->get('sort', 'nom');
        if (!in_array($sort, $colonnesTriables, true)) {
            $sort = 'nom';
        }

        $dir = strtolower((string) $request->query->get('dir', 'asc'));
        if (!in_array($dir, ['asc', 'desc'], true)) {
            $dir = 'asc';
        }

        $tuteurs = $provider->findAll();
        usort($tuteurs, static function (array $a, array $b) use ($sort, $dir): int {
            $cmp = match ($sort) {
                'entreprise' => strcmp((string) $a['entreprise'], (string) $b['entreprise']),
                'nb_etudiants' => count($a['etudiants']) <=> count($b['etudiants']),
                default => strcmp((string) $a['nom'], (string) $b['nom']),
            };

            return $dir === 'desc' ? -$cmp : $cmp;
        });

        $vue = (string) $request->query->get('vue', 'table');

        return $this->render('tuteur/index.html.twig', [
            'tuteurs' => $tuteurs,
            'sort' => $sort,
            'dir' => $dir,
            'vue' => $vue,
            'competences_labels' => TuteurProvider::COMPETENCES,
        ]);
    }

    #[Route('/tuteurs/{id<\d+>}', name: 'tuteur_show', methods: ['GET'])]
    public function show(int $id, TuteurProvider $provider): Response
    {
        $tuteur = $provider->find($id);
        if ($tuteur === null) {
            throw $this->createNotFoundException('Tuteur introuvable');
        }

        return $this->render('tuteur/show.html.twig', [
            'tuteur' => $tuteur,
            'competences_labels' => TuteurProvider::COMPETENCES,
        ]);
    }
}