<?php

namespace App\Repository;

use App\Entity\Coeur;
use App\Entity\Profil;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Coeur>
 */
class CoeurRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Coeur::class);
    }

    /**
     * Retourne les cœurs envoyés par $moi ayant un cœur réciproque (matchs),
     * avec jointure sur le destinataire pour éviter les requêtes N+1.
     *
     * @return Coeur[]
     */
    public function findMatchs(Profil $moi): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('d')
            ->join('c.destinataire', 'd')
            ->innerJoin(
                Coeur::class,
                'r',
                'WITH',
                'r.emetteur = c.destinataire AND r.destinataire = c.emetteur'
            )
            ->andWhere('c.emetteur = :moi')
            ->setParameter('moi', $moi)
            ->orderBy('c.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les cœurs envoyés par $moi avec le destinataire préchargé.
     *
     * @return Coeur[]
     */
    public function findEnvoyesAvecDestinataire(Profil $moi): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('d')
            ->join('c.destinataire', 'd')
            ->andWhere('c.emetteur = :moi')
            ->setParameter('moi', $moi)
            ->orderBy('c.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retourne les cœurs reçus par $moi avec l'émetteur préchargé.
     *
     * @return Coeur[]
     */
    public function findRecusAvecEmetteur(Profil $moi): array
    {
        return $this->createQueryBuilder('c')
            ->addSelect('e')
            ->join('c.emetteur', 'e')
            ->andWhere('c.destinataire = :moi')
            ->setParameter('moi', $moi)
            ->orderBy('c.dateEnvoi', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Supprime tous les cœurs échangés entre deux profils (utilisé lors d'un blocage).
     */
    public function supprimerEntre(Profil $a, Profil $b): void
    {
        $this->createQueryBuilder('c')
            ->delete()
            ->where('(c.emetteur = :a AND c.destinataire = :b) OR (c.emetteur = :b AND c.destinataire = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->getQuery()
            ->execute();
    }

    /**
     * Retourne les profils ayant reçu le plus de cœurs.
     *
     * @return array<int, array{pseudo: string, nombre: int|string}>
     */
    public function lesPlusAimes(int $limite = 5): array
    {
        return $this->createQueryBuilder('c')
            ->select('d.pseudo AS pseudo, COUNT(c.id) AS nombre')
            ->join('c.destinataire', 'd')
            ->groupBy('d.id')
            ->addGroupBy('d.pseudo')
            ->orderBy('nombre', 'DESC')
            ->setMaxResults($limite)
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Compte le nombre total de matchs mutuels sur la plateforme.
     */
    public function compterMatchsTotaux(): int
    {
        $paires = (int) $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->innerJoin(
                Coeur::class,
                'r',
                'WITH',
                'r.emetteur = c.destinataire AND r.destinataire = c.emetteur'
            )
            ->getQuery()
            ->getSingleScalarResult();

        return intdiv($paires, 2);
    }

    /**
     * Retourne l'historique des cœurs envoyés regroupés par jour (7 derniers jours avec activité).
     *
     * @return array<int, array{jour: string, label: string, nombre: int}>
     */
    public function historiqueParJour(int $jours = 7): array
    {
        $depuis = (new \DateTimeImmutable('today'))->modify('-' . ($jours - 1) . ' days');

        $coeurs = $this->createQueryBuilder('c')
            ->select('c.dateEnvoi')
            ->where('c.dateEnvoi >= :depuis')
            ->setParameter('depuis', $depuis)
            ->orderBy('c.dateEnvoi', 'ASC')
            ->getQuery()
            ->getArrayResult();

        $comptes = [];
        for ($i = 0; $i < $jours; $i++) {
            $d = $depuis->modify("+{$i} days");
            $cle = $d->format('Y-m-d');
            $comptes[$cle] = [
                'jour' => $cle,
                'label' => $d->format('d/m'),
                'nombre' => 0,
            ];
        }

        foreach ($coeurs as $row) {
            /** @var \DateTimeImmutable $date */
            $date = $row['dateEnvoi'];
            $cle = $date->format('Y-m-d');
            if (isset($comptes[$cle])) {
                $comptes[$cle]['nombre']++;
            }
        }

        return array_values($comptes);
    }

    /**
     * Retourne uniquement les identifiants des profils déjà likés par $moi (sans hydrater d'entités).
     *
     * @return int[]
     */
    public function findIdsDestinatairesEnvoyes(Profil $moi): array
    {
        $rows = $this->createQueryBuilder('c')
            ->select('IDENTITY(c.destinataire) AS destId')
            ->where('c.emetteur = :moi')
            ->setParameter('moi', $moi)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $r): int => (int) $r['destId'], $rows);
    }
}
