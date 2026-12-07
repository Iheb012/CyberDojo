<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Repository\ChallengeRepository;
use App\Repository\SoumissionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard', methods: ['GET'])]
    public function index(ChallengeRepository $challenges, SoumissionRepository $soumissions): Response
    {
        $since = new \DateTimeImmutable('today -6 days');
        $counts = [];
        for ($i = 0; $i < 7; ++$i) {
            $day = $since->modify('+'.$i.' days')->format('Y-m-d');
            $counts[$day] = 0;
        }
        foreach ($soumissions->findSince($since) as $soumission) {
            $day = $soumission->getCreeeLe()->format('Y-m-d');
            if (isset($counts[$day])) {
                ++$counts[$day];
            }
        }

        $byDifficulty = ['facile' => 0, 'moyen' => 0, 'difficile' => 0];
        foreach ($challenges->findBy([]) as $challenge) {
            ++$byDifficulty[$challenge->getDifficulte()->value];
        }

        return $this->render('admin/dashboard.html.twig', [
            'challengeCount' => $challenges->count([]),
            'activeCount' => $challenges->countActive(),
            'submissionCount' => $soumissions->count([]),
            'labels' => array_keys($counts),
            'series' => array_values($counts),
            'byDifficulty' => $byDifficulty,
        ]);
    }
}
