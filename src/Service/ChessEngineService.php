<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Moteur d'échecs complet (règles officielles FIDE) avec support Stockfish UCI
 * et moteur interne Alpha-Beta + Quiescence + Opening Book.
 */
final class ChessEngineService
{
    public const START_FEN = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

    private const FILES = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];

    private const PIECE_VALUES = [
        'P' => 100,
        'N' => 320,
        'B' => 330,
        'R' => 500,
        'Q' => 900,
        'K' => 20000,
    ];

    /** @var array<string, list<int>> */
    private const PST = [
        'P' => [
            0,  0,  0,  0,  0,  0,  0,  0,
            50, 50, 50, 50, 50, 50, 50, 50,
            10, 10, 20, 30, 30, 20, 10, 10,
            5,  5, 10, 25, 25, 10,  5,  5,
            0,  0,  0, 20, 20,  0,  0,  0,
            5, -5,-10,  0,  0,-10, -5,  5,
            5, 10, 10,-20,-20, 10, 10,  5,
            0,  0,  0,  0,  0,  0,  0,  0,
        ],
        'N' => [
            -50,-40,-30,-30,-30,-30,-40,-50,
            -40,-20,  0,  0,  0,  0,-20,-40,
            -30,  0, 10, 15, 15, 10,  0,-30,
            -30,  5, 15, 20, 20, 15,  5,-30,
            -30,  0, 15, 20, 20, 15,  0,-30,
            -30,  5, 10, 15, 15, 10,  5,-30,
            -40,-20,  0,  5,  5,  0,-20,-40,
            -50,-40,-30,-30,-30,-30,-40,-50,
        ],
        'B' => [
            -20,-10,-10,-10,-10,-10,-10,-20,
            -10,  0,  0,  0,  0,  0,  0,-10,
            -10,  0,  5, 10, 10,  5,  0,-10,
            -10,  5,  5, 10, 10,  5,  5,-10,
            -10,  0, 10, 10, 10, 10,  0,-10,
            -10, 10, 10, 10, 10, 10, 10,-10,
            -10,  5,  0,  0,  0,  0,  5,-10,
            -20,-10,-10,-10,-10,-10,-10,-20,
        ],
        'R' => [
            0,  0,  0,  0,  0,  0,  0,  0,
            5, 10, 10, 10, 10, 10, 10,  5,
            -5,  0,  0,  0,  0,  0,  0, -5,
            -5,  0,  0,  0,  0,  0,  0, -5,
            -5,  0,  0,  0,  0,  0,  0, -5,
            -5,  0,  0,  0,  0,  0,  0, -5,
            -5,  0,  0,  0,  0,  0,  0, -5,
            0,  0,  0,  5,  5,  0,  0,  0,
        ],
        'Q' => [
            -20,-10,-10, -5, -5,-10,-10,-20,
            -10,  0,  0,  0,  0,  0,  0,-10,
            -10,  0,  5,  5,  5,  5,  0,-10,
            -5,  0,  5,  5,  5,  5,  0, -5,
            0,  0,  5,  5,  5,  5,  0, -5,
            -10,  5,  5,  5,  5,  5,  0,-10,
            -10,  0,  5,  0,  0,  0,  0,-10,
            -20,-10,-10, -5, -5,-10,-10,-20,
        ],
        'K' => [
            -30,-40,-40,-50,-50,-40,-40,-30,
            -30,-40,-40,-50,-50,-40,-40,-30,
            -30,-40,-40,-50,-50,-40,-40,-30,
            -30,-40,-40,-50,-50,-40,-40,-30,
            -20,-30,-30,-40,-40,-30,-30,-20,
            -10,-20,-20,-20,-20,-20,-20,-10,
            20, 20,  0,  0,  0,  0, 20, 20,
            20, 30, 10,  0,  0, 10, 30, 20,
        ],
    ];

    /** @var array<string, list<string>> */
    private const OPENING_BOOK = [
        'rnbqkbnr/pppppppp/8/8/4P3/8/PPPP1PPP/RNBQKBNR b' => ['c7c5', 'e7e5'],
        'rnbqkbnr/pppppppp/8/8/3P4/8/PPP1PPPP/RNBQKBNR b' => ['g8f6', 'd7d5'],
        'rnbqkbnr/pppppppp/8/8/2P5/8/PP1PPPPP/RNBQKBNR b' => ['e7e5', 'g8f6'],
        'rnbqkbnr/pppppppp/8/8/8/5N2/PPPPPPPP/RNBQKB1R b' => ['d7d5', 'g8f6'],
        'rnbqkbnr/pp1ppppp/8/2p5/4P3/8/PPPP1PPP/RNBQKBNR w' => [],
        'rnbqkbnr/pp1ppppp/8/2p5/4P3/5N2/PPPP1PPP/RNBQKB1R b' => ['d7d6', 'b8c6'],
        'rnbqkbnr/pppp1ppp/8/4p3/4P3/5N2/PPPP1PPP/RNBQKB1R b' => ['b8c6'],
        'r1bqkbnr/pppp1ppp/2n5/4p3/2B1P3/5N2/PPPP1PPP/RNBQK2R b' => ['g8f6', 'f8c5'],
        'r1bqkbnr/pppp1ppp/2n5/1B2p3/4P3/5N2/PPPP1PPP/RNBQK2R b' => ['a7a6', 'g8f6'],
        'rnbqkbnr/ppp1pppp/8/3p4/2PP4/8/PP2PPPP/RNBQKBNR b' => ['e7e6', 'c7c6'],
        'rnbqkb1r/pppppppp/5n2/8/2PP4/8/PP2PPPP/RNBQKBNR b' => ['e7e6', 'g7g6'],
    ];

    private float $deadline = 0.0;
    private bool $aborted = false;

    /**
     * @return array{
     *     fen: string,
     *     turn: string,
     *     legalMoves: list<array{from: string, to: string, promotion: ?string, san: string}>,
     *     inCheck: bool,
     *     status: string
     * }
     */
    public function inspect(string $fen): array
    {
        $state = $this->parseFen($fen);
        $legal = $this->generateLegalMoves($state);
        $inCheck = $this->isKingInCheck($state['board'], $state['turn']);
        $status = $this->resolveStatus($state, $legal, $inCheck);

        return [
            'fen' => $fen,
            'turn' => $state['turn'],
            'legalMoves' => $this->formatMoves($state, $legal),
            'inCheck' => $inCheck,
            'status' => $status,
        ];
    }

    /**
     * Valide et applique un coup joueur (format UCI e2e4 ou e7e8q).
     *
     * @return array{
     *     fen: string,
     *     uci: string,
     *     san: string,
     *     turn: string,
     *     inCheck: bool,
     *     status: string,
     *     legalMoves: list<array{from: string, to: string, promotion: ?string, san: string}>
     * }
     */
    public function applyMove(string $fen, string $from, string $to, ?string $promotion = null): array
    {
        $state = $this->parseFen($fen);
        $legal = $this->generateLegalMoves($state);
        $promo = $promotion !== null && $promotion !== '' ? strtolower($promotion[0]) : null;
        $fromSq = $this->algebraicToSquare($from);
        $toSq = $this->algebraicToSquare($to);

        $chosen = null;
        foreach ($legal as $move) {
            if ($move['from'] === $fromSq && $move['to'] === $toSq) {
                if ($move['promotion'] === null || $promo === null || $move['promotion'] === $promo) {
                    if ($move['promotion'] === null || $move['promotion'] === ($promo ?? 'q')) {
                        $chosen = $move;
                        break;
                    }
                }
            }
        }

        if ($chosen === null) {
            throw new \InvalidArgumentException('Coup illégal.');
        }

        $san = $this->toSan($state, $chosen, $legal);
        $next = $this->makeMove($state, $chosen);
        $nextFen = $this->toFen($next);
        $nextLegal = $this->generateLegalMoves($next);
        $inCheck = $this->isKingInCheck($next['board'], $next['turn']);
        $status = $this->resolveStatus($next, $nextLegal, $inCheck);

        return [
            'fen' => $nextFen,
            'uci' => $this->moveToUci($chosen),
            'san' => $san,
            'turn' => $next['turn'],
            'inCheck' => $inCheck,
            'status' => $status,
            'legalMoves' => $this->formatMoves($next, $nextLegal),
        ];
    }

    /**
     * Calcule et joue le meilleur coup de l'IA (Stockfish si disponible, sinon Alpha-Beta + Quiescence).
     *
     * @return array{
     *     fen: string,
     *     from: string,
     *     to: string,
     *     promotion: ?string,
     *     uci: string,
     *     san: string,
     *     turn: string,
     *     inCheck: bool,
     *     status: string,
     *     legalMoves: list<array{from: string, to: string, promotion: ?string, san: string}>,
     *     engine: string
     * }
     */
    public function playBestMove(string $fen): array
    {
        $state = $this->parseFen($fen);
        $legal = $this->generateLegalMoves($state);
        if ($legal === []) {
            throw new \RuntimeException('Aucun coup légal disponible.');
        }

        $engine = 'cyberdojo-grandmaster-ab';
        $chosen = null;

        $stockfishMove = $this->tryStockfish($fen);
        if ($stockfishMove !== null) {
            foreach ($legal as $move) {
                if ($this->moveToUci($move) === $stockfishMove) {
                    $chosen = $move;
                    $engine = 'stockfish-uci';
                    break;
                }
            }
        }

        if ($chosen === null) {
            $chosen = $this->chooseInternalBestMove($state, $legal);
        }

        $san = $this->toSan($state, $chosen, $legal);
        $next = $this->makeMove($state, $chosen);
        $nextFen = $this->toFen($next);
        $nextLegal = $this->generateLegalMoves($next);
        $inCheck = $this->isKingInCheck($next['board'], $next['turn']);
        $status = $this->resolveStatus($next, $nextLegal, $inCheck);

        return [
            'fen' => $nextFen,
            'from' => $this->squareToAlgebraic($chosen['from']),
            'to' => $this->squareToAlgebraic($chosen['to']),
            'promotion' => $chosen['promotion'],
            'uci' => $this->moveToUci($chosen),
            'san' => $san,
            'turn' => $next['turn'],
            'inCheck' => $inCheck,
            'status' => $status,
            'legalMoves' => $this->formatMoves($next, $nextLegal),
            'engine' => $engine,
        ];
    }

    private function tryStockfish(string $fen): ?string
    {
        $configured = $_ENV['STOCKFISH_PATH'] ?? $_SERVER['STOCKFISH_PATH'] ?? null;
        $binary = is_string($configured) && $configured !== ''
            ? $configured
            : (new ExecutableFinder())->find('stockfish');

        if ($binary === null) {
            return null;
        }

        try {
            $process = new Process([$binary]);
            $process->setTimeout(2.5);
            $process->setInput("uci\nsetoption name Skill Level value 20\nisready\nposition fen {$fen}\ngo movetime 900\nquit\n");
            $process->run();
            if (!$process->isSuccessful()) {
                return null;
            }
            if (preg_match('/bestmove\s+([a-h][1-8][a-h][1-8][qrbn]?)/', $process->getOutput(), $matches) === 1) {
                return $matches[1];
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    /**
     * @param array<string, mixed> $state
     * @param list<array{from: int, to: int, promotion: ?string, flags: int}> $legal
     * @return array{from: int, to: int, promotion: ?string, flags: int}
     */
    private function chooseInternalBestMove(array $state, array $legal): array
    {
        $parts = explode(' ', $this->toFen($state));
        $bookKey = $parts[0] . ' ' . $parts[1];
        if (isset(self::OPENING_BOOK[$bookKey]) && self::OPENING_BOOK[$bookKey] !== []) {
            $candidates = self::OPENING_BOOK[$bookKey];
            $pick = $candidates[array_rand($candidates)];
            foreach ($legal as $move) {
                if ($this->moveToUci($move) === $pick) {
                    return $move;
                }
            }
        }

        $ordered = $this->orderMoves($state['board'], $legal);
        $bestMove = $ordered[0];
        $this->deadline = microtime(true) + 0.65;
        $this->aborted = false;

        // Approfondissement itératif (jusqu'à profondeur 4 + quiescence)
        for ($depth = 1; $depth <= 4; ++$depth) {
            $currentBest = $ordered[0];
            $bestScore = -1_000_000;
            $alpha = -1_000_000;
            $beta = 1_000_000;

            foreach ($ordered as $move) {
                $next = $this->makeMove($state, $move);
                $score = -$this->negamax($next, $depth - 1, -$beta, -$alpha, 1);
                if ($this->aborted) {
                    break;
                }
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $currentBest = $move;
                }
                if ($score > $alpha) {
                    $alpha = $score;
                }
            }

            if ($this->aborted) {
                break;
            }
            $bestMove = $currentBest;
            // Mettre le meilleur coup en tête pour l'itération suivante
            usort($ordered, fn (array $a, array $b): int => ($this->moveToUci($b) === $this->moveToUci($bestMove)) <=> ($this->moveToUci($a) === $this->moveToUci($bestMove)));

            if ($bestScore > 90_000) {
                break;
            }
        }

        return $bestMove;
    }

    /** @param array<string, mixed> $state */
    private function negamax(array $state, int $depth, int $alpha, int $beta, int $ply): int
    {
        if (microtime(true) > $this->deadline) {
            $this->aborted = true;

            return 0;
        }

        if ($state['halfmove'] >= 100) {
            return 0;
        }

        if ($depth <= 0) {
            return $this->quiescence($state, $alpha, $beta, 4);
        }

        $legal = $this->generateLegalMoves($state);
        if ($legal === []) {
            if ($this->isKingInCheck($state['board'], $state['turn'])) {
                return -100_000 + $ply;
            }

            return 0;
        }

        $ordered = $this->orderMoves($state['board'], $legal);
        $best = -1_000_000;
        foreach ($ordered as $move) {
            $next = $this->makeMove($state, $move);
            $score = -$this->negamax($next, $depth - 1, -$beta, -$alpha, $ply + 1);
            if ($this->aborted) {
                return 0;
            }
            if ($score > $best) {
                $best = $score;
            }
            if ($score > $alpha) {
                $alpha = $score;
            }
            if ($alpha >= $beta) {
                break;
            }
        }

        return $best;
    }

    /** @param array<string, mixed> $state */
    private function quiescence(array $state, int $alpha, int $beta, int $maxQ): int
    {
        if (microtime(true) > $this->deadline) {
            $this->aborted = true;

            return 0;
        }

        $standPat = $this->evaluate($state['board'], $state['turn']);
        if ($standPat >= $beta) {
            return $beta;
        }
        if ($standPat > $alpha) {
            $alpha = $standPat;
        }
        if ($maxQ <= 0) {
            return $alpha;
        }

        $legal = $this->generateLegalMoves($state);
        $tactical = array_values(array_filter(
            $legal,
            static fn (array $m): bool => $state['board'][$m['to']] !== null || $m['promotion'] !== null || ($m['flags'] & 4) !== 0,
        ));
        $ordered = $this->orderMoves($state['board'], $tactical);

        foreach ($ordered as $move) {
            $next = $this->makeMove($state, $move);
            $score = -$this->quiescence($next, -$beta, -$alpha, $maxQ - 1);
            if ($this->aborted) {
                return 0;
            }
            if ($score >= $beta) {
                return $beta;
            }
            if ($score > $alpha) {
                $alpha = $score;
            }
        }

        return $alpha;
    }

    /** @param list<?string> $board */
    private function evaluate(array $board, string $turn): int
    {
        $score = 0;
        for ($sq = 0; $sq < 64; ++$sq) {
            $piece = $board[$sq];
            if ($piece === null) {
                continue;
            }
            $isWhite = ctype_upper($piece);
            $upper = strtoupper($piece);
            $val = self::PIECE_VALUES[$upper];
            $pstIdx = $isWhite ? $sq : ((7 - intdiv($sq, 8)) * 8 + ($sq % 8));
            $pst = self::PST[$upper][$pstIdx] ?? 0;
            $total = $val + $pst;
            $score += $isWhite ? $total : -$total;
        }

        return $turn === 'w' ? $score : -$score;
    }

    /**
     * @param list<?string> $board
     * @param list<array{from: int, to: int, promotion: ?string, flags: int}> $moves
     * @return list<array{from: int, to: int, promotion: ?string, flags: int}>
     */
    private function orderMoves(array $board, array $moves): array
    {
        usort($moves, static function (array $a, array $b) use ($board): int {
            $scoreA = self::moveGuessScore($board, $a);
            $scoreB = self::moveGuessScore($board, $b);

            return $scoreB <=> $scoreA;
        });

        return $moves;
    }

    /**
     * @param list<?string> $board
     * @param array{from: int, to: int, promotion: ?string, flags: int} $move
     */
    private static function moveGuessScore(array $board, array $move): int
    {
        $score = 0;
        $captured = $board[$move['to']];
        $attacker = $board[$move['from']];
        if ($captured !== null && $attacker !== null) {
            $score += 10 * (self::PIECE_VALUES[strtoupper($captured)] ?? 0) - (self::PIECE_VALUES[strtoupper($attacker)] ?? 0);
        }
        if ($move['promotion'] !== null) {
            $score += self::PIECE_VALUES[strtoupper($move['promotion'])] ?? 900;
        }
        if (($move['flags'] & 4) !== 0) {
            $score += 100;
        }

        return $score;
    }

    /**
     * @return array{
     *     board: list<?string>,
     *     turn: string,
     *     castling: string,
     *     enPassant: ?int,
     *     halfmove: int,
     *     fullmove: int
     * }
     */
    public function parseFen(string $fen): array
    {
        $parts = preg_split('/\s+/', trim($fen));
        if (!is_array($parts) || count($parts) < 4) {
            throw new \InvalidArgumentException('FEN invalide.');
        }

        $board = array_fill(0, 64, null);
        $ranks = explode('/', $parts[0]);
        if (count($ranks) !== 8) {
            throw new \InvalidArgumentException('FEN plateau invalide.');
        }

        foreach ($ranks as $r => $rankStr) {
            $c = 0;
            for ($i = 0, $n = strlen($rankStr); $i < $n; ++$i) {
                $ch = $rankStr[$i];
                if ($ch >= '1' && $ch <= '8') {
                    $c += (int) $ch;
                } else {
                    if ($c >= 8) {
                        throw new \InvalidArgumentException('FEN colonne invalide.');
                    }
                    $board[$r * 8 + $c] = $ch;
                    ++$c;
                }
            }
        }

        $turn = $parts[1] === 'b' ? 'b' : 'w';
        $castling = $parts[2] !== '' ? $parts[2] : '-';
        $ep = $parts[3] !== '-' ? $this->algebraicToSquare($parts[3]) : null;
        $halfmove = isset($parts[4]) ? (int) $parts[4] : 0;
        $fullmove = isset($parts[5]) ? max(1, (int) $parts[5]) : 1;

        return [
            'board' => $board,
            'turn' => $turn,
            'castling' => $castling,
            'enPassant' => $ep,
            'halfmove' => $halfmove,
            'fullmove' => $fullmove,
        ];
    }

    /** @param array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int} $state */
    public function toFen(array $state): string
    {
        $rows = [];
        for ($r = 0; $r < 8; ++$r) {
            $empty = 0;
            $row = '';
            for ($c = 0; $c < 8; ++$c) {
                $p = $state['board'][$r * 8 + $c];
                if ($p === null) {
                    ++$empty;
                } else {
                    if ($empty > 0) {
                        $row .= (string) $empty;
                        $empty = 0;
                    }
                    $row .= $p;
                }
            }
            if ($empty > 0) {
                $row .= (string) $empty;
            }
            $rows[] = $row;
        }

        return implode('/', $rows)
            . ' ' . $state['turn']
            . ' ' . ($state['castling'] === '' ? '-' : $state['castling'])
            . ' ' . ($state['enPassant'] !== null ? $this->squareToAlgebraic($state['enPassant']) : '-')
            . ' ' . $state['halfmove']
            . ' ' . $state['fullmove'];
    }

    /**
     * @param array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int} $state
     * @return list<array{from: int, to: int, promotion: ?string, flags: int}>
     */
    private function generateLegalMoves(array $state): array
    {
        $pseudo = $this->generatePseudoMoves($state);
        $legal = [];
        $color = $state['turn'];

        foreach ($pseudo as $move) {
            $next = $this->makeMove($state, $move);
            if (!$this->isKingInCheck($next['board'], $color)) {
                $legal[] = $move;
            }
        }

        return $legal;
    }

    /**
     * flags: 1 = double pawn push, 2 = castling, 4 = en passant
     *
     * @param array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int} $state
     * @return list<array{from: int, to: int, promotion: ?string, flags: int}>
     */
    private function generatePseudoMoves(array $state): array
    {
        $board = $state['board'];
        $turn = $state['turn'];
        $isWhiteTurn = $turn === 'w';
        $moves = [];

        for ($sq = 0; $sq < 64; ++$sq) {
            $piece = $board[$sq];
            if ($piece === null || (ctype_upper($piece) !== $isWhiteTurn)) {
                continue;
            }

            $r = intdiv($sq, 8);
            $c = $sq % 8;
            $type = strtoupper($piece);

            if ($type === 'P') {
                $dir = $isWhiteTurn ? -1 : 1;
                $startRow = $isWhiteTurn ? 6 : 1;
                $promoRow = $isWhiteTurn ? 0 : 7;
                $nr = $r + $dir;

                if ($nr >= 0 && $nr < 8) {
                    $oneStep = $nr * 8 + $c;
                    if ($board[$oneStep] === null) {
                        if ($nr === $promoRow) {
                            foreach (['q', 'r', 'b', 'n'] as $promo) {
                                $moves[] = ['from' => $sq, 'to' => $oneStep, 'promotion' => $promo, 'flags' => 0];
                            }
                        } else {
                            $moves[] = ['from' => $sq, 'to' => $oneStep, 'promotion' => null, 'flags' => 0];
                            if ($r === $startRow) {
                                $twoStep = ($r + 2 * $dir) * 8 + $c;
                                if ($board[$twoStep] === null) {
                                    $moves[] = ['from' => $sq, 'to' => $twoStep, 'promotion' => null, 'flags' => 1];
                                }
                            }
                        }
                    }

                    foreach ([-1, 1] as $dc) {
                        $nc = $c + $dc;
                        if ($nc < 0 || $nc >= 8) {
                            continue;
                        }
                        $capSq = $nr * 8 + $nc;
                        $target = $board[$capSq];
                        if ($target !== null && (ctype_upper($target) !== $isWhiteTurn)) {
                            if ($nr === $promoRow) {
                                foreach (['q', 'r', 'b', 'n'] as $promo) {
                                    $moves[] = ['from' => $sq, 'to' => $capSq, 'promotion' => $promo, 'flags' => 0];
                                }
                            } else {
                                $moves[] = ['from' => $sq, 'to' => $capSq, 'promotion' => null, 'flags' => 0];
                            }
                        } elseif ($state['enPassant'] === $capSq) {
                            $moves[] = ['from' => $sq, 'to' => $capSq, 'promotion' => null, 'flags' => 4];
                        }
                    }
                }
            } elseif ($type === 'N') {
                foreach ([[-2,-1],[-2,1],[-1,-2],[-1,2],[1,-2],[1,2],[2,-1],[2,1]] as [$dr, $dc]) {
                    $nr = $r + $dr;
                    $nc = $c + $dc;
                    if ($nr < 0 || $nr >= 8 || $nc < 0 || $nc >= 8) {
                        continue;
                    }
                    $to = $nr * 8 + $nc;
                    $target = $board[$to];
                    if ($target === null || (ctype_upper($target) !== $isWhiteTurn)) {
                        $moves[] = ['from' => $sq, 'to' => $to, 'promotion' => null, 'flags' => 0];
                    }
                }
            } elseif ($type === 'B' || $type === 'R' || $type === 'Q') {
                $dirs = match ($type) {
                    'B' => [[-1,-1],[-1,1],[1,-1],[1,1]],
                    'R' => [[-1,0],[1,0],[0,-1],[0,1]],
                    default => [[-1,-1],[-1,1],[1,-1],[1,1],[-1,0],[1,0],[0,-1],[0,1]],
                };
                foreach ($dirs as [$dr, $dc]) {
                    $nr = $r + $dr;
                    $nc = $c + $dc;
                    while ($nr >= 0 && $nr < 8 && $nc >= 0 && $nc < 8) {
                        $to = $nr * 8 + $nc;
                        $target = $board[$to];
                        if ($target === null) {
                            $moves[] = ['from' => $sq, 'to' => $to, 'promotion' => null, 'flags' => 0];
                        } else {
                            if (ctype_upper($target) !== $isWhiteTurn) {
                                $moves[] = ['from' => $sq, 'to' => $to, 'promotion' => null, 'flags' => 0];
                            }
                            break;
                        }
                        $nr += $dr;
                        $nc += $dc;
                    }
                }
            } elseif ($type === 'K') {
                for ($dr = -1; $dr <= 1; ++$dr) {
                    for ($dc = -1; $dc <= 1; ++$dc) {
                        if ($dr === 0 && $dc === 0) {
                            continue;
                        }
                        $nr = $r + $dr;
                        $nc = $c + $dc;
                        if ($nr < 0 || $nr >= 8 || $nc < 0 || $nc >= 8) {
                            continue;
                        }
                        $to = $nr * 8 + $nc;
                        $target = $board[$to];
                        if ($target === null || (ctype_upper($target) !== $isWhiteTurn)) {
                            $moves[] = ['from' => $sq, 'to' => $to, 'promotion' => null, 'flags' => 0];
                        }
                    }
                }

                // Roque (petit et grand)
                $enemy = $isWhiteTurn ? 'b' : 'w';
                if ($isWhiteTurn && $sq === 60) {
                    if (str_contains($state['castling'], 'K')
                        && $board[61] === null && $board[62] === null && $board[63] === 'R'
                        && !$this->isSquareAttacked($board, 60, $enemy)
                        && !$this->isSquareAttacked($board, 61, $enemy)
                        && !$this->isSquareAttacked($board, 62, $enemy)
                    ) {
                        $moves[] = ['from' => 60, 'to' => 62, 'promotion' => null, 'flags' => 2];
                    }
                    if (str_contains($state['castling'], 'Q')
                        && $board[59] === null && $board[58] === null && $board[57] === null && $board[56] === 'R'
                        && !$this->isSquareAttacked($board, 60, $enemy)
                        && !$this->isSquareAttacked($board, 59, $enemy)
                        && !$this->isSquareAttacked($board, 58, $enemy)
                    ) {
                        $moves[] = ['from' => 60, 'to' => 58, 'promotion' => null, 'flags' => 2];
                    }
                } elseif (!$isWhiteTurn && $sq === 4) {
                    if (str_contains($state['castling'], 'k')
                        && $board[5] === null && $board[6] === null && $board[7] === 'r'
                        && !$this->isSquareAttacked($board, 4, $enemy)
                        && !$this->isSquareAttacked($board, 5, $enemy)
                        && !$this->isSquareAttacked($board, 6, $enemy)
                    ) {
                        $moves[] = ['from' => 4, 'to' => 6, 'promotion' => null, 'flags' => 2];
                    }
                    if (str_contains($state['castling'], 'q')
                        && $board[3] === null && $board[2] === null && $board[1] === null && $board[0] === 'r'
                        && !$this->isSquareAttacked($board, 4, $enemy)
                        && !$this->isSquareAttacked($board, 3, $enemy)
                        && !$this->isSquareAttacked($board, 2, $enemy)
                    ) {
                        $moves[] = ['from' => 4, 'to' => 2, 'promotion' => null, 'flags' => 2];
                    }
                }
            }
        }

        return $moves;
    }

    /**
     * @param array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int} $state
     * @param array{from: int, to: int, promotion: ?string, flags: int} $move
     * @return array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int}
     */
    private function makeMove(array $state, array $move): array
    {
        $board = $state['board'];
        $from = $move['from'];
        $to = $move['to'];
        $piece = (string) $board[$from];
        $captured = $board[$to];
        $isWhite = $state['turn'] === 'w';

        $board[$to] = $move['promotion'] !== null
            ? ($isWhite ? strtoupper($move['promotion']) : strtolower($move['promotion']))
            : $piece;
        $board[$from] = null;

        // Prise en passant
        if (($move['flags'] & 4) !== 0) {
            $epPawnSq = $isWhite ? ($to + 8) : ($to - 8);
            $board[$epPawnSq] = null;
        }

        // Roque
        if (($move['flags'] & 2) !== 0) {
            if ($to === 62) {
                $board[61] = 'R';
                $board[63] = null;
            } elseif ($to === 58) {
                $board[59] = 'R';
                $board[56] = null;
            } elseif ($to === 6) {
                $board[5] = 'r';
                $board[7] = null;
            } elseif ($to === 2) {
                $board[3] = 'r';
                $board[0] = null;
            }
        }

        // Mise à jour des droits de roque
        $castling = $state['castling'];
        if ($castling !== '-') {
            $remove = match ($from) {
                60 => ['K', 'Q'],
                4 => ['k', 'q'],
                63 => ['K'],
                56 => ['Q'],
                7 => ['k'],
                0 => ['q'],
                default => [],
            };
            $remove = array_merge($remove, match ($to) {
                63 => ['K'],
                56 => ['Q'],
                7 => ['k'],
                0 => ['q'],
                default => [],
            });
            if ($remove !== []) {
                $castling = str_replace($remove, '', $castling);
                if ($castling === '') {
                    $castling = '-';
                }
            }
        }

        $nextEp = null;
        if (($move['flags'] & 1) !== 0) {
            $nextEp = $isWhite ? ($to + 8) : ($to - 8);
        }

        $halfmove = (strtoupper($piece) === 'P' || $captured !== null || ($move['flags'] & 4) !== 0)
            ? 0
            : ($state['halfmove'] + 1);
        $fullmove = $state['turn'] === 'b' ? ($state['fullmove'] + 1) : $state['fullmove'];

        return [
            'board' => $board,
            'turn' => $isWhite ? 'b' : 'w',
            'castling' => $castling,
            'enPassant' => $nextEp,
            'halfmove' => $halfmove,
            'fullmove' => $fullmove,
        ];
    }

    /** @param list<?string> $board */
    private function isKingInCheck(array $board, string $color): bool
    {
        $king = $color === 'w' ? 'K' : 'k';
        $kingSq = array_search($king, $board, true);
        if (!is_int($kingSq)) {
            return true;
        }

        return $this->isSquareAttacked($board, $kingSq, $color === 'w' ? 'b' : 'w');
    }

    /** @param list<?string> $board */
    private function isSquareAttacked(array $board, int $sq, string $byColor): bool
    {
        $r = intdiv($sq, 8);
        $c = $sq % 8;
        $byWhite = $byColor === 'w';

        // Pions attaquants
        $pawn = $byWhite ? 'P' : 'p';
        $pawnRow = $byWhite ? ($r + 1) : ($r - 1);
        if ($pawnRow >= 0 && $pawnRow < 8) {
            foreach ([-1, 1] as $dc) {
                $nc = $c + $dc;
                if ($nc >= 0 && $nc < 8 && $board[$pawnRow * 8 + $nc] === $pawn) {
                    return true;
                }
            }
        }

        // Cavaliers
        $knight = $byWhite ? 'N' : 'n';
        foreach ([[-2,-1],[-2,1],[-1,-2],[-1,2],[1,-2],[1,2],[2,-1],[2,1]] as [$dr, $dc]) {
            $nr = $r + $dr;
            $nc = $c + $dc;
            if ($nr >= 0 && $nr < 8 && $nc >= 0 && $nc < 8 && $board[$nr * 8 + $nc] === $knight) {
                return true;
            }
        }

        // Roi
        $king = $byWhite ? 'K' : 'k';
        for ($dr = -1; $dr <= 1; ++$dr) {
            for ($dc = -1; $dc <= 1; ++$dc) {
                if ($dr === 0 && $dc === 0) {
                    continue;
                }
                $nr = $r + $dr;
                $nc = $c + $dc;
                if ($nr >= 0 && $nr < 8 && $nc >= 0 && $nc < 8 && $board[$nr * 8 + $nc] === $king) {
                    return true;
                }
            }
        }

        // Tours / Dames (orthogonal)
        $rook = $byWhite ? 'R' : 'r';
        $queen = $byWhite ? 'Q' : 'q';
        foreach ([[-1,0],[1,0],[0,-1],[0,1]] as [$dr, $dc]) {
            $nr = $r + $dr;
            $nc = $c + $dc;
            while ($nr >= 0 && $nr < 8 && $nc >= 0 && $nc < 8) {
                $p = $board[$nr * 8 + $nc];
                if ($p !== null) {
                    if ($p === $rook || $p === $queen) {
                        return true;
                    }
                    break;
                }
                $nr += $dr;
                $nc += $dc;
            }
        }

        // Fous / Dames (diagonal)
        $bishop = $byWhite ? 'B' : 'b';
        foreach ([[-1,-1],[-1,1],[1,-1],[1,1]] as [$dr, $dc]) {
            $nr = $r + $dr;
            $nc = $c + $dc;
            while ($nr >= 0 && $nr < 8 && $nc >= 0 && $nc < 8) {
                $p = $board[$nr * 8 + $nc];
                if ($p !== null) {
                    if ($p === $bishop || $p === $queen) {
                        return true;
                    }
                    break;
                }
                $nr += $dr;
                $nc += $dc;
            }
        }

        return false;
    }

    /**
     * @param array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int} $state
     * @param list<array{from: int, to: int, promotion: ?string, flags: int}> $legal
     */
    private function resolveStatus(array $state, array $legal, bool $inCheck): string
    {
        if ($legal === []) {
            if ($inCheck) {
                return $state['turn'] === 'w' ? 'black_won' : 'white_won';
            }

            return 'draw';
        }

        if ($state['halfmove'] >= 100 || $this->isInsufficientMaterial($state['board'])) {
            return 'draw';
        }

        return 'playing';
    }

    /** @param list<?string> $board */
    private function isInsufficientMaterial(array $board): bool
    {
        $minors = [];
        foreach ($board as $sq => $piece) {
            if ($piece === null) {
                continue;
            }
            $upper = strtoupper($piece);
            if ($upper === 'K') {
                continue;
            }
            if ($upper === 'P' || $upper === 'R' || $upper === 'Q') {
                return false;
            }
            $minors[] = [$upper, ((intdiv($sq, 8) + ($sq % 8)) % 2)];
        }

        if (count($minors) <= 1) {
            return true;
        }

        if (count($minors) === 2 && $minors[0][0] === 'B' && $minors[1][0] === 'B' && $minors[0][1] === $minors[1][1]) {
            return true;
        }

        return false;
    }

    /**
     * @param array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int} $state
     * @param list<array{from: int, to: int, promotion: ?string, flags: int}> $legal
     * @return list<array{from: string, to: string, promotion: ?string, san: string}>
     */
    private function formatMoves(array $state, array $legal): array
    {
        $out = [];
        foreach ($legal as $move) {
            $out[] = [
                'from' => $this->squareToAlgebraic($move['from']),
                'to' => $this->squareToAlgebraic($move['to']),
                'promotion' => $move['promotion'],
                'san' => $this->toSan($state, $move, $legal),
            ];
        }

        return $out;
    }

    /**
     * @param array{board: list<?string>, turn: string, castling: string, enPassant: ?int, halfmove: int, fullmove: int} $state
     * @param array{from: int, to: int, promotion: ?string, flags: int} $move
     * @param list<array{from: int, to: int, promotion: ?string, flags: int}> $legal
     */
    private function toSan(array $state, array $move, array $legal): string
    {
        if (($move['flags'] & 2) !== 0) {
            $san = ($move['to'] % 8 === 6) ? 'O-O' : 'O-O-O';
        } else {
            $piece = strtoupper((string) $state['board'][$move['from']]);
            $capture = $state['board'][$move['to']] !== null || ($move['flags'] & 4) !== 0;
            $fromAlg = $this->squareToAlgebraic($move['from']);
            $toAlg = $this->squareToAlgebraic($move['to']);

            if ($piece === 'P') {
                $san = ($capture ? $fromAlg[0] . 'x' : '') . $toAlg;
            } else {
                $samePiece = array_filter(
                    $legal,
                    static fn (array $m): bool => $m['from'] !== $move['from']
                        && $m['to'] === $move['to']
                        && strtoupper((string) $state['board'][$m['from']]) === $piece,
                );
                $disambig = '';
                if ($samePiece !== []) {
                    $sameFile = false;
                    $sameRank = false;
                    foreach ($samePiece as $other) {
                        if ($other['from'] % 8 === $move['from'] % 8) {
                            $sameFile = true;
                        }
                        if (intdiv($other['from'], 8) === intdiv($move['from'], 8)) {
                            $sameRank = true;
                        }
                    }
                    if (!$sameFile) {
                        $disambig = $fromAlg[0];
                    } elseif (!$sameRank) {
                        $disambig = $fromAlg[1];
                    } else {
                        $disambig = $fromAlg;
                    }
                }
                $san = $piece . $disambig . ($capture ? 'x' : '') . $toAlg;
            }

            if ($move['promotion'] !== null) {
                $san .= '=' . strtoupper($move['promotion']);
            }
        }

        $next = $this->makeMove($state, $move);
        if ($this->isKingInCheck($next['board'], $next['turn'])) {
            $nextLegal = $this->generateLegalMoves($next);
            $san .= $nextLegal === [] ? '#' : '+';
        }

        return $san;
    }

    /** @param array{from: int, to: int, promotion: ?string, flags: int} $move */
    private function moveToUci(array $move): string
    {
        return $this->squareToAlgebraic($move['from'])
            . $this->squareToAlgebraic($move['to'])
            . ($move['promotion'] ?? '');
    }

    private function algebraicToSquare(string $alg): int
    {
        $alg = strtolower(trim($alg));
        if (strlen($alg) !== 2) {
            throw new \InvalidArgumentException('Case invalide : ' . $alg);
        }
        $file = array_search($alg[0], self::FILES, true);
        $rank = (int) $alg[1];
        if (!is_int($file) || $rank < 1 || $rank > 8) {
            throw new \InvalidArgumentException('Case hors échiquier : ' . $alg);
        }

        return (8 - $rank) * 8 + $file;
    }

    private function squareToAlgebraic(int $sq): string
    {
        $r = intdiv($sq, 8);
        $c = $sq % 8;

        return self::FILES[$c] . (8 - $r);
    }
}
