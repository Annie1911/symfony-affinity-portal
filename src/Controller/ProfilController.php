<?php

namespace App\Controller;

use App\Entity\Profil;
use App\Repository\BlocageRepository;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use App\Service\ProfilCourantService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Gère l'affichage, la recherche, la création, la modification et la découverte des profils.
 */
#[Route('/profils')]
class ProfilController extends AbstractController
{
    #[Route('', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville = trim((string) $request->query->get('ville', ''));
        $pseudo = trim((string) $request->query->get('pseudo', ''));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }

    #[Route('/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $valeurs = [];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('profil_nouveau', (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            [$valeurs, $dateNaissance, $erreurs] = $this->validerProfil($request, $repo, null);

            if ($erreurs === []) {
                $profil = new Profil();
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($dateNaissance);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->persist($profil);
                $em->flush();

                $this->addFlash('success', 'Profil créé avec succès.');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Nouveau profil',
            'action' => 'profil_nouveau',
            'parametres' => [],
            'token_id' => 'profil_nouveau',
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
        ]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->find($id);
        if ($profil === null) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $tokenId = 'profil_modifier_' . $id;
        $valeurs = [
            'pseudo' => (string) $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()?->format('Y-m-d') ?? '',
            'ville' => (string) $profil->getVille(),
            'description' => (string) $profil->getDescription(),
        ];
        $erreurs = [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid($tokenId, (string) $request->request->get('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            [$valeurs, $dateNaissance, $erreurs] = $this->validerProfil($request, $repo, $profil);

            if ($erreurs === []) {
                $profil->setPseudo($valeurs['pseudo']);
                $profil->setDateNaissance($dateNaissance);
                $profil->setVille($valeurs['ville']);
                $profil->setDescription($valeurs['description']);

                $em->flush();

                $this->addFlash('success', 'Profil modifié avec succès.');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', [
            'titre' => 'Modifier le profil',
            'action' => 'profil_modifier',
            'parametres' => ['id' => $id],
            'token_id' => $tokenId,
            'valeurs' => $valeurs,
            'erreurs' => $erreurs,
        ]);
    }

    /**
     * Valide les champs d'un profil (pseudo unique, ville, présentation et majorité >= 18 ans).
     *
     * @return array{0: array<string, string>, 1: ?\DateTimeImmutable, 2: list<string>}
     */
    private function validerProfil(Request $request, ProfilRepository $repo, ?Profil $profilCourant): array
    {
        $valeurs = [
            'pseudo' => trim((string) $request->request->get('pseudo', '')),
            'dateNaissance' => trim((string) $request->request->get('dateNaissance', '')),
            'ville' => trim((string) $request->request->get('ville', '')),
            'description' => trim((string) $request->request->get('description', '')),
        ];

        $erreurs = [];

        if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) {
            $erreurs[] = 'Le pseudo est obligatoire (50 caractères maximum).';
        } else {
            $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
            if ($existant !== null && ($profilCourant === null || $existant->getId() !== $profilCourant->getId())) {
                $erreurs[] = 'Ce pseudo est déjà utilisé.';
            }
        }

        if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
            $erreurs[] = 'La ville est obligatoire (100 caractères maximum).';
        }

        if ($valeurs['description'] === '') {
            $erreurs[] = 'La présentation est obligatoire.';
        }

        $dateNaissance = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
        $dateValide = $dateNaissance !== false && $dateNaissance->format('Y-m-d') === $valeurs['dateNaissance'];
        $limiteMajeur = (new \DateTimeImmutable('today'))->modify('-18 years');

        if (!$dateValide) {
            $erreurs[] = 'La date de naissance est invalide.';
            $dateNaissance = null;
        } elseif ($dateNaissance > $limiteMajeur) {
            $erreurs[] = 'La personne doit être majeure (18 ans minimum) et la date ne peut pas être future.';
        }

        return [$valeurs, $dateNaissance, $erreurs];
    }

    #[Route('/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(
        int $id,
        ProfilCourantService $profilCourant,
        ProfilRepository $repo,
        CoeurRepository $coeurRepo,
        BlocageRepository $blocageRepo,
    ): Response {
        $profil = $repo->find($id);
        if (!$profil) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $moi = $profilCourant->get();
        $coeurEnvoye = null;
        $coeurRecu = null;
        $estBloque = false;
        $mABloque = false;

        if ($moi && $moi->getId() !== $profil->getId()) {
            $coeurEnvoye = $coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $profil]);
            $coeurRecu = $coeurRepo->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]);
            $estBloque = (bool) $blocageRepo->findOneBy(['bloqueur' => $moi, 'bloque' => $profil]);
            $mABloque = (bool) $blocageRepo->findOneBy(['bloqueur' => $profil, 'bloque' => $moi]);
        }

        return $this->render('profil/show.html.twig', [
            'profil'      => $profil,
            'moi'         => $moi,
            'envoye'      => (bool) $coeurEnvoye,
            'recu'        => (bool) $coeurRecu,
            'match'       => $coeurEnvoye !== null && $coeurRecu !== null,
            'coeurEnvoye' => $coeurEnvoye,
            'coeurRecu'   => $coeurRecu,
            'estBloque'   => $estBloque,
            'mABloque'    => $mABloque,
        ]);
    }

    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(
        Request $request,
        ProfilCourantService $profilCourant,
        ProfilRepository $repo,
        CoeurRepository $coeurRepo,
        BlocageRepository $blocageRepo,
    ): Response {
        $moi = $profilCourant->get();
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        $ville  = trim((string) $request->query->get('ville', ''));
        $ageMin = $request->query->get('ageMin', '');
        $ageMax = $request->query->get('ageMax', '');
        $ageMin = ($ageMin !== '' && ctype_digit((string) $ageMin)) ? (int) $ageMin : null;
        $ageMax = ($ageMax !== '' && ctype_digit((string) $ageMax)) ? (int) $ageMax : null;

        $erreur = null;
        if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
            $erreur = 'L\'âge minimum ne peut pas dépasser l\'âge maximum.';
        }

        // Exclut soi-même, les profils déjà likés et les profils bloqués (dans les deux sens)
        $exclus = array_merge(
            [$moi->getId()],
            $coeurRepo->findIdsDestinatairesEnvoyes($moi),
            $blocageRepo->findIdsBloquesOuBloqueurs($moi),
        );
        $exclus = array_values(array_unique($exclus));

        $profils = $erreur ? [] : $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);

        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $profils,
            'ville'   => $ville,
            'ageMin'  => $ageMin,
            'ageMax'  => $ageMax,
            'erreur'  => $erreur,
        ]);
    }
}
