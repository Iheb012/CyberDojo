<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Challenge;
use App\Entity\User;
use App\Enum\Difficulty;
use App\Form\FlagSubmissionType;
use App\Form\Model\FlagSubmission;
use App\Model\FlagCheckResult;
use App\Repository\ChallengeRepository;
use App\Repository\PremierSangRepository;
use App\Repository\ResolutionRepository;
use App\Repository\SoumissionRepository;
use App\Service\FlagChecker;
use App\Service\HintService;
use App\Service\ScoreService;
use App\Service\SecureUploadService;
use App\Service\WeeklyChallengeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/challenges')]
#[IsGranted('ROLE_USER')]
final class ChallengeController extends AbstractController
{
    #[Route('', name: 'app_challenge_index', methods: ['GET'])]
    public function index(
        Request $request,
        ChallengeRepository $challenges,
        ResolutionRepository $resolutions,
        ScoreService $scores,
        WeeklyChallengeService $weekly,
    ): Response {
        $user = $this->currentUser();
        $categorie = $request->query->getString('categorie');
        $categories = $challenges->findActiveCategories();
        if (!in_array($categorie, $categories, true)) {
            $categorie = '';
        }

        $difficulte = Difficulty::tryFrom($request->query->getString('difficulte'));
        $recherche = mb_substr(trim($request->query->getString('q')), 0, 80);
        $statut = $request->query->getString('statut');
        if (!in_array($statut, ['tous', 'resolus', 'disponibles'], true)) {
            $statut = 'tous';
        }

        $items = $challenges->findActiveFiltered($categorie !== '' ? $categorie : null, $difficulte, $recherche !== '' ? $recherche : null);
        $solvedIds = $resolutions->findSolvedChallengeIds($user);
        if ($statut === 'resolus') {
            $items = array_values(array_filter($items, static fn (Challenge $c) => in_array((int) $c->getId(), $solvedIds, true)));
        } elseif ($statut === 'disponibles') {
            $items = array_values(array_filter($items, static fn (Challenge $c) => !in_array((int) $c->getId(), $solvedIds, true)));
        }

        $activeTotal = $challenges->countActive();
        $solvedTotal = $scores->solvedCount($user);

        return $this->render('challenge/index.html.twig', [
            'challenges' => $items,
            'categories' => $categories,
            'solvedIds' => $solvedIds,
            'filters' => [
                'q' => $recherche,
                'categorie' => $categorie,
                'difficulte' => $difficulte?->value ?? '',
                'statut' => $statut,
            ],
            'points' => $scores->pointsOf($user),
            'solvedTotal' => $solvedTotal,
            'activeTotal' => $activeTotal,
            'progress' => $activeTotal === 0 ? 0 : (int) floor(($solvedTotal / $activeTotal) * 100),
            'rank' => $scores->rankOf($user),
            'weekly' => $weekly->current(),
        ]);
    }

    #[Route('/{slug}', name: 'app_challenge_show', methods: ['GET', 'POST'])]
    public function show(
        string $slug,
        Request $request,
        ChallengeRepository $challenges,
        FlagChecker $checker,
        HintService $hints,
        ResolutionRepository $resolutions,
        SoumissionRepository $soumissions,
        PremierSangRepository $premiers,
        WeeklyChallengeService $weekly,
        RateLimiterFactory $flagSubmissionLimiter,
    ): Response {
        $challenge = $this->visibleChallenge($slug, $challenges);
        $user = $this->currentUser();
        $submission = new FlagSubmission();
        $form = $this->createForm(FlagSubmissionType::class, $submission);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $limit = $flagSubmissionLimiter->create($user->getId().'_'.$challenge->getId());
            if (!$limit->consume()->isAccepted()) {
                $this->addFlash('error', 'Trop de tentatives. Cinq flags maximum par minute sur ce challenge.');

                return $this->redirectToRoute('app_challenge_show', ['slug' => $challenge->getSlug()]);
            }

            $result = $checker->submit($user, $challenge, $submission->flag);
            $this->addFlash($result->status === FlagCheckResult::SOLVED ? 'success' : 'error', $this->messageFor($result));

            return $this->redirectToRoute('app_challenge_show', ['slug' => $challenge->getSlug()]);
        }

        $hintUnlocked = $hints->isUnlocked($user, $challenge);
        $basePoints = $weekly->awardedPoints($challenge);
        $awardedPoints = $hintUnlocked ? max(0, $basePoints - $hints->spentCost($user, $challenge)) : $basePoints;

        return $this->render('challenge/show.html.twig', [
            'challenge' => $challenge,
            'form' => $form,
            'solved' => $resolutions->findOneByUserAndChallenge($user, $challenge) !== null,
            'hint' => $hints->visibleHint($user, $challenge),
            'hintUnlocked' => $hintUnlocked,
            'history' => $soumissions->findForUserAndChallenge($user, $challenge),
            'firstBlood' => $premiers->findOneBy(['challenge' => $challenge]),
            'awardedPoints' => $awardedPoints,
            'basePoints' => $basePoints,
            'weekly' => $weekly->isWeekly($challenge),
        ]);
    }

    #[Route('/{slug}/indice', name: 'app_challenge_hint', methods: ['POST'])]
    public function unlockHint(string $slug, Request $request, ChallengeRepository $challenges, HintService $hints): Response
    {
        $challenge = $this->visibleChallenge($slug, $challenges);
        if (!$this->isCsrfTokenValid('hint'.$challenge->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $status = $hints->unlock($this->currentUser(), $challenge);
        $this->addFlash(match ($status) {
            HintService::UNLOCKED, HintService::ALREADY => 'success',
            default => 'error',
        }, match ($status) {
            HintService::UNLOCKED => 'Indice débloqué.',
            HintService::ALREADY => 'Indice déjà débloqué.',
            HintService::INSUFFICIENT => 'Solde insuffisant pour cet indice.',
            default => 'Ce challenge n\'a pas d\'indice.',
        });

        return $this->redirectToRoute('app_challenge_show', ['slug' => $challenge->getSlug()]);
    }

    #[Route('/{slug}/fichier', name: 'app_challenge_file', methods: ['GET'])]
    public function download(string $slug, ChallengeRepository $challenges, SecureUploadService $uploads): BinaryFileResponse
    {
        $challenge = $this->visibleChallenge($slug, $challenges);
        if ($challenge->getFichier() === null) {
            throw $this->createNotFoundException();
        }

        $response = new BinaryFileResponse($uploads->challengeAbsolutePath($challenge->getFichier()));
        $response->setContentDisposition(
            ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $challenge->getFichierNomOriginal() ?? 'piece-jointe',
        );

        return $response;
    }

    private function visibleChallenge(string $slug, ChallengeRepository $challenges): Challenge
    {
        $challenge = $challenges->findOneBy(['slug' => $slug]);
        if (!$challenge instanceof Challenge || (!$challenge->isActif() && !$this->isGranted('ROLE_ADMIN'))) {
            throw $this->createNotFoundException();
        }

        return $challenge;
    }

    private function currentUser(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function messageFor(FlagCheckResult $result): string
    {
        return match ($result->status) {
            FlagCheckResult::SOLVED => sprintf(
                'Flag correct. +%d points.%s%s',
                $result->pointsAwarded,
                $result->firstBlood ? ' Premier sang.' : '',
                $result->badges === [] ? '' : ' Badges : '.implode(', ', $result->badges).'.',
            ),
            FlagCheckResult::ALREADY => 'Challenge déjà résolu. Aucun point supplémentaire.',
            FlagCheckResult::INACTIVE => 'Ce challenge n\'est pas actif.',
            default => 'Flag incorrect.',
        };
    }
}
