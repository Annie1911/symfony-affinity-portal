<?php

namespace App\Controller;

use App\Entity\Blocage;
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
 * Gère le blocage et le déblocage entre profils.
 * Un blocage supprime également les cœurs échangés et masque les profils dans Découvrir.
 */
class BlocageController extends AbstractController
{
    #[Route('/profils/{id<\d+>}/bloquer', name: 'blocage_bloquer', methods: ['POST'])]
    public function bloquer(
        int $id,
        Request $request,
        ProfilCourantService $profilCourant,
        ProfilRepository $profilRepo,
        BlocageRepository $blocageRepo,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('blocage_bloquer_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $profilCourant->get();
        if (!$moi) {
            $this->addFlash('error', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }

        $cible = $profilRepo->find($id);
        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        if ($cible->getId() === $moi->getId()) {
            $this->addFlash('error', 'Impossible de vous bloquer vous-même.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        $existant = $blocageRepo->findOneBy(['bloqueur' => $moi, 'bloque' => $cible]);
        if (!$existant) {
            $blocage = new Blocage();
            $blocage->setBloqueur($moi);
            $blocage->setBloque($cible);
            $em->persist($blocage);

            // Nettoie les cœurs dans les deux sens pour supprimer un éventuel match
            $coeurRepo->supprimerEntre($moi, $cible);
            $em->flush();

            $this->addFlash('success', $cible->getPseudo() . ' a été bloqué(e).');
        } else {
            $this->addFlash('success', $cible->getPseudo() . ' est déjà bloqué(e).');
        }

        $retour = $request->request->get('retour');
        if ($retour === 'mes_coeurs') {
            return $this->redirectToRoute('coeur_mes_coeurs');
        }
        if ($retour === 'decouvrir') {
            return $this->redirectToRoute('profil_decouvrir');
        }

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    #[Route('/profils/{id<\d+>}/debloquer', name: 'blocage_debloquer', methods: ['POST'])]
    public function debloquer(
        int $id,
        Request $request,
        ProfilCourantService $profilCourant,
        ProfilRepository $profilRepo,
        BlocageRepository $blocageRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('blocage_debloquer_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $profilCourant->get();
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        $cible = $profilRepo->find($id);
        if (!$cible) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        $blocage = $blocageRepo->findOneBy(['bloqueur' => $moi, 'bloque' => $cible]);
        if ($blocage) {
            $em->remove($blocage);
            $em->flush();
            $this->addFlash('success', $cible->getPseudo() . ' a été débloqué(e).');
        }

        $retour = $request->request->get('retour');
        if ($retour === 'mes_coeurs') {
            return $this->redirectToRoute('coeur_mes_coeurs');
        }

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }
}
