<?php

namespace App\Controller;

use App\Form\RechercheLivreType;
use App\Repository\LivreRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/etudiant')]
final class EtudiantController extends AbstractController
{
    #[Route('/livres', name: 'app_etudiant_livres', methods: ['GET'])]
    public function livres(Request $request, LivreRepository $livreRepository): Response
    {
        $form = $this->createForm(RechercheLivreType::class);
        $form->handleRequest($request);

        $criteres = $form->getData() ?? [];

        $livres = $livreRepository->rechercher(
            $criteres['categorie'] ?? null,
            $criteres['auteur'] ?? null,
            $criteres['editeur'] ?? null,
        );

        return $this->render('etudiant/livres.html.twig', [
            'form' => $form,
            'livres' => $livres,
        ]);
    }
}