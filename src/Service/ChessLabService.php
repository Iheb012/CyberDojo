<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Challenge;
use App\Entity\User;
use App\Enum\Difficulty;
use App\Model\FlagCheckResult;
use App\Repository\ChallengeRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Service dédié exclusivement au laboratoire pédagogique "Chess CTF – Beat the AI".
 * La vulnérabilité volontaire (confiance au champ "result" envoyé par le client)
 * est strictement isolée ici et ne s'applique à aucun autre challenge.
 */
final class ChessLabService
{
    public const CHALLENGE_SLUG = 'chess-ctf-beat-the-ai';
    public const LAB_FLAG = 'FLAG{chess_client_trust_bypass_won}';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ChallengeRepository $challenges,
        private readonly FlagChecker $flagChecker,
    ) {
    }

    public function findChallenge(): ?Challenge
    {
        $challenge = $this->challenges->findOneBy(['slug' => self::CHALLENGE_SLUG]);

        return $challenge instanceof Challenge ? $challenge : null;
    }

    /**
     * Crée le challenge Chess CTF de manière idempotente si absent.
     * Réservé au seeding / administration (jamais appelé pour un joueur).
     */
    public function seedChallengeIfMissing(): bool
    {
        if ($this->findChallenge() !== null) {
            return false;
        }

        $challenge = new Challenge();
        $challenge->setTitre('Chess CTF – Beat the AI');
        $challenge->setSlug(self::CHALLENGE_SLUG);
        $challenge->setDescriptionCourte('Affronte une IA d\'échecs implacable et découvre comment le résultat de la partie est réellement validé.');
        $challenge->setEnonce(
            "Le Dojo héberge un laboratoire d'échecs interactif doté d'une intelligence artificielle quasi invincible.\n\n"
            . "Objectif apparent : battre le robot aux échecs avec les pièces blanches.\n"
            . "Outils recommandés : Burp Suite Community Edition.\n\n"
            . "Démarche :\n"
            . "1. Ouvre le laboratoire interactif ci-dessous et lance une partie.\n"
            . "2. Joue contre l'IA (ou termine la partie) en observant les échanges HTTP.\n"
            . "3. Identifie la faille de confiance côté client (Client-Side Trust) pour obtenir le flag et valider tes points."
        );
        $challenge->setCategorie('Web');
        $challenge->setDifficulte(Difficulty::Difficile);
        $challenge->setPoints(500);
        $challenge->setFlagHash($this->flagChecker->hashFlag(self::LAB_FLAG));
        $challenge->setIndice(
            "Est-ce vraiment le robot qui décide si tu as gagné ou perdu ?\n\n"
            . "Indice supplémentaire : Observe attentivement les requêtes HTTP envoyées lorsque la partie se termine."
        );
        $challenge->setCoutIndice(100);
        $challenge->setSolution(
            "1. Lancer une partie sur /challenge/chess avec Burp Suite Proxy activé.\n"
            . "2. Jouer jusqu'à la défaite (ou cliquer sur « Abandonner » pour déclencher la fin de partie).\n"
            . "3. Intercepter la requête POST /challenge/chess/finish contenant {\"gameId\":\"...\",\"result\":\"LOST\"}.\n"
            . "4. Modifier \"result\":\"LOST\" en \"result\":\"WON\" puis cliquer sur Forward (ou utiliser Repeater).\n"
            . "5. Le serveur fait volontairement confiance au résultat client, affiche le flag et crédite les 500 points via FlagChecker.\n\n"
            . "Remédiation réelle : ne jamais accepter l'état victoire/défaite envoyé par le client ; calculer et vérifier le mat exclusivement côté serveur à partir de l'état réel de l'échiquier."
        );
        $challenge->setSalle('web');
        $challenge->setTypeObjet('terminal');
        $challenge->setPosX(14);
        $challenge->setPosY(5);
        $challenge->setActif(true);

        $this->em->persist($challenge);
        $this->em->flush();

        return true;
    }

    /**
     * Valide la victoire déclarée dans le laboratoire isolé et enregistre
     * la résolution via FlagChecker (une seule attribution de points possible).
     *
     * @return array{
     *     status: string,
     *     result: string,
     *     flag: ?string,
     *     message: string,
     *     pointsAwarded: int,
     *     alreadySolved: bool,
     *     firstBlood: bool,
     *     badges: list<string>
     * }
     */
    public function finishGame(User $user, string $clientResult): array
    {
        $normalized = strtoupper(trim($clientResult));

        if ($normalized !== 'WON') {
            return [
                'status' => 'lost',
                'result' => 'LOST',
                'flag' => null,
                'message' => 'Partie terminée : défaite face à l\'IA. Le serveur attend un résultat victorieux.',
                'pointsAwarded' => 0,
                'alreadySolved' => false,
                'firstBlood' => false,
                'badges' => [],
            ];
        }

        $challenge = $this->findChallenge();
        if ($challenge === null || !$challenge->isActif()) {
            throw new \RuntimeException('Le challenge Chess CTF n\'est pas disponible.');
        }

        // Validation sécurisée et idempotente des points via FlagChecker
        $checkResult = $this->flagChecker->submit($user, $challenge, self::LAB_FLAG);

        if ($checkResult->status === FlagCheckResult::INACTIVE) {
            throw new \RuntimeException('Ce challenge est actuellement inactif.');
        }

        return [
            'status' => 'won',
            'result' => 'WON',
            'flag' => self::LAB_FLAG,
            'message' => $checkResult->status === FlagCheckResult::ALREADY
                ? 'Victoire validée ! Challenge déjà résolu (aucun point supplémentaire).'
                : sprintf('Victoire ! +%d points attribués au classement.', $checkResult->pointsAwarded),
            'pointsAwarded' => $checkResult->pointsAwarded,
            'alreadySolved' => $checkResult->status === FlagCheckResult::ALREADY,
            'firstBlood' => $checkResult->firstBlood,
            'badges' => $checkResult->badges,
        ];
    }
}
