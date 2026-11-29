<?php

namespace App\Repository;

use App\Entity\Emprunt;
use App\Entity\Livre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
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
     * Nombre d'emprunts non retournés pour un livre (sert au calcul de disponibilité).
     */
    public function countEnCoursPourLivre(Livre $livre): int
    {
        return (int) $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.livre = :livre')
            ->andWhere('e.dateRetour IS NULL')
            ->setParameter('livre', $livre)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Liste des livres non retournés (besoin de l'agent bibliothèque).
     *
     * @return Emprunt[]
     */
    public function findNonRetournes(): array
    {
        return $this->createQueryBuilder('e')
            ->join('e.livre', 'l')->addSelect('l')
            ->join('e.etudiant', 'u')->addSelect('u')
            ->where('e.dateRetour IS NULL')
            ->orderBy('e.dateRetourPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Emprunts en retard : non retournés et date de retour prévue dépassée.
     * Servira aussi pour l'agent IA de relance.
     *
     * @return Emprunt[]
     */
    public function findEnRetard(): array
    {
        return $this->createQueryBuilder('e')
            ->join('e.livre', 'l')->addSelect('l')
            ->join('e.etudiant', 'u')->addSelect('u')
            ->where('e.dateRetour IS NULL')
            ->andWhere('e.dateRetourPrevue < :aujourdhui')
            ->setParameter('aujourdhui', new \DateTimeImmutable('today'), Types::DATE_IMMUTABLE)
            ->orderBy('e.dateRetourPrevue', 'ASC')
            ->getQuery()
            ->getResult();
    }
}