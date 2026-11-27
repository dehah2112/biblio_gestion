<?php

namespace App\Repository;

use App\Entity\Auteur;
use App\Entity\Categorie;
use App\Entity\Editeur;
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
     * Recherche des livres par catégorie, auteur et/ou éditeur.
     * Chaque critère est facultatif : s'il vaut null, il est ignoré.
     *
     * @return Livre[]
     */
    public function rechercher(?Categorie $categorie, ?Auteur $auteur, ?Editeur $editeur): array
    {
        $qb = $this->createQueryBuilder('l')
            ->join('l.editeur', 'e')->addSelect('e')
            ->join('l.categorie', 'c')->addSelect('c')
            ->leftJoin('l.auteurs', 'a')->addSelect('a')
            ->orderBy('l.titre', 'ASC');

        if ($categorie) {
            $qb->andWhere('l.categorie = :categorie')
               ->setParameter('categorie', $categorie);
        }

        if ($editeur) {
            $qb->andWhere('l.editeur = :editeur')
               ->setParameter('editeur', $editeur);
        }

        if ($auteur) {
            $qb->andWhere(':auteur MEMBER OF l.auteurs')
               ->setParameter('auteur', $auteur);
        }

        return $qb->getQuery()->getResult();
    }
}