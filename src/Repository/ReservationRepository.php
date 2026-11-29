<?php

namespace App\Repository;

use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Passe à ANNULEE les réservations EN_ATTENTE de plus de 24 h.
     * Retourne le nombre de réservations annulées.
     */
    public function expirerAnciennes(): int
    {
        return $this->createQueryBuilder('r')
            ->update()
            ->set('r.statut', ':annulee')
            ->where('r.statut = :attente')
            ->andWhere('r.dateReservation <= :limite')
            ->setParameter('annulee', Reservation::ANNULEE)
            ->setParameter('attente', Reservation::EN_ATTENTE)
            ->setParameter('limite', new \DateTimeImmutable('-24 hours'), Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->execute();
    }

    /**
     * Nombre de réservations actives (EN_ATTENTE, de moins de 24 h) pour un livre.
     */
    public function countActivesPourLivre(Livre $livre): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.livre = :livre')
            ->andWhere('r.statut = :attente')
            ->andWhere('r.dateReservation > :limite')
            ->setParameter('livre', $livre)
            ->setParameter('attente', Reservation::EN_ATTENTE)
            ->setParameter('limite', new \DateTimeImmutable('-24 hours'), Types::DATETIME_IMMUTABLE)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Réservation active d'un étudiant pour un livre (pour éviter les doublons).
     */
    public function findActive(Livre $livre, User $etudiant): ?Reservation
    {
        return $this->createQueryBuilder('r')
            ->where('r.livre = :livre')
            ->andWhere('r.etudiant = :etudiant')
            ->andWhere('r.statut = :attente')
            ->setParameter('livre', $livre)
            ->setParameter('etudiant', $etudiant)
            ->setParameter('attente', Reservation::EN_ATTENTE)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }
}