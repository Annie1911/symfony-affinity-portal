<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CoeurController extends AbstractController
{
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;
        return ($profil && $profil->isActif()) ? $profil : null;
    }

    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $profilRepo,
                            CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi) {
            $this->addFlash('success', 'Choisissez d\'abord un profil.');
            return $this->redirectToRoute('demo_connexion');
        }

        $cible = $profilRepo->find($id);
        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        if ($cible->getId() === $moi->getId()) {
            $this->addFlash('success', 'Impossible de s\'envoyer un cœur à soi-même.');
            return $this->redirectToRoute('profil_show', ['id' => $id]);
        }

        if ($coeurRepo->findOneBy(['emetteur' => $moi, 'destinataire' => $cible])) {
            $this->addFlash('success', 'Cœur déjà envoyé.');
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

        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    #[Route('/mes-coeurs', name: 'coeur_mes_coeurs', methods: ['GET'])]
    public function mesCoeurs(Request $request, ProfilRepository $profilRepo,
                             CoeurRepository $coeurRepo): Response
    {
        $moi = $this->profilCourant($request, $profilRepo);
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        return $this->render('coeur/mes_coeurs.html.twig', [
            'moi'      => $moi,
            'matchs'   => $coeurRepo->findMatchs($moi),
            'envoyes'  => $coeurRepo->findBy(['emetteur' => $moi], ['dateEnvoi' => 'DESC']),
            'recus'    => $coeurRepo->findBy(['destinataire' => $moi], ['dateEnvoi' => 'DESC']),
        ]);
    }

    #[Route('/coeurs/{id<\d+>}/retirer', name: 'coeur_retirer', methods: ['POST'])]
    public function retirer(int $id, Request $request, ProfilRepository $profilRepo,
                            CoeurRepository $coeurRepo, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('coeur_retirer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        $moi = $this->profilCourant($request, $profilRepo);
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
        return $this->redirectToRoute('coeur_mes_coeurs');
    }
}