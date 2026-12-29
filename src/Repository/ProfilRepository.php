<?php

namespace App\Repository;

use App\Entity\Profil;
use Doctrine\DBAL\Types\Types;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Profil>
 */
class ProfilRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Profil::class);
    }

    /** @return Profil[] */
    public function rechercher(string $ville, string $pseudo): array
    {
        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->orderBy('p.pseudo', 'ASC');

        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')
                ->setParameter('ville', $ville);
        }

        if ($pseudo !== '') {
            $qb->andWhere('p.pseudo LIKE :pseudo')
                ->setParameter('pseudo', '%' . $pseudo . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /** @return Profil[] */
    public function decouvrir(array $exclus, string $ville, ?int $ageMin, ?int $ageMax): array
    {
        $aujourdhui = new \DateTimeImmutable('today');

        $qb = $this->createQueryBuilder('p')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->andWhere('p.id NOT IN (:exclus)')
            ->setParameter('exclus', $exclus)
            ->orderBy('p.dateInscription', 'DESC');

        if ($ville !== '') {
            $qb->andWhere('p.ville = :ville')->setParameter('ville', $ville);
        }

        if ($ageMin !== null) {
            $qb->andWhere('p.dateNaissance <= :neAvant')
                ->setParameter('neAvant', $aujourdhui->modify("-{$ageMin} years"), Types::DATE_IMMUTABLE);
        }

        if ($ageMax !== null) {
            // âge <= ageMax <=> né strictement après (aujourd'hui - (ageMax + 1) ans)
            $qb->andWhere('p.dateNaissance > :neApres')
                ->setParameter('neApres', $aujourdhui->modify('-' . ($ageMax + 1) . ' years'), Types::DATE_IMMUTABLE);
        }

        return $qb->getQuery()->getResult();
    }

    public function compterParVille(): array
    {
        return $this->createQueryBuilder('p')
            ->select('p.ville AS ville, COUNT(p.id) AS nombre')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->groupBy('p.ville')
            ->orderBy('nombre', 'DESC')
            ->getQuery()
            ->getArrayResult();
    }

    /**
     * Répartit les profils actifs par tranche d'âge (18-24, 25-30, 31-40, 41+).
     *
     * @return array<int, array{tranche: string, nombre: int}>
     */
    public function compterParTrancheAge(): array
    {
        $dates = $this->createQueryBuilder('p')
            ->select('p.dateNaissance')
            ->andWhere('p.actif = :actif')
            ->setParameter('actif', true)
            ->getQuery()
            ->getArrayResult();

        $tranches = [
            '18-24 ans' => 0,
            '25-30 ans' => 0,
            '31-40 ans' => 0,
            '41+ ans'   => 0,
        ];

        $aujourdhui = new \DateTimeImmutable('today');
        foreach ($dates as $row) {
            /** @var \DateTimeImmutable $dn */
            $dn = $row['dateNaissance'];
            $age = $dn->diff($aujourdhui)->y;
            if ($age <= 24) {
                $tranches['18-24 ans']++;
            } elseif ($age <= 30) {
                $tranches['25-30 ans']++;
            } elseif ($age <= 40) {
                $tranches['31-40 ans']++;
            } else {
                $tranches['41+ ans']++;
            }
        }

        $resultat = [];
        foreach ($tranches as $libelle => $nombre) {
            $resultat[] = ['tranche' => $libelle, 'nombre' => $nombre];
        }

        return $resultat;
    }
}
