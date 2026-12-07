<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\BadgeRepository;
use App\Repository\BadgeUtilisateurRepository;
use App\Repository\ChallengeRepository;
use App\Service\BeltService;
use App\Service\ScoreService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class AchievementController extends AbstractController
{
    #[Route('/achievements', name: 'app_achievements', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        BadgeRepository $badges,
        BadgeUtilisateurRepository $owned,
        ScoreService $scores,
        BeltService $belts,
        ChallengeRepository $challenges,
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $points = $scores->pointsOf($user);
        $ownedLinks = $owned->findForUser($user);
        $ownedIds = [];
        foreach ($ownedLinks as $link) {
            $ownedIds[] = (int) $link->getBadge()->getId();
        }

        $total = $challenges->countActive();
        $solved = $scores->solvedCount($user);

        return $this->render('achievement/index.html.twig', [
            'points' => $points,
            'belt' => $belts->forPoints($points),
            'badges' => $badges->findAllOrdered(),
            'ownedIds' => $ownedIds,
            'ownedLinks' => $ownedLinks,
            'solved' => $solved,
            'total' => $total,
            'rank' => $scores->rankOf($user),
        ]);
    }
}
