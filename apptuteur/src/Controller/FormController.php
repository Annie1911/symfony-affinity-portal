<?php

namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController extends AbstractController
{
    private const CIVILITES = ['M' => 'M.', 'Mme' => 'Mme'];
    private const SECTEURS = [
        'banque' => 'Banque / Assurance',
        'industrie' => 'Industrie',
        'sante' => 'Santé',
        'numerique' => 'Services numériques',
        'administration' => 'Administration',
    ];
    private const LANGUES = [
        'fr' => 'Français',
        'en' => 'Anglais',
        'es' => 'Espagnol',
        'de' => 'Allemand',
        'br' => 'Breton',
    ];

    #[Route('/tuteur/nouveau', name: 'tuteur_nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return $this->render('form/nouveau.html.twig', $this->contexteFormulaire([], []));
    }

    #[Route('/tuteur/enregistrer', name: 'tuteur_enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        $valeurs = [
            'nom' => trim((string) $request->request->get('nom', '')),
            'prenom' => trim((string) $request->request->get('prenom', '')),
            'email' => trim((string) $request->request->get('email', '')),
            'civilite' => (string) $request->request->get('civilite', ''),
            'secteur' => (string) $request->request->get('secteur', ''),
            'competences' => $request->request->all('competences'),
            'langues' => $request->request->all('langues'),
            'nb_stagiaires' => (string) $request->request->get('nb_stagiaires', '1'),
            'disponibilite' => (string) $request->request->get('disponibilite', ''),
            'commentaire' => trim((string) $request->request->get('commentaire', '')),
        ];

        $erreurs = [];
        if ($valeurs['nom'] === '') { $erreurs[] = 'Le nom est obligatoire.'; }
        if ($valeurs['prenom'] === '') { $erreurs[] = 'Le prénom est obligatoire.'; }
        if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) { $erreurs[] = 'Email invalide.'; }
        if (!array_key_exists($valeurs['civilite'], self::CIVILITES)) { $erreurs[] = 'Civilité invalide.'; }
        if (!array_key_exists($valeurs['secteur'], self::SECTEURS)) { $erreurs[] = 'Secteur invalide.'; }
        if ($valeurs['competences'] === [] || array_diff($valeurs['competences'], array_keys(TuteurProvider::COMPETENCES)) !== []) {
            $erreurs[] = 'Compétences invalides ou manquantes.';
        }
        if (array_diff($valeurs['langues'], array_keys(self::LANGUES)) !== []) {
            $erreurs[] = 'Langues invalides.';
        }
        $nb = filter_var($valeurs['nb_stagiaires'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5]]);
        if ($nb === false) {
            $erreurs[] = 'Nombre de stagiaires entre 1 et 5 requis.';
        }

        if ($erreurs !== []) {
            return $this->render('form/nouveau.html.twig', $this->contexteFormulaire($valeurs, $erreurs));
        }

        $this->addFlash('success', sprintf('Le tuteur %s %s a bien été enregistré.', $valeurs['prenom'], $valeurs['nom']));

        return $this->redirectToRoute('tuteur_index');
    }

    /** @return array<string, mixed> */
    private function contexteFormulaire(array $valeurs, array $erreurs): array
    {
        return [
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
            'civilites' => self::CIVILITES,
            'secteurs' => self::SECTEURS,
            'competences' => TuteurProvider::COMPETENCES,
            'langues' => self::LANGUES,
        ];
    }
}