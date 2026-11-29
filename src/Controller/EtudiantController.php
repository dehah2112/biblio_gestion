<?php

namespace App\Controller;

use App\Entity\Livre;
use App\Entity\User;
use App\Form\RechercheLivreType;
use App\Repository\LivreRepository;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
final class EtudiantController extends AbstractController
{
    #[Route('/livres', name: 'app_etudiant_livres', methods: ['GET'])]
    public function livres(
        Request $request,
        LivreRepository $livreRepository,
        ReservationService $reservationService
    ): Response {
        $form = $this->createForm(RechercheLivreType::class);
        $form->handleRequest($request);
        $criteres = $form->getData() ?? [];

        $livres = $livreRepository->rechercher(
            $criteres['categorie'] ?? null,
            $criteres['auteur'] ?? null,
            $criteres['editeur'] ?? null,
        );

        // disponibilité de chaque livre, après expiration des réservations de plus de 24 h
        $reservationService->expirerReservations();
        $disponibles = [];
        foreach ($livres as $livre) {
            $disponibles[$livre->getId()] = $reservationService->nbDisponibles($livre);
        }

        return $this->render('etudiant/livres.html.twig', [
            'form' => $form,
            'livres' => $livres,
            'disponibles' => $disponibles,
        ]);
    }

    #[Route('/livres/{id}/reserver', name: 'app_etudiant_reserver', methods: ['POST'])]
    public function reserver(Livre $livre, Request $request, ReservationService $reservationService): Response
    {
        if (!$this->isCsrfTokenValid('reserver' . $livre->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $etudiant */
        $etudiant = $this->getUser();

        try {
            $reservationService->reserver($livre, $etudiant);
            $this->addFlash('success', 'Réservation enregistrée : vous avez 24 h pour venir emprunter « ' . $livre->getTitre() . ' ».');
        } catch (\DomainException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_etudiant_livres');
    }

    #[Route('/reservations', name: 'app_etudiant_reservations', methods: ['GET'])]
    public function mesReservations(
        ReservationRepository $reservationRepository,
        ReservationService $reservationService
    ): Response {
        $reservationService->expirerReservations();

        return $this->render('etudiant/reservations.html.twig', [
            'reservations' => $reservationRepository->findBy(
                ['etudiant' => $this->getUser()],
                ['dateReservation' => 'DESC']
            ),
        ]);
    }
}