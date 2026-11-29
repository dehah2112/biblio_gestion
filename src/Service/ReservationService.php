<?php

namespace App\Service;

use App\Entity\Livre;
use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ReservationRepository $reservationRepository,
        private EmpruntRepository $empruntRepository,
    ) {
    }

    /**
     * Annule les réservations EN_ATTENTE de plus de 24 h (règle du PDF).
     */
    public function expirerReservations(): void
    {
        $this->reservationRepository->expirerAnciennes();
    }

    /**
     * Exemplaires disponibles = total − emprunts en cours − réservations actives.
     */
    public function nbDisponibles(Livre $livre): int
    {
        return $livre->getNbExemplaires()
            - $this->empruntRepository->countEnCoursPourLivre($livre)
            - $this->reservationRepository->countActivesPourLivre($livre);
    }

    /**
     * Crée une réservation pour un étudiant.
     *
     * @throws \DomainException si la réservation est impossible
     */
    public function reserver(Livre $livre, User $etudiant): Reservation
    {
        // on commence par annuler les réservations expirées
        $this->expirerReservations();

        // un étudiant ne peut pas réserver deux fois le même livre
        if ($this->reservationRepository->findActive($livre, $etudiant)) {
            throw new \DomainException('Vous avez déjà une réservation en cours pour ce livre.');
        }

        // il faut au moins un exemplaire disponible
        if ($this->nbDisponibles($livre) <= 0) {
            throw new \DomainException('Aucun exemplaire disponible pour le moment.');
        }

        $reservation = new Reservation();
        $reservation->setLivre($livre);
        $reservation->setEtudiant($etudiant);
        $reservation->setDateReservation(new \DateTimeImmutable());
        $reservation->setStatut(Reservation::EN_ATTENTE);

        $this->em->persist($reservation);
        $this->em->flush();

        return $reservation;
    }
}