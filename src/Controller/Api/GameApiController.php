<?php

namespace App\Controller\Api;

use App\Entity\Challenge;
use App\Entity\Module;
use App\Entity\User;
use App\Repository\ChallengeRepository;
use App\Repository\ModuleRepository;
use App\Service\CourseProgressService;
use App\Service\FlagChecker;
use App\Service\ProgressService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/api/jeu')]
final class GameApiController extends AbstractController
{
    // $progress is optional only so the unit tests can build the controller
    // with two arguments. In the application it is always injected.
    public function __construct(
        private readonly ChallengeRepository $challenges,
        private readonly FlagChecker $flagChecker,
        private readonly ?ProgressService $progress = null,
        // Course rooms: modules are drawn at their slot. Optional like $progress.
        private readonly ?ModuleRepository $modules = null,
        private readonly ?CourseProgressService $courses = null,
    ) {
    }

    #[Route('/labs/{carte}/objets', name: 'api_jeu_objets', methods: ['GET'])]
    public function objets(string $carte): JsonResponse
    {
        $items = $this->challenges->findBy(['salle' => $carte, 'actif' => true]);
        $solved = $this->solvedIds();

        $objets = array_map(fn (Challenge $c) => [
            'id' => $c->getId(),
            'kind' => 'challenge',
            'titre' => $c->getTitre(),
            'typeObjet' => $c->getTypeObjet(),
            // Rooms place objects at the slot rectangle; posX/posY are kept
            // nullable in the payload for older clients.
            'slot' => $c->getSlot(),
            'posX' => $c->getPosX(),
            'posY' => $c->getPosY(),
            'etat' => $this->state($c, $solved),
            'difficulte' => $c->getDifficulte(),
            'points' => $c->getPoints(),
        ], $items);

        return $this->json([
            'carte' => $carte,
            'mode' => 'libre',
            'objets' => [...$objets, ...$this->moduleObjects($carte)],
        ]);
    }

    /**
     * Course rooms: each module that has a slot is drawn there and opens the
     * course window. Its state follows the course flow (CourseProgressService).
     *
     * @return list<array<string, mixed>>
     */
    private function moduleObjects(string $carte): array
    {
        $user = $this->player();
        if (null === $this->modules || null === $this->courses || null === $user) {
            return [];
        }

        $completed = $this->courses->completedModuleIds($user);
        $solvedChallenges = $this->progress?->solvedIds($user) ?? [];
        $solvedLabs = $this->courses->solvedLabIds($user);

        return array_map(function (Module $m) use ($user, $completed, $solvedChallenges, $solvedLabs): array {
            $status = $this->courses->moduleStatus($user, $m, $completed, $solvedChallenges, $solvedLabs);
            $phase = CourseProgressService::phase($status);

            return [
                'id' => $m->getId(),
                'kind' => 'module',
                // The room shows where the player is: M (read) -> T (challenges open) -> L (lab open).
                'titre' => match ($phase) {
                    'defis' => $m->getTitre().' · défis',
                    'lab' => $m->getTitre().' · lab',
                    default => $m->getTitre(),
                },
                'typeObjet' => match ($phase) {
                    'defis' => 'terminal',
                    'lab' => 'lab',
                    default => 'module',
                },
                'slot' => $m->getSlot(),
                'posX' => null,
                'posY' => null,
                'etat' => $status['state'],
                'phase' => $phase,
                'difficulte' => null,
                'points' => null,
            ];
        }, $this->modules->findForRoom($carte));
    }

