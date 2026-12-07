<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ScoreService;
use App\Service\TeamScoreboardProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ScoreboardController extends AbstractController
{
    #[Route('/scoreboard', name: 'app_scoreboard', methods: ['GET'])]
    public function index(ScoreService $scores, TeamScoreboardProvider $teams): Response
    {
        return $this->render('scoreboard/index.html.twig', [
            'rows' => $scores->leaderboard(),
            'teams' => $teams->ranking(),
            'teamsAvailable' => $teams->isAvailable(),
        ]);
    }
}
