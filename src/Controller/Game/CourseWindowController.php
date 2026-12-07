<?php

namespace App\Controller\Game;

use App\Entity\Category;
use App\Entity\Challenge;
use App\Entity\Course;
use App\Entity\Lab;
use App\Entity\Module;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Service\CourseProgressService;
use App\Service\LabService;
use App\Service\ProgressService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Screens of the course window of the game (course rooms and the course lobby).
 *
 * Like the CTF window, the game requests these pages with XHR and swaps the
 * answer in (templates/course_window/_fragment.html.twig). Opened directly in
 * a browser they render inside a plain page, which is handy to debug them.
 * Everything lives under /jeu so the ROLE_USER rule of security.yaml applies.
 */
#[IsGranted('ROLE_USER')]
#[Route('/jeu/cours')]
final class CourseWindowController extends AbstractController
{
    private const CSRF = 'course_window';

    public function __construct(
        private readonly CategoryRepository $categories,
        private readonly CourseProgressService $courses,
        private readonly ProgressService $progress,
        private readonly LabService $labs,
    ) {
    }

    /** Courses of a room's category. "all" (course lobby) lists every category. */
    #[Route('/salle/{salle}', name: 'app_course_win_room', requirements: ['salle' => '[a-z_]+'], methods: ['GET'])]
    public function room(string $salle): Response
    {
        $user = $this->player();
        $categories = 'all' === $salle || 'courses_lobby' === $salle
            ? $this->categories->findBy([], ['name' => 'ASC'])
            : $this->categories->findBy(['salle' => $salle], ['name' => 'ASC']);

        return $this->render('course_window/room.html.twig', [
            'salle' => $salle,
            'groups' => array_map(fn (Category $c): array => $this->categoryGroup($user, $c), $categories),
        ]);
    }

    #[Route('/c/{id<\d+>}', name: 'app_course_win_course', methods: ['GET'])]
    public function course(Course $course): Response
    {
        $user = $this->player();
        if (!$course->isPublie()) {
            throw $this->createNotFoundException();
        }
        [$completed, $solvedChallenges, $solvedLabs] = $this->progressMaps($user);

        return $this->render('course_window/course.html.twig', [
            'course' => $course,
            'modules' => $this->moduleRows($user, $course, $completed, $solvedChallenges, $solvedLabs),
        ]);
    }

    #[Route('/m/{id<\d+>}', name: 'app_course_win_module', methods: ['GET'])]
    public function module(Module $module): Response
    {
        return $this->renderModule($module);
    }

    #[Route('/m/{id<\d+>}/terminer', name: 'app_course_win_module_done', methods: ['POST'])]
    public function moduleDone(Module $module, Request $request): Response
    {
        $this->denyUnlessCsrf($request);
        $done = $this->courses->completeModule($this->player(), $module);

        return $this->renderModule($module, $done ? 'Module terminé : les défis sont ouverts.' : null, !$done);
    }

    #[Route('/d/{id<\d+>}', name: 'app_course_win_challenge', methods: ['GET', 'POST'])]
    public function challenge(Challenge $challenge, Request $request, RateLimiterFactoryInterface $flagSubmissionLimiter): Response
    {
        $user = $this->player();
        $module = $challenge->getModule();
        if (null === $module || !$challenge->isActif()) {
            throw $this->createNotFoundException();
        }

        $available = $this->courses->isChallengeAvailable($user, $challenge);
        $prerequis = $challenge->getPrerequis();
        if ($available && null !== $prerequis && !isset($this->progress->solvedIds($user)[$prerequis->getId()])) {
            $available = false;
        }

        $result = null;
        $hint = null;
        if ($available && $request->isMethod('POST')) {
            $this->denyUnlessCsrf($request);
            if ('indice' === $request->request->get('action')) {
                $answer = $this->progress->unlockHint($user, $challenge);
                $result = $answer['ok']
                    ? ['correct' => null, 'message' => 'Indice débloqué.']
                    : ['correct' => false, 'message' => $answer['error'] ?? 'Indice indisponible.'];
                $hint = $answer['indice'] ?? null;
            } else {
                $result = $this->submitFlag($user, $challenge, (string) $request->request->get('flag', ''), $flagSubmissionLimiter);
            }
        }

        return $this->render('course_window/challenge.html.twig', [
            'challenge' => $challenge,
            'module' => $module,
            'available' => $available,
            'solved' => isset($this->progress->solvedIds($user)[$challenge->getId()]),
            'result' => $result,
            'hint' => $hint ?? $this->paidHint($user, $challenge),
        ]);
    }

    #[Route('/l/{id<\d+>}', name: 'app_course_win_lab', methods: ['GET'])]
    public function lab(Lab $lab): Response
    {
        return $this->renderLab($lab);
    }

    #[Route('/l/{id<\d+>}/demarrer', name: 'app_course_win_lab_start', methods: ['POST'])]
    public function labStart(Lab $lab, Request $request): Response
    {
        $this->denyUnlessCsrf($request);
        $user = $this->player();
        if ($lab->isActif() && $this->courses->isLabAvailable($user, $lab) && !$this->labs->isSolved($user, $lab)) {
            $this->labs->start($user, $lab);
        }

        return $this->renderLab($lab);
    }

