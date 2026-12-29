<?php

namespace App\Controller;

use App\Entity\Coeur;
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
 * Gère l'envoi, l'affichage, le retrait et le refus des cœurs et des matchs.
 */
class CoeurController extends AbstractController
{
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(
        int $id,
        Request $request,
        ProfilCourantService $profilCourant,
        ProfilRepository $profilRepo,
        CoeurRepository $coeurRepo,
        BlocageRepository $blocageRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, (string) $request->request->get('_token'))) {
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
            $this->addFlash('error', 'Impossible de s\'envoyer un cœur à soi-même.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        if ($blocageRepo->estBloqueEntre($moi, $cible)) {
            $this->addFlash('error', 'Action impossible : un blocage existe entre ces deux profils.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        if ($coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible])) {
            $this->addFlash('error', 'Cœur déjà envoyé.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        $coeur = new Coeur();
        $coeur->setEmetteur($moi);
        $coeur->setDestinataire($cible);
        $em->persist($coeur);
        $em->flush();

        $inverse = $coeurRepo->findOneBy(['emetteur' => $cible, 'destinataire' => $moi]);
        if ($inverse) {
            $this->addFlash('success', 'C\'est un match avec ' . $cible->getPseudo() . ' !');
        } else {
            $this->addFlash('success', 'Cœur envoyé à ' . $cible->getPseudo() . '.');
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

    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(
        ProfilCourantService $profilCourant,
        CoeurRepository $coeurRepo,
        BlocageRepository $blocageRepo,
    ): Response {
        $moi = $profilCourant->get();
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        $matchs = $coeurRepo->findMatchs($moi);
        $matchIds = [];
        foreach ($matchs as $m) {
            $matchIds[$m->getDestinataire()->getId()] = true;
        }

        return $this->render('coeur/mes_coeurs.html.twig', [
            'moi'      => $moi,
            'matchs'   => $matchs,
            'matchIds' => $matchIds,
            'envoyes'  => $coeurRepo->findEnvoyesAvecDestinataire($moi),
            'recus'    => $coeurRepo->findRecusAvecEmetteur($moi),
            'bloques'  => $blocageRepo->findBlocagesParBloqueur($moi),
        ]);
    }

    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(
        int $id,
        Request $request,
        ProfilCourantService $profilCourant,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('coeur_retirer_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $profilCourant->get();
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        $coeur = $coeurRepo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException('Cœur introuvable');
        }
        if ($coeur->getEmetteur()->getId() !== $moi->getId()) {
            throw $this->createAccessDeniedException('Ce cœur n\'est pas le vôtre.');
        }

        $em->remove($coeur);
        $em->flush();
        $this->addFlash('success', 'Cœur retiré.');

        if ($request->request->get('retour') === 'show') {
            return $this->redirectToRoute('profil_show', ['id' => $coeur->getDestinataire()->getId()]);
        }

        return $this->redirectToRoute('coeur_mes_coeurs');
    }

    /**
     * Permet de refuser (supprimer) un cœur reçu sans bloquer la personne.
     */
    #[Route('/coeurs/{id<\d+>}/refuser', name: 'coeur_refuser', methods: ['POST'])]
    public function refuser(
        int $id,
        Request $request,
        ProfilCourantService $profilCourant,
        CoeurRepository $coeurRepo,
        EntityManagerInterface $em,
    ): Response {
        if (!$this->isCsrfTokenValid('coeur_refuser_' . $id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $profilCourant->get();
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        $coeur = $coeurRepo->find($id);
        if (!$coeur) {
            throw $this->createNotFoundException('Cœur introuvable');
        }
        if ($coeur->getDestinataire()->getId() !== $moi->getId()) {
            throw $this->createAccessDeniedException('Vous ne pouvez refuser que les cœurs que vous avez reçus.');
        }

        $emetteurPseudo = $coeur->getEmetteur()->getPseudo();
        $em->remove($coeur);
        $em->flush();

        $this->addFlash('success', 'Cœur de ' . $emetteurPseudo . ' refusé.');

        return $this->redirectToRoute('coeur_mes_coeurs');
    }
}
