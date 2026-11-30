<?php

namespace App\Ai\Tool;

use App\Repository\EmpruntRepository;
use Symfony\AI\Agent\Toolbox\Attribute\AsTool;

#[AsTool(
    'emprunts_en_retard',
    'Retourne la liste des emprunts en retard : lecteur (nom, prénom, e-mail), titre du livre, date de retour prévue et nombre de jours de retard.'
)]
final class EmpruntsEnRetard
{
    public function __construct(
        private EmpruntRepository $empruntRepository,
    ) {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function __invoke(): array
    {
        $aujourdhui = new \DateTimeImmutable('today');
        $resultat = [];

        foreach ($this->empruntRepository->findEnRetard() as $emprunt) {
            $etudiant = $emprunt->getEtudiant();

            $resultat[] = [
                'emprunt_id' => $emprunt->getId(),
                'nom' => $etudiant->getNom(),
                'prenom' => $etudiant->getPrenom(),
                'email' => $etudiant->getEmail(),
                'livre' => $emprunt->getLivre()->getTitre(),
                'date_retour_prevue' => $emprunt->getDateRetourPrevue()->format('d/m/Y'),
                'jours_de_retard' => $emprunt->getDateRetourPrevue()->diff($aujourdhui)->days,
            ];
        }

        return $resultat;
    }
}