<?php

namespace App\Service;

use App\Repository\EmpruntRepository;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class RelanceService
{
    private const CONSIGNE = <<<'TXT'
        Utilise l'outil emprunts_en_retard.
        Pour chaque emprunt en retard, rédige un e-mail de relance courtois et personnalisé
        (prénom du lecteur, titre du livre, date de retour prévue, nombre de jours de retard),
        signé « La bibliothèque de l'ISET Sfax ».
        Réponds UNIQUEMENT avec un tableau JSON, sans aucun texte autour, de la forme :
        [{"emprunt_id": 1, "sujet": "...", "corps": "..."}]
        S'il n'y a aucun emprunt en retard, réponds [].
        TXT;

    public function __construct(
        #[Autowire(service: 'ai.agent.relance')]
        private AgentInterface $agent,
        private EmpruntRepository $empruntRepository,
        private MailerInterface $mailer,
    ) {
    }

    /**
     * L'IA prépare un brouillon d'e-mail par emprunt en retard.
     *
     * @return array<int, array<string, mixed>> brouillons indexés par id d'emprunt
     */
    public function genererBrouillons(): array
    {
        // emprunts réellement en retard, lus en base : la seule source de vérité
        $enRetard = [];
        foreach ($this->empruntRepository->findEnRetard() as $emprunt) {
            $enRetard[$emprunt->getId()] = $emprunt;
        }
        if ($enRetard === []) {
            return [];
        }

        $reponse = $this->agent->call(new MessageBag(Message::ofUser(self::CONSIGNE)))->getContent();

        // l'IA entoure parfois le JSON de ```json ... ``` : on les retire
        $json = trim(preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($reponse)));
        $propositions = json_decode($json, true);

        if (!is_array($propositions)) {
            throw new \RuntimeException("Réponse de l'IA illisible : " . mb_substr($reponse, 0, 200));
        }

        $aujourdhui = new \DateTimeImmutable('today');
        $brouillons = [];

        foreach ($propositions as $proposition) {
            $id = (int) ($proposition['emprunt_id'] ?? 0);

            // on ignore tout emprunt que l'IA aurait inventé ou mal rempli
            if (!isset($enRetard[$id]) || empty($proposition['sujet']) || empty($proposition['corps'])) {
                continue;
            }

            $emprunt = $enRetard[$id];
            $brouillons[$id] = [
                'emprunt_id' => $id,
                'lecteur' => (string) $emprunt->getEtudiant(),
                'email' => $emprunt->getEtudiant()->getEmail(),
                'livre' => $emprunt->getLivre()->getTitre(),
                'jours' => $emprunt->getDateRetourPrevue()->diff($aujourdhui)->days,
                'sujet' => (string) $proposition['sujet'],
                'corps' => (string) $proposition['corps'],
            ];
        }

        return $brouillons;
    }

    /**
     * Envoie un e-mail validé par l'agent bibliothèque.
     * Le destinataire vient TOUJOURS de la base, jamais de l'IA.
     */
    public function envoyer(int $empruntId, string $sujet, string $corps): bool
    {
        $emprunt = $this->empruntRepository->find($empruntId);

        // l'emprunt doit exister et ne pas avoir été retourné entre-temps
        if ($emprunt === null || $emprunt->getDateRetour() !== null) {
            return false;
        }

        $email = (new Email())
            ->from(new Address('bibliotheque@iset-sfax.tn', "Bibliothèque de l'ISET Sfax"))
            ->to(new Address($emprunt->getEtudiant()->getEmail(), (string) $emprunt->getEtudiant()))
            ->subject($sujet)
            ->text($corps);

        $this->mailer->send($email);

        return true;
    }
}