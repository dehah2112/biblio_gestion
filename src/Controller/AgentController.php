<?php

namespace App\Controller;

use App\Entity\Emprunt;
use App\Entity\Reservation;
use App\Repository\EmpruntRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Service\EmpruntService;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/agent')]
final class AgentController extends AbstractController
{
    /** Réservations en attente : point de départ d'un emprunt */
    #[Route('/reservations', name: 'app_agent_reservations', methods: ['GET'])]
    public function reservations(ReservationRepository $reservationRepository, ReservationService $reservationService): Response
    {
        $reservationService->expirerReservations();

        return $this->render('agent/reservations.html.twig', [
            'reservations' => $reservationRepository->findBy(
                ['statut' => Reservation::EN_ATTENTE],
                ['dateReservation' => 'ASC']
            ),
        ]);
    }

    /** Enregistrer l'emprunt d'un livre réservé */
    #[Route('/reservations/{id}/emprunter', name: 'app_agent_emprunter', methods: ['POST'])]
    public function emprunter(Reservation $reservation, Request $request, EmpruntService $empruntService): Response
    {
        if (!$this->isCsrfTokenValid('emprunter' . $reservation->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $emprunt = $empruntService->enregistrerEmprunt($reservation);
            $this->addFlash('success', sprintf(
                'Emprunt enregistré : « %s » pour %s, retour prévu le %s.',
                $emprunt->getLivre()->getTitre(),
                $emprunt->getEtudiant(),
                $emprunt->getDateRetourPrevue()->format('d/m/Y')
            ));
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_agent_reservations');
    }

    /** Consulter tous les emprunts et retours */
    #[Route('/emprunts', name: 'app_agent_emprunts', methods: ['GET'])]
    public function emprunts(EmpruntRepository $empruntRepository): Response
    {
        return $this->render('agent/emprunts.html.twig', [
            'titre' => 'Emprunts et retours',
            'emprunts' => $empruntRepository->findBy([], ['dateEmprunt' => 'DESC']),
        ]);
    }

    /** Consulter la liste des livres non retournés */
    #[Route('/emprunts/non-retournes', name: 'app_agent_non_retournes', methods: ['GET'])]
    public function nonRetournes(EmpruntRepository $empruntRepository): Response
    {
        return $this->render('agent/emprunts.html.twig', [
            'titre' => 'Livres non retournés',
            'emprunts' => $empruntRepository->findNonRetournes(),
        ]);
    }

    /** Enregistrer le retour d'un livre */
    #[Route('/emprunts/{id}/retour', name: 'app_agent_retour', methods: ['POST'])]
    public function retour(Emprunt $emprunt, Request $request, EmpruntService $empruntService): Response
    {
        if (!$this->isCsrfTokenValid('retour' . $emprunt->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $empruntService->enregistrerRetour($emprunt);
            $this->addFlash('success', 'Retour enregistré pour « ' . $emprunt->getLivre()->getTitre() . ' ».');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_agent_emprunts');
    }

    /** Consulter la liste des utilisateurs */
    #[Route('/utilisateurs', name: 'app_agent_utilisateurs', methods: ['GET'])]
    public function utilisateurs(UserRepository $userRepository): Response
    {
        return $this->render('agent/utilisateurs.html.twig', [
            'utilisateurs' => $userRepository->findBy([], ['nom' => 'ASC']),
        ]);
    }
}