    #[Route('/l/{id<\d+>}/flag', name: 'app_course_win_lab_flag', methods: ['POST'])]
    public function labFlag(Lab $lab, Request $request, RateLimiterFactoryInterface $flagSubmissionLimiter): Response
    {
        $this->denyUnlessCsrf($request);
        $user = $this->player();
        if (!$lab->isActif() || !$this->courses->isLabAvailable($user, $lab)) {
            return $this->renderLab($lab);
        }

        $limit = $flagSubmissionLimiter->create('lab-'.$user->getId().'-'.$lab->getId())->consume();
        $flag = trim((string) $request->request->get('flag', ''));
        if (!$limit->isAccepted()) {
            $result = ['correct' => false, 'message' => 'Trop d’essais. Attendez un peu avant de réessayer.'];
        } elseif ('' === $flag || strlen($flag) > 200) {
            $result = ['correct' => false, 'message' => 'Saisissez un flag.'];
        } else {
            $result = $this->labs->submit($user, $lab, $flag);
        }

        return $this->renderLab($lab, $result);
    }

    #[Route('/progres', name: 'app_course_win_progress', methods: ['GET'])]
    public function progressBoard(): Response
    {
        $user = $this->player();
        $groups = array_map(fn (Category $c): array => $this->categoryGroup($user, $c), $this->categories->findBy([], ['name' => 'ASC']));

        return $this->render('course_window/progres.html.twig', ['groups' => $groups, 'user' => $user]);
    }

    // --- helpers ---

    private function player(): User
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $user;
    }

    private function denyUnlessCsrf(Request $request): void
    {
        if (!$this->isCsrfTokenValid(self::CSRF, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }

    /** @return array{0: array<int, true>, 1: array<int, true>, 2: array<int, true>} */
    private function progressMaps(User $user): array
    {
        return [$this->courses->completedModuleIds($user), $this->progress->solvedIds($user), $this->courses->solvedLabIds($user)];
    }

    /** @return array{category: Category, courses: list<array<string, mixed>>} */
    private function categoryGroup(User $user, Category $category): array
    {
        [$completed, $solvedChallenges, $solvedLabs] = $this->progressMaps($user);
        $rows = [];
        foreach ($category->getCourses() as $course) {
            if (!$course->isPublie()) {
                continue;
            }
            $modules = $this->moduleRows($user, $course, $completed, $solvedChallenges, $solvedLabs);
            $rows[] = [
                'course' => $course,
                'modulesTotal' => count($modules),
                'modulesDone' => count(array_filter($modules, static fn (array $m): bool => CourseProgressService::DONE === $m['status']['state'])),
            ];
        }

        return ['category' => $category, 'courses' => $rows];
    }

    /** @return list<array{module: Module, status: array<string, mixed>}> */
    private function moduleRows(User $user, Course $course, array $completed, array $solvedChallenges, array $solvedLabs): array
    {
        return array_map(fn (Module $m): array => [
            'module' => $m,
            'status' => $this->courses->moduleStatus($user, $m, $completed, $solvedChallenges, $solvedLabs),
        ], $this->courses->orderedModules($course));
    }

    private function renderModule(Module $module, ?string $notice = null, bool $failed = false): Response
    {
        $user = $this->player();
        [$completed, $solvedChallenges, $solvedLabs] = $this->progressMaps($user);
        $status = $this->courses->moduleStatus($user, $module, $completed, $solvedChallenges, $solvedLabs);

        $challenges = array_map(fn (Challenge $c): array => [
            'challenge' => $c,
            'solved' => isset($solvedChallenges[$c->getId()]),
            'available' => $status['completed'] && $this->courses->isChallengeAvailable($user, $c),
        ], $this->courses->activeChallenges($module));

        $labs = array_map(fn (Lab $l): array => [
            'lab' => $l,
            'solved' => isset($solvedLabs[$l->getId()]),
            'available' => $this->courses->isLabAvailable($user, $l),
        ], $this->courses->activeLabs($module));

        return $this->render('course_window/module.html.twig', [
            'module' => $module,
            'course' => $module->getCourse(),
            'status' => $status,
            'challenges' => $challenges,
            'labs' => $labs,
            'notice' => $notice,
            'failed' => $failed,
        ]);
    }

    private function renderLab(Lab $lab, ?array $result = null): Response
    {
        $user = $this->player();
        if (!$lab->isActif() || null === $lab->getModule()) {
            throw $this->createNotFoundException();
        }

        $available = $this->courses->isLabAvailable($user, $lab);
        $solved = $this->labs->isSolved($user, $lab);
        $session = $available && !$solved ? $this->labs->runningSession($user, $lab) : null;

        return $this->render('course_window/lab.html.twig', [
            'lab' => $lab,
            'module' => $lab->getModule(),
            'available' => $available,
            'solved' => $solved,
            'session' => $session,
            'remaining' => $session?->secondsLeft() ?? 0,
            'scenario' => null !== $session && $lab->isSimulated() ? $this->labs->scenarioFor($session) : null,
            'result' => $result,
            'expired' => null !== $result && ($result['expired'] ?? false),
        ]);
    }

    private function submitFlag(User $user, Challenge $challenge, string $flag, RateLimiterFactoryInterface $limiter): array
    {
        $flag = trim($flag);
        if ('' === $flag || strlen($flag) > 200) {
            return ['correct' => false, 'message' => 'Saisissez un flag.'];
        }
        $limit = $limiter->create($user->getId().'-'.$challenge->getId())->consume();
        if (!$limit->isAccepted()) {
            return ['correct' => false, 'message' => 'Trop d’essais. Attendez un peu avant de réessayer.'];
        }

        return $this->progress->submit($user, $challenge, $flag);
    }

    /** The hint is shown again, free, to a player who already paid for it. */
    private function paidHint(User $user, Challenge $challenge): ?string
    {
        return $this->progress->hasUnlockedHint($user, $challenge) ? $challenge->getIndice() : null;
    }
}
