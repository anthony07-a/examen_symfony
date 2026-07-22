<?php

namespace App\Repository;

use App\Entity\Emprunt;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Emprunt>
 */
class EmpruntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Emprunt::class);
    }

    /**
     * @return Emprunt[]
     */
    public function search(?string $query, ?string $statut = null): array
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.livre', 'l')->addSelect('l')
            ->orderBy('e.dateEmprunt', 'DESC');

        if ($query) {
            $qb->andWhere('e.nomEmprunteur LIKE :q OR e.emailEmprunteur LIKE :q OR l.titre LIKE :q')
                ->setParameter('q', '%' . $query . '%');
        }

        if ($statut === 'en_cours') {
            $qb->andWhere('e.rendu = false');
        } elseif ($statut === 'rendu') {
            $qb->andWhere('e.rendu = true');
        } elseif ($statut === 'en_retard') {
            $qb->andWhere('e.rendu = false AND e.dateRetourPrevue < :today')
                ->setParameter('today', new \DateTime('today'));
        }

        return $qb->getQuery()->getResult();
    }
}
