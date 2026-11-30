<?php

namespace App\Controller;

use App\Repository\EmpruntRepository;
use App\Service\RelanceService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/agent/relances')]
final class RelanceController extends AbstractController
{
    private const SESSION_KEY = 'relance_brouillons';

    #[Route('', name: 'app_agent_relances', methods: ['GET'])]
    public function index(Request $request, EmpruntRepository $empruntRepository): Response
    {
        return $this->render('agent/relances.html.twig', [
            'nbRetards' => count($empruntRepository->findEnRetard()),
            'brouillons' => $request->getSession()->get(self::SESSION_KEY, []),
        ]);
    }

    /** Étape 1 : l'IA prépare les brouillons */
    #[Route('/generer', name: 'app_agent_relances_generer', methods: ['POST'])]
    public function generer(Request $request, RelanceService $relanceService): Response
    {
        if (!$this->isCsrfTokenValid('relance_generer', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $brouillons = $relanceService->genererBrouillons();
            $request->getSession()->set(self::SESSION_KEY, $brouillons);
            $this->addFlash('success', count($brouillons) . " brouillon(s) préparé(s) par l'IA. Relisez-les avant l'envoi.");
        } catch (\Throwable $e) {
            $this->addFlash('danger', "L'IA n'a pas pu préparer les relances : " . $e->getMessage());
        }

        return $this->redirectToRoute('app_agent_relances');
    }

    /** Étape 2 : l'agent bibliothèque valide et envoie (validation humaine) */
    #[Route('/envoyer', name: 'app_agent_relances_envoyer', methods: ['POST'])]
    public function envoyer(Request $request, RelanceService $relanceService): Response
    {
        if (!$this->isCsrfTokenValid('relance_envoyer', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $envoyes = 0;
        foreach ($request->getPayload()->all('relances') as $empruntId => $relance) {
            if (empty($relance['envoyer'])) {
                continue; // non coché : l'agent a refusé l'envoi
            }
            if ($relanceService->envoyer((int) $empruntId, trim($relance['sujet'] ?? ''), trim($relance['corps'] ?? ''))) {
                $envoyes++;
            }
        }

        $request->getSession()->remove(self::SESSION_KEY);
        $this->addFlash('success', $envoyes . ' e-mail(s) de relance envoyé(s).');

        return $this->redirectToRoute('app_agent_relances');
    }
}