<?php

namespace App\Controller;

use App\Entity\Reservation;
use App\Entity\User;
use App\Repository\EmpruntRepository;
use App\Repository\LivreRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(
        LivreRepository $livreRepository,
        EmpruntRepository $empruntRepository,
        ReservationRepository $reservationRepository,
        UserRepository $userRepository,
        ReservationService $reservationService,
    ): Response {
        $stats = [];

        if ($this->isGranted('ROLE_AGENT')) {
            $reservationService->expirerReservations();

            $stats = [
                'livres' => $livreRepository->count([]),
                'empruntsEnCours' => $empruntRepository->count(['dateRetour' => null]),
                'retards' => count($empruntRepository->findEnRetard()),
                'reservations' => $reservationRepository->count(['statut' => Reservation::EN_ATTENTE]),
                'utilisateurs' => $userRepository->count([]),
            ];
        } elseif ($this->isGranted('ROLE_ETUDIANT')) {
            $reservationService->expirerReservations();

            /** @var User $etudiant */
            $etudiant = $this->getUser();

            $mesRetards = array_filter(
                $empruntRepository->findEnRetard(),
                fn ($emprunt) => $emprunt->getEtudiant() === $etudiant
            );

            $stats = [
                'livres' => $livreRepository->count([]),
                'reservations' => $reservationRepository->count(['etudiant' => $etudiant, 'statut' => Reservation::EN_ATTENTE]),
                'emprunts' => $empruntRepository->count(['etudiant' => $etudiant, 'dateRetour' => null]),
                'retards' => count($mesRetards),
            ];
        }

        return $this->render('home/index.html.twig', [
            'stats' => $stats,
        ]);
    }
}