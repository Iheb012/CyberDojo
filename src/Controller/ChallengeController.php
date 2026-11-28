<?php

namespace App\Controller;

use App\Entity\AttributionBadge;
use App\Entity\Module;
use App\Entity\Soumission;
use App\Entity\User;
use App\Repository\AttributionBadgeRepository;
use App\Repository\BadgeRepository;
use App\Repository\ChallengeRepository;
use App\Repository\SoumissionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class ChallengeController extends AbstractController
{
    #[Route('/challenges', name: 'app_challenges', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(
        ChallengeRepository $challengeRepository,
        SoumissionRepository $soumissionRepository
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        $challenges = $challengeRepository->findBy(['actif' => true], ['id' => 'ASC']);

        $solvedIds = [];
        foreach ($soumissionRepository->findBy(['user' => $user, 'correct' => true]) as $s) {
            if ($s->getChallenge()) {
                $solvedIds[$s->getChallenge()->getId()] = true;
            }
        }

        return $this->render('challenge/index.html.twig', [
            'challenges' => $challenges,
            'solvedIds' => $solvedIds,
        ]);
    }

    #[Route('/cours/module/{id}/challenge', name: 'app_module_challenge', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function show(
        Module $module,
        Request $request,
        ChallengeRepository $challengeRepository,
        SoumissionRepository $soumissionRepository,
        BadgeRepository $badgeRepository,
        AttributionBadgeRepository $attributionBadgeRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $challenge = $challengeRepository->findOneBy([
            'module' => $module,
            'actif' => true,
        ]);

        if (!$challenge) {
            $this->addFlash('error', 'Aucun challenge actif pour ce module.');
            return $this->redirectToRoute('app_module_show', ['id' => $module->getId()]);
        }

        /** @var User $user */
        $user = $this->getUser();

        $alreadySolved = $soumissionRepository->findOneBy([
            'challenge' => $challenge,
            'user' => $user,
            'correct' => true,
        ]) !== null;

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('submit_challenge_' . $challenge->getId(), (string) $request->request->get('_csrf_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $flag = trim((string) $request->request->get('flag'));
            $tempsPasse = max(0, (int) $request->request->get('temps_passe', 0));
            $isCorrect = $flag !== '' && $challenge->verifierFlag($flag);

            $soumission = new Soumission();
            $soumission->setChallenge($challenge);
            $soumission->setUser($user);
            $soumission->setFlagSoumis($flag !== '' ? $flag : null);
            $soumission->setCorrect($isCorrect);
            $soumission->setTempsPasse($tempsPasse);
            $entityManager->persist($soumission);

            if ($isCorrect) {
                if (!$alreadySolved) {
                    $user->setPoints($user->getPoints() + ($challenge->getPoints() ?? 0));

                    $newBadges = [];
                    foreach ($badgeRepository->findAll() as $badge) {
                        if ($badge->estEligible($user)) {
                            $hasBadge = $attributionBadgeRepository->findOneBy([
                                'badge' => $badge,
                                'user' => $user,
                            ]) !== null;
                            if (!$hasBadge) {
                                $attr = new AttributionBadge();
                                $attr->setBadge($badge);
                                $attr->setUser($user);
                                $entityManager->persist($attr);
                                $newBadges[] = $badge->getNom();
                            }
                        }
                    }

                    $msg = sprintf('Bravo ! Flag validé (+%d points). Module terminé !', $challenge->getPoints());
                    if ($newBadges !== []) {
                        $msg .= ' Nouveau(x) badge(s) débloqué(s) : ' . implode(', ', $newBadges) . ' !';
                    }
                    $this->addFlash('success', $msg);
                } else {
                    $this->addFlash('success', 'Flag correct ! (Challenge déjà validé précédemment.)');
                }
            } else {
                $this->addFlash('error', 'Flag incorrect. Vérifiez le format CYBERDJO{...} et réessayez avant la fin du chrono !');
            }

            $entityManager->flush();

            return $this->redirectToRoute('app_module_challenge', ['id' => $module->getId()]);
        }

        $soumissions = $soumissionRepository->findBy(
            ['challenge' => $challenge, 'user' => $user],
            ['createdAt' => 'DESC']
        );

        return $this->render('challenge/show.html.twig', [
            'module' => $module,
            'course' => $module->getCourse(),
            'challenge' => $challenge,
            'alreadySolved' => $alreadySolved,
            'soumissions' => $soumissions,
        ]);
    }
}
