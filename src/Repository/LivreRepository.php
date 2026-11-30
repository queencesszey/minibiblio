<?php

namespace App\Repository;

use App\Entity\Categorie;
use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Livre> */
class LivreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Livre::class);
    }

    /**
     * Livres triés par titre, catégorie chargée en une seule requête (JOIN),
     * avec filtre facultatif par catégorie.
     * @return Livre[]
     */
    public function findAvecCategorie(?Categorie $categorie = null): array
    {
        $qb = $this->createQueryBuilder('l')
            ->addSelect('c')
            ->join('l.categorie', 'c')
            ->orderBy('l.titre', 'ASC');

        if ($categorie !== null) {
            $qb->andWhere('l.categorie = :categorie')
                ->setParameter('categorie', $categorie);
        }

        return $qb->getQuery()->getResult();
    }
}