    #[Route('/challenges/{id<\d+>}', name: 'api_jeu_challenge', methods: ['GET'])]
    public function challenge(int $id): JsonResponse
    {
        $challenge = $this->guard($id);
        if ($challenge instanceof JsonResponse) {
            return $challenge;
        }

        // Never send: flagHash, the hint text. The hint has its own endpoint.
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
    public function flag(int $id, Request $request, RateLimiterFactoryInterface $flagSubmissionLimiter): JsonResponse
    {
        if (!$this->csrfOk($request)) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }
        $user = $this->player();
        if ($user === null || $this->progress === null) {
            return $this->json(['error' => 'Connexion requise.'], 401);
        }
        $challenge = $this->guard($id);
        if ($challenge instanceof JsonResponse) {
            return $challenge;
        }

        // One counter per player and challenge, so players behind the same
        // address do not slow each other down.
        $limit = $flagSubmissionLimiter->create($user->getId().'-'.$id)->consume();
        if (!$limit->isAccepted()) {
            $wait = max(1, $limit->getRetryAfter()->getTimestamp() - time());

            return $this->json(['error' => 'Trop d\'essais.'], 429, ['Retry-After' => (string) $wait]);
        }

        $data = json_decode($request->getContent(), true);
        $flag = is_array($data) && is_string($data['flag'] ?? null) ? trim($data['flag']) : '';
        if ($flag === '' || strlen($flag) > 200) {
            return $this->json(['error' => 'Flag invalide.'], 400);
        }

        $result = $this->progress->submit($user, $challenge, $flag);

        return $this->json([
            'correct' => $result['correct'],
            'message' => $result['message'],
            'gagne' => $result['gagne'],
            'points' => $user->getPoints(),
            'coins' => $user->getCoins(),
        ]);
    }

    #[Route('/challenges/{id<\d+>}/indice', name: 'api_jeu_indice', methods: ['POST'])]
    public function indice(int $id, Request $request): JsonResponse
    {
        if (!$this->csrfOk($request)) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }
        $user = $this->player();
        if ($user === null || $this->progress === null) {
            return $this->json(['error' => 'Connexion requise.'], 401);
        }
        $challenge = $this->guard($id);
        if ($challenge instanceof JsonResponse) {
            return $challenge;
        }

        $result = $this->progress->unlockHint($user, $challenge);
        if (!$result['ok']) {
            return $this->json(['error' => $result['error'] ?? 'Erreur.'], $result['status']);
        }

        return $this->json([
            'indice' => $result['indice'],
            'coutIndice' => $result['coutIndice'],
            'points' => $user->getPoints(),
        ]);
    }

    private function csrfOk(Request $request): bool
    {
        return $this->isCsrfTokenValid('game', (string) $request->headers->get('X-CSRF-Token'));
    }

    private function player(): ?User
    {
        if ($this->progress === null) {
            return null;
        }
        $user = $this->getUser();

        return $user instanceof User ? $user : null;
    }

    /** @return array<int, true> */
    private function solvedIds(): array
    {
        $user = $this->player();

        return ($user !== null && $this->progress !== null) ? $this->progress->solvedIds($user) : [];
    }

    /** @param array<int, true> $solved */
    private function state(Challenge $challenge, array $solved): string
    {
        if (isset($solved[$challenge->getId()])) {
            return 'resolu';
        }

        return $this->isLocked($challenge, $solved) ? 'verrouille' : 'disponible';
    }

    /**
     * A challenge with a prerequisite stays locked until the player solved that one.
     * A challenge attached to a course module also needs that module to be done.
     */
    private function isLocked(Challenge $challenge, array $solved): bool
    {
        $prerequis = $challenge->getPrerequis();
        if ($prerequis !== null && !isset($solved[$prerequis->getId()])) {
            return true;
        }

        $user = $this->player();
        if ($user !== null && $this->courses !== null && !$this->courses->isChallengeAvailable($user, $challenge)) {
            return true;
        }

        return false;
    }

    /** Returns the challenge, or the error response to send (404 unknown, 403 locked). */
    private function guard(int $id): Challenge|JsonResponse
    {
        $challenge = $this->challenges->find($id);
        if ($challenge === null || !$challenge->isActif()) {
            return $this->json(['error' => 'Challenge introuvable.'], 404);
        }
        if ($this->isLocked($challenge, $this->solvedIds())) {
            return $this->json(['error' => 'Challenge verrouillé.'], 403);
        }

        return $challenge;
    }
}
