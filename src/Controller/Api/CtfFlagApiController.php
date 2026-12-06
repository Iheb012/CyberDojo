<?php

namespace App\Controller\Api;

use App\Entity\CtfDefi;
use App\Entity\User;
use App\Exception\CtfException;
use App\Repository\CtfSoumissionRepository;
use App\Service\Ctf\CtfProgression;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Soumission de flags des missions CTF. Le navigateur n'affiche que ce que ce point d'entrée renvoie. */
#[IsGranted('ROLE_USER')]
final class CtfFlagApiController extends AbstractController
{
    #[Route('/api/ctf/defis/{id<\d+>}/flag', name: 'api_ctf_flag', methods: ['POST'])]
    public function flag(
        CtfDefi $defi,
        Request $request,
        #[CurrentUser] User $user,
        CtfProgression $progression,
        CtfSoumissionRepository $soumissions,
        RateLimiterFactoryInterface $flagSubmissionLimiter,
    ): JsonResponse {
        if (!$this->isCsrfTokenValid('ctf', (string) $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }

        $limit = $flagSubmissionLimiter->create('ctf-'.$user->getId())->consume();
        if (!$limit->isAccepted()) {
            return $this->json(['error' => 'Trop de tentatives, patientez une minute.'], 429);
        }

        $payload = json_decode($request->getContent(), true);
        $flag = \is_array($payload) && \is_string($payload['flag'] ?? null) ? $payload['flag'] : '';
        if ('' === trim($flag) || \strlen($flag) > 200) {
            return $this->json(['error' => 'Flag invalide.'], 400);
        }

        try {
            $resultat = $progression->soumettre($user, $defi, $flag);
        } catch (CtfException $e) {
            return $this->json(['error' => $e->getMessage()], $e->getStatus());
        }

        return $this->json($resultat + ['resolutions' => $soumissions->nombreResolutions($defi)]);
    }
}
