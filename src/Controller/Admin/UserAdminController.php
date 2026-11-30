<?php

namespace App\Controller\Admin;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Accounts: list, edit points and coins, grant or remove admin, reset skins, delete. */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/utilisateurs')]
final class UserAdminController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'app_admin_users', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/users.html.twig', [
            'users' => $this->users->findBy([], ['id' => 'ASC']),
        ]);
    }

    #[Route('/{id<\d+>}/modifier', name: 'app_admin_user_update', methods: ['POST'])]
    public function update(User $user, Request $request): RedirectResponse
    {
        if ($this->invalidToken($user, $request)) {
            return $this->back();
        }

        $user->setPoints(max(0, $request->request->getInt('points', $user->getPoints())));
        $user->setCoins($request->request->getInt('coins', $user->getCoins()));
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Compte %s mis à jour.', $user->getEmail()));

        return $this->back();
    }

    #[Route('/{id<\d+>}/admin', name: 'app_admin_user_toggle_admin', methods: ['POST'])]
    public function toggleAdmin(User $user, Request $request): RedirectResponse
    {
        if ($this->invalidToken($user, $request)) {
            return $this->back();
        }
        if ($this->isSelf($user)) {
            $this->addFlash('error', 'Vous ne pouvez pas retirer votre propre rôle admin.');

            return $this->back();
        }

        $roles = $user->getRoles();
        if (\in_array('ROLE_ADMIN', $roles, true)) {
            $roles = array_values(array_diff($roles, ['ROLE_ADMIN']));
            $message = '%s n\'est plus administrateur.';
        } else {
            $roles[] = 'ROLE_ADMIN';
            $message = '%s est maintenant administrateur.';
        }
        $user->setRoles(array_values(array_unique($roles)));
        $this->entityManager->flush();

        $this->addFlash('success', sprintf($message, $user->getEmail()));

        return $this->back();
    }

    #[Route('/{id<\d+>}/skins/reinitialiser', name: 'app_admin_user_reset_skins', methods: ['POST'])]
    public function resetSkins(User $user, Request $request): RedirectResponse
    {
        if ($this->invalidToken($user, $request)) {
            return $this->back();
        }

        $user->resetSkins();
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Skins de %s réinitialisés.', $user->getEmail()));

        return $this->back();
    }

    #[Route('/{id<\d+>}/supprimer', name: 'app_admin_user_delete', methods: ['POST'])]
    public function delete(User $user, Request $request): RedirectResponse
    {
        if ($this->invalidToken($user, $request)) {
            return $this->back();
        }
        if ($this->isSelf($user)) {
            $this->addFlash('error', 'Vous ne pouvez pas supprimer votre propre compte.');

            return $this->back();
        }

        $email = $user->getEmail();
        // Submissions and badges are removed with the user (orphanRemoval);
        // unlocked hints are removed by the database (ON DELETE CASCADE).
        $this->entityManager->remove($user);
        $this->entityManager->flush();

        $this->addFlash('success', sprintf('Compte %s supprimé.', $email));

        return $this->back();
    }

    private function invalidToken(User $user, Request $request): bool
    {
        if ($this->isCsrfTokenValid('admin_user_'.$user->getId(), $request->request->getString('_token'))) {
            return false;
        }
        $this->addFlash('error', 'Jeton de sécurité invalide, réessayez.');

        return true;
    }

    private function isSelf(User $user): bool
    {
        $current = $this->getUser();

        return $current instanceof User && $current->getId() === $user->getId();
    }

    private function back(): RedirectResponse
    {
        return $this->redirectToRoute('app_admin_users');
    }
}
