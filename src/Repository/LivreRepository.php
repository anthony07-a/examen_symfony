<?php

namespace App\Repository;

use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Livre>
 */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * Recherche de livres par titre, ISBN, auteur ou catégorie,
     * avec filtre optionnel de disponibilité.
     *
     * @return Livre[]
     */
    public function search(?string $query, ?int $categorieId = null, ?bool $disponibleOnly = false): array
    {
        $qb = $this->createQueryBuilder('l')
            ->leftJoin('l.auteur', 'a')->addSelect('a')
            ->leftJoin('l.categorie', 'c')->addSelect('c')
            ->orderBy('l.titre', 'ASC');

        if ($query) {
            $qb->andWhere('l.titre LIKE :q OR l.isbn LIKE :q OR a.nom LIKE :q OR a.prenom LIKE :q OR c.nom LIKE :q')
                ->setParameter('q', '%' . $query . '%');
        }

        if ($categorieId) {
            $qb->andWhere('c.id = :catId')->setParameter('catId', $categorieId);
        }

        if ($disponibleOnly) {
            $qb->andWhere('l.disponible = true');
        }

        return $qb->getQuery()->getResult();
    }
}
