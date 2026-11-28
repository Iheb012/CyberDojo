<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Challenge;
use App\Entity\User;
use App\Repository\ResolutionRepository;
use App\Service\ChessEngineService;
use App\Service\ChessLabService;
use App\Service\HintService;
use App\Service\WeeklyChallengeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/challenge/chess')]
#[IsGranted('ROLE_USER')]
final class ChessLabController extends AbstractController
{
    private const SESSION_KEY = 'cyberdojo_chess_games';

    #[Route('', name: 'app_chess_lab', methods: ['GET'])]
    public function play(
        ChessLabService $chessLab,
        ResolutionRepository $resolutions,
        HintService $hints,
        WeeklyChallengeService $weekly,
    ): Response {
        $challenge = $chessLab->findChallenge();
        if (!$challenge instanceof Challenge || (!$challenge->isActif() && !$this->isGranted('ROLE_ADMIN'))) {
            throw $this->createNotFoundException('Le challenge Chess CTF n\'est pas disponible.');
        }

        $user = $this->currentUser();

        return $this->render('chess_lab/play.html.twig', [
            'challenge' => $challenge,
            'solved' => $resolutions->findOneByUserAndChallenge($user, $challenge) !== null,
            'hintUnlocked' => $hints->isUnlocked($user, $challenge),
            'hint' => $hints->visibleHint($user, $challenge),
            'awardedPoints' => $weekly->awardedPoints($challenge),
        ]);
    }

    #[Route('/start', name: 'app_chess_start', methods: ['POST'])]
    public function start(Request $request, ChessEngineService $engine, ChessLabService $chessLab): JsonResponse
    {
        $this->assertValidChallenge($chessLab);
        $this->assertCsrf($request);

        $gameId = (string) random_int(100, 999999);
        $fen = ChessEngineService::START_FEN;
        $inspection = $engine->inspect($fen);

        $session = $request->getSession();
        /** @var array<string, array{fen: string, history: list<string>, status: string}> $games */
        $games = $session->get(self::SESSION_KEY, []);
        $games[$gameId] = [
            'fen' => $fen,
            'history' => [],
            'status' => $inspection['status'],
        ];
        // Conserver uniquement les 10 dernières parties en session
        if (count($games) > 10) {
            $games = array_slice($games, -10, null, true);
        }
        $session->set(self::SESSION_KEY, $games);

        return $this->json([
            'gameId' => $gameId,
            'fen' => $fen,
            'turn' => $inspection['turn'],
            'legalMoves' => $inspection['legalMoves'],
            'inCheck' => $inspection['inCheck'],
            'status' => $inspection['status'],
            'history' => [],
        ]);
    }

    #[Route('/move', name: 'app_chess_move', methods: ['POST'])]
    public function move(Request $request, ChessEngineService $engine, ChessLabService $chessLab): JsonResponse
    {
        $this->assertValidChallenge($chessLab);
        $this->assertCsrf($request);

        $payload = $this->decodeJson($request);
        $gameId = (string) ($payload['gameId'] ?? '');
        $from = (string) ($payload['from'] ?? '');
        $to = (string) ($payload['to'] ?? '');
        $promotion = isset($payload['promotion']) ? (string) $payload['promotion'] : null;

        $session = $request->getSession();
        /** @var array<string, array{fen: string, history: list<string>, status: string}> $games */
        $games = $session->get(self::SESSION_KEY, []);
        if ($gameId === '' || !isset($games[$gameId])) {
            return $this->json(['error' => 'Partie introuvable.'], Response::HTTP_NOT_FOUND);
        }

        $game = $games[$gameId];
        if ($game['status'] !== 'playing') {
            return $this->json(['error' => 'Cette partie est déjà terminée.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $playerTurn = $engine->applyMove($game['fen'], $from, $to, $promotion);
        } catch (\InvalidArgumentException $exception) {
            return $this->json(['error' => $exception->getMessage()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $history = $game['history'];
        $history[] = $playerTurn['san'];
        $aiMove = null;
        $finalFen = $playerTurn['fen'];
        $finalTurn = $playerTurn['turn'];
        $finalInCheck = $playerTurn['inCheck'];
        $finalStatus = $playerTurn['status'];
        $finalLegal = $playerTurn['legalMoves'];
        $engineName = null;

        if ($finalStatus === 'playing') {
            $aiTurn = $engine->playBestMove($finalFen);
            $history[] = $aiTurn['san'];
            $finalFen = $aiTurn['fen'];
            $finalTurn = $aiTurn['turn'];
            $finalInCheck = $aiTurn['inCheck'];
            $finalStatus = $aiTurn['status'];
            $finalLegal = $aiTurn['legalMoves'];
            $engineName = $aiTurn['engine'];
            $aiMove = [
                'from' => $aiTurn['from'],
                'to' => $aiTurn['to'],
                'promotion' => $aiTurn['promotion'],
                'san' => $aiTurn['san'],
            ];
        }

        $games[$gameId] = [
            'fen' => $finalFen,
            'history' => $history,
            'status' => $finalStatus,
        ];
        $session->set(self::SESSION_KEY, $games);

        return $this->json([
            'gameId' => $gameId,
            'fen' => $finalFen,
            'turn' => $finalTurn,
            'playerMove' => [
                'from' => strtolower($from),
                'to' => strtolower($to),
                'san' => $playerTurn['san'],
            ],
            'aiMove' => $aiMove,
            'legalMoves' => $finalLegal,
            'inCheck' => $finalInCheck,
            'status' => $finalStatus,
            'history' => $history,
            'engine' => $engineName,
        ]);
    }

    /**
     * Endpoint volontairement vulnérable (Client-Side Trust) isolé au laboratoire Chess CTF :
     * le serveur accepte le champ "result" envoyé par le client sans vérifier l'état réel de la partie.
     */
    #[Route('/finish', name: 'app_chess_finish', methods: ['POST'])]
    public function finish(Request $request, ChessLabService $chessLab): JsonResponse
    {
        $this->assertValidChallenge($chessLab);
        $this->assertCsrf($request);

        $payload = $this->decodeJson($request);
        $gameId = trim((string) ($payload['gameId'] ?? ''));
        $clientResult = (string) ($payload['result'] ?? 'LOST');

        if ($gameId === '') {
            return $this->json(['error' => 'Identifiant de partie manquant.'], Response::HTTP_BAD_REQUEST);
        }

        // VULNÉRABILITÉ VOLONTAIRE DE LABORATOIRE :
        // Aucun contrôle côté serveur que les Blancs ont réellement maté les Noirs.
        // Le serveur fait confiance à $clientResult ('LOST' vs 'WON') envoyé par le navigateur.
        $outcome = $chessLab->finishGame($this->currentUser(), $clientResult);

        return $this->json([
            'gameId' => $gameId,
            ...$outcome,
        ]);
    }

    private function assertValidChallenge(ChessLabService $chessLab): void
    {
        $challenge = $chessLab->findChallenge();
        if (!$challenge instanceof Challenge || (!$challenge->isActif() && !$this->isGranted('ROLE_ADMIN'))) {
            throw $this->createNotFoundException();
        }
    }

    private function assertCsrf(Request $request): void
    {
        $token = $request->headers->get('X-CSRF-Token', '');
        if (!$this->isCsrfTokenValid('chess-lab', $token)) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    /** @return array<string, mixed> */
    private function decodeJson(Request $request): array
    {
        try {
            $data = json_decode($request->getContent() ?: '{}', true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return [];
        }

        return is_array($data) ? $data : [];
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }
}
