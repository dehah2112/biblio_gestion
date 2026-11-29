<?php

namespace App\Service;

use App\Entity\Emprunt;
use App\Entity\Reservation;
use Doctrine\ORM\EntityManagerInterface;

class EmpruntService
{
    /** Durée d'un emprunt en jours */
    public const DUREE_JOURS = 14;

    public function __construct(
        private EntityManagerInterface $em,
        private ReservationService $reservationService,
    ) {
    }

    /**
     * Transforme une réservation valide en emprunt.
     * Règle du PDF : un livre non réservé ne peut pas être emprunté.
     *
     * @throws \DomainException
     */
    public function enregistrerEmprunt(Reservation $reservation): Emprunt
    {
        // annule les réservations de plus de 24 h, puis relit l'état réel en base
        $this->reservationService->expirerReservations();
        $this->em->refresh($reservation);

        if ($reservation->getStatut() !== Reservation::EN_ATTENTE) {
            throw new \DomainException("Cette réservation n'est plus valide (expirée ou déjà empruntée).");
        }

        $emprunt = new Emprunt();
        $emprunt->setLivre($reservation->getLivre());
        $emprunt->setEtudiant($reservation->getEtudiant());
        $emprunt->setReservation($reservation);
        $emprunt->setDateEmprunt(new \DateTimeImmutable());
        $emprunt->setDateRetourPrevue(new \DateTimeImmutable('+' . self::DUREE_JOURS . ' days'));

        $reservation->setStatut(Reservation::CONVERTIE);

        $this->em->persist($emprunt);
        $this->em->flush();

        return $emprunt;
    }

    /**
     * Enregistre le retour d'un livre emprunté.
     *
     * @throws \DomainException
     */
    public function enregistrerRetour(Emprunt $emprunt): void
    {
        if ($emprunt->getDateRetour() !== null) {
            throw new \DomainException('Ce livre a déjà été retourné.');
        }

        $emprunt->setDateRetour(new \DateTimeImmutable());
        $this->em->flush();
    }
}