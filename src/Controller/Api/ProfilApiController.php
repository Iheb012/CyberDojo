<?php

namespace App\Controller\Api;

use App\Entity\User;
use App\Service\WalletService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** The player's wallet and skins. The browser only displays what these endpoints return. */
#[IsGranted('ROLE_USER')]
#[Route('/api/jeu')]
final class ProfilApiController extends AbstractController
{
    public function __construct(private readonly WalletService $wallet)
    {
    }

    #[Route('/profil', name: 'api_jeu_profil', methods: ['GET'])]
    public function profil(): JsonResponse
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Connexion requise.'], 401);
        }

        return $this->json($this->wallet->profile($user));
    }

    #[Route('/skins/{id}/acheter', name: 'api_jeu_skin_acheter', requirements: ['id' => '[A-Za-z0-9_-]{1,40}'], methods: ['POST'])]
    public function acheter(string $id, Request $request): JsonResponse
    {
        return $this->act($request, fn (User $user): array => $this->wallet->buy($user, $id));
    }

    #[Route('/skins/{id}/equiper', name: 'api_jeu_skin_equiper', requirements: ['id' => '[A-Za-z0-9_-]{1,40}'], methods: ['POST'])]
    public function equiper(string $id, Request $request): JsonResponse
    {
        return $this->act($request, fn (User $user): array => $this->wallet->select($user, $id));
    }

    /** @param callable(User): array{ok: bool, status: int, error?: string} $action */
    private function act(Request $request, callable $action): JsonResponse
    {
        if (!$this->isCsrfTokenValid('game', (string) $request->headers->get('X-CSRF-Token'))) {
            return $this->json(['error' => 'Jeton CSRF invalide.'], 403);
        }
        $user = $this->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'Connexion requise.'], 401);
        }

        $result = $action($user);
        if (!$result['ok']) {
            return $this->json(['error' => $result['error'] ?? 'Erreur.'], $result['status']);
        }

        return $this->json($this->wallet->profile($user));
    }
}
