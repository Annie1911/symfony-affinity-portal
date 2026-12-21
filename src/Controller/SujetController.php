<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SujetController extends AbstractController
{
    #[Route('/sujets', name: 'sujet_index', methods: ['GET'])]
    public function index(Request $request, TuteurProvider $provider): Response
    {
        $tuteurs = $provider->findAll();
        $entreprises = [];
        $sujets = [];

        foreach ($tuteurs as $tuteur) {
            $entreprises[] = $tuteur['entreprise'];
            foreach ($tuteur['etudiants'] as $etudiant) {
                $sujets[] = [
                    'sujet' => $etudiant['sujet'],
                    'etudiant' => $etudiant['prenom'] . ' ' . $etudiant['nom'],
                    'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
                    'entreprise' => $tuteur['entreprise'],
                    'tuteur_id' => $tuteur['id'],
                ];
            }
        }

        $entreprises = array_values(array_unique($entreprises));
        $entrepriseFiltre = (string) $request->query->get('entreprise', '');

        if ($entrepriseFiltre !== '' && in_array($entrepriseFiltre, $entreprises, true)) {
            $sujets = array_values(array_filter(
                $sujets,
                static fn(array $s): bool => $s['entreprise'] === $entrepriseFiltre
            ));
        } else {
            $entrepriseFiltre = '';
        }

        return $this->render('sujet/index.html.twig', [
            'sujets' => $sujets,
            'entreprises' => $entreprises,
            'entreprise_filtre' => $entrepriseFiltre,
        ]);
    }

    #[Route('/etudiants', name: 'etudiant_index', methods: ['GET'])]
    public function etudiants(TuteurProvider $provider): Response
    {
        $lignes = [];
        foreach ($provider->findAll() as $tuteur) {
            foreach ($tuteur['etudiants'] as $etudiant) {
                $lignes[] = [
                    'etudiant' => $etudiant['prenom'] . ' ' . $etudiant['nom'],
                    'sujet' => $etudiant['sujet'],
                    'tuteur' => $tuteur['prenom'] . ' ' . $tuteur['nom'],
                    'tuteur_id' => $tuteur['id'],
                ];
            }
        }

        return $this->render('sujet/etudiants.html.twig', ['lignes' => $lignes]);
    }
}