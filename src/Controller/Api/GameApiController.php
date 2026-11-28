<?php

namespace App\Controller\Api;

use App\Entity\Challenge;
use App\Entity\Soumission;
use App\Repository\ChallengeRepository;
use App\Repository\SoumissionRepository;
use App\Service\CtfAccessManager;
use App\Service\FlagChecker;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

/** API du labyrinthe : réservée aux agents connectés habilités aux missions. */
#[Route('/api/jeu')]
final class GameApiController extends AbstractController
{
    public function __construct(
        private readonly ChallengeRepository $challenges,
        private readonly FlagChecker $flagChecker,
        private readonly CtfAccessManager $access,
        private readonly SoumissionRepository $soumissions,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('/labs/{carte}/objets', name: 'api_jeu_objets', methods: ['GET'])]
    public function objets(string $carte): JsonResponse
    {
        $refus = $this->accesRefuse();
        if ($refus !== null) {
            return $refus;
        }

        $items = $this->challenges->findBy(['salle' => $carte, 'actif' => true]);

        return $this->json([
            'carte' => $carte,
            'mode' => 'libre',
            'objets' => array_map(fn (Challenge $c) => [
                'id' => $c->getId(),
                'titre' => $c->getTitre(),
                'typeObjet' => $c->getTypeObjet(),
                'posX' => $c->getPosX(),
                'posY' => $c->getPosY(),
                'etat' => $this->isLocked($c) ? 'verrouille' : 'disponible',
                'difficulte' => $c->getDifficulte(),
                'points' => $c->getPoints(),
            ], $items),
        ]);
    }

    #[Route('/challenges/{id<\d+>}', name: 'api_jeu_challenge', methods: ['GET'])]
    public function challenge(int $id): JsonResponse
    {
        $refus = $this->accesRefuse();
        if ($refus !== null) {
            return $refus;
        }

        $challenge = $this->guard($id);
        if ($challenge instanceof JsonResponse) {
            return $challenge;
        }

        // Le hash du flag et le texte de l'indice ne sont jamais exposés ici.
        return $this->json([
            'id' => $challenge->getId(),
            'titre' => $challenge->getTitre(),
            'difficulte' => $challenge->getDifficulte(),
            'points' => $challenge->getPoints(),
            'enonce' => $challenge->getEnonce(),
            'fichierJoint' => $challenge->getFichierJoint(),
            'aIndice' => $challenge->getIndice() !== null,
            'coutIndice' => $challenge->getCoutIndice(),
        ]);
    }

    #[Route('/challenges/{id<\d+>}/flag', name: 'api_jeu_flag', methods: ['POST'])]
    public function flag(int $id, Request $request, RateLimiterFactory $flagSubmissionLimiter): JsonResponse
    {
        $refus = $this->accesRefuse();
        if ($refus !== null) {
            return $refus;
        }
        if (!$this->csrfOk($request)) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }
        $challenge = $this->guard($id);
        if ($challenge instanceof JsonResponse) {
            return $challenge;
        }

        $utilisateur = $this->access->getCurrentUser();
        $cle = sprintf('agent-%d-challenge-%d', $utilisateur?->getId() ?? 0, $id);
        $limit = $flagSubmissionLimiter->create($cle)->consume();
        if (!$limit->isAccepted()) {
            $wait = max(1, $limit->getRetryAfter()->getTimestamp() - time());

            return $this->json(['error' => 'Trop d\'essais.'], 429, ['Retry-After' => (string) $wait]);
        }

        $data = json_decode($request->getContent(), true);
        $flag = is_array($data) && is_string($data['flag'] ?? null) ? trim($data['flag']) : '';
        if ($flag === '' || strlen($flag) > 200) {
            return $this->json(['error' => 'Flag invalide.'], 400);
        }

        $correct = $this->flagChecker->check($challenge, $flag);
        if ($correct && $utilisateur !== null && !$this->soumissions->aResolu($utilisateur, $challenge)) {
            $soumission = (new Soumission())
                ->setUser($utilisateur)
                ->setChallenge($challenge)
                ->setFlagSoumis($flag)
                ->setCorrect(true);
            $this->em->persist($soumission);
            $utilisateur->ajouterPoints($challenge->getPoints());
            $this->em->flush();
        }

        return $this->json([
            'correct' => $correct,
            'message' => $correct ? 'Flag correct !' : 'Mauvais flag.',
        ]);
    }

    #[Route('/challenges/{id<\d+>}/indice', name: 'api_jeu_indice', methods: ['POST'])]
    public function indice(int $id, Request $request): JsonResponse
    {
        $refus = $this->accesRefuse();
        if ($refus !== null) {
            return $refus;
        }
        if (!$this->csrfOk($request)) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }
        $challenge = $this->guard($id);
        if ($challenge instanceof JsonResponse) {
            return $challenge;
        }
        if ($challenge->getIndice() === null) {
            return $this->json(['error' => 'Pas d\'indice.'], 404);
        }

        return $this->json(['indice' => $challenge->getIndice(), 'coutIndice' => $challenge->getCoutIndice()]);
    }

    private function accesRefuse(): ?JsonResponse
    {
        if ($this->access->peutJouer()) {
            return null;
        }

        return $this->json(['error' => 'Accès réservé aux agents autorisés aux missions.'], 403);
    }

    private function csrfOk(Request $request): bool
    {
        return $this->isCsrfTokenValid('game', (string) $request->headers->get('X-CSRF-Token'));
    }

    private function isLocked(Challenge $challenge): bool
    {
        $prerequis = $challenge->getPrerequis();
        if ($prerequis === null) {
            return false;
        }

        $utilisateur = $this->access->getCurrentUser();

        return $utilisateur === null || !$this->soumissions->aResolu($utilisateur, $prerequis);
    }

    /** Returns the challenge, or the error response to send (404 unknown, 403 locked). */
    private function guard(int $id): Challenge|JsonResponse
    {
        $challenge = $this->challenges->find($id);
        if ($challenge === null || !$challenge->isActif()) {
            return $this->json(['error' => 'Challenge introuvable.'], 404);
        }
        if ($this->isLocked($challenge)) {
            return $this->json(['error' => 'Challenge verrouillé.'], 403);
        }

        return $challenge;
    }
}
