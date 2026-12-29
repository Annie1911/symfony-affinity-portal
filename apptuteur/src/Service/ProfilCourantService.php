<?php

namespace App\Service;

use App\Entity\Profil;
use App\Repository\ProfilRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Service centralisant la récupération du profil actif stocké en session.
 * Évite la duplication de la méthode profilCourant() dans les contrôleurs.
 */
class ProfilCourantService
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly ProfilRepository $profilRepository,
    ) {
    }

    /**
     * Retourne le profil actif actuellement sélectionné en session, ou null s'il est absent/inactif.
     */
    public function get(): ?Profil
    {
        $session = $this->requestStack->getSession();
        $id = $session->get('profil_id');
        if (!$id) {
            return null;
        }

        $profil = $this->profilRepository->find($id);

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}
