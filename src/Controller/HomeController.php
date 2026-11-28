<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\ChallengeRepository;
use App\Service\WeeklyChallengeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(WeeklyChallengeService $weekly, ChallengeRepository $challenges): Response
    {
        return $this->render('home/index.html.twig', [
            'weekly' => $weekly->current(),
            'activeCount' => $challenges->countActive(),
        ]);
    }
}
