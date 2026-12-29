<?php

namespace App\Repository;

use App\Entity\Blocage;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Blocage>
 */
class BlocageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Blocage::class);
    }

    /**
     * Vérifie s'il existe un blocage dans un sens ou dans l'autre entre deux profils.
     */
    public function estBloqueEntre(Profil $a, Profil $b): bool
    {
        $count = (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('(b.bloqueur = :a AND b.bloque = :b) OR (b.bloqueur = :b AND b.bloque = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Retourne les identifiants de tous les profils bloqués par $moi ou ayant bloqué $moi.
     *
     * @return int[]
     */
    public function findIdsBloquesOuBloqueurs(Profil $moi): array
    {
        $rows = $this->createQueryBuilder('b')
            ->select('IDENTITY(b.bloque) AS bloqueId, IDENTITY(b.bloqueur) AS bloqueurId')
            ->where('b.bloqueur = :moi OR b.bloque = :moi')
            ->setParameter('moi', $moi)
            ->getQuery()
            ->getArrayResult();

        $ids = [];
        $monId = $moi->getId();
        foreach ($rows as $row) {
            $bloqueId = (int) $row['bloqueId'];
            $bloqueurId = (int) $row['bloqueurId'];
            if ($bloqueId !== $monId) {
                $ids[] = $bloqueId;
            }
            if ($bloqueurId !== $monId) {
                $ids[] = $bloqueurId;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Retourne les blocages effectués par $moi avec jointure sur le profil bloqué (évite le N+1).
     *
     * @return Blocage[]
     */
    public function findBlocagesParBloqueur(Profil $moi): array
    {
        return $this->createQueryBuilder('b')
            ->addSelect('p')
            ->join('b.bloque', 'p')
            ->where('b.bloqueur = :moi')
            ->setParameter('moi', $moi)
            ->orderBy('b.dateBlocage', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
