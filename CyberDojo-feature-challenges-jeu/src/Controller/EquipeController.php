<?php

namespace App\Controller;

use App\Entity\Equipe;
use App\Entity\ParticipationCtf;
use App\Entity\User;
use App\Enum\StatutParticipation;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Espace personnel des équipes : lecture pour les membres, gestion pour le capitaine. */
final class EquipeController extends AbstractController
{
    public function __construct(private readonly CsrfTokenManagerInterface $csrf)
    {
    }

    #[Route('/equipes', name: 'app_equipes')]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $equipesVues = [];
        $equipes = [];
        foreach ([$user->getEquipes(), $user->getEquipesCreees()] as $collection) {
            foreach ($collection as $equipe) {
                $id = $equipe->getId();
                if ($id === null || isset($equipesVues[$id])) {
                    continue;
                }
                $equipesVues[$id] = true;
                $equipes[] = $this->presenter($equipe, $user);
            }
        }

        $gagnees = count(array_filter($equipes, static fn (array $item): bool => $item['statut'] === StatutParticipation::Terminee));
        $enCours = count(array_filter($equipes, static fn (array $item): bool => $item['statut'] === StatutParticipation::EnCours));

        return $this->render('equipe/index.html.twig', [
            'equipes' => $equipes,
            'gagnees' => $gagnees,
            'enCours' => $enCours,
            'pasGagnees' => count($equipes) - $gagnees - $enCours,
        ]);
    }

    /** @return array<string, mixed> */
    private function presenter(Equipe $equipe, User $user): array
    {
        $ctf = $equipe->getCtf();
        $capitaine = $equipe->getCreateur();

        $participation = null;
        if ($ctf !== null) {
            foreach ($equipe->getParticipations() as $candidate) {
                if ($candidate->getCtf() === $ctf) {
                    $participation = $candidate;
                    break;
                }
            }
        }
        /** @var ParticipationCtf|null $participation */
        $statut = $participation?->getStatut();

        $membres = [];
        if ($capitaine !== null && !$equipe->contient($capitaine)) {
            $membres[] = ['user' => $capitaine, 'estCapitaine' => true];
        }
        foreach ($equipe->getMembres() as $membre) {
            $membres[] = [
                'user' => $membre,
                'estCapitaine' => $membre === $capitaine,
            ];
        }

        $estCapitaine = $capitaine === $user;
        $invitations = [];
        if ($estCapitaine) {
            foreach ($equipe->getInvitations() as $invitation) {
                $id = $invitation->getId();
                $invitations[] = [
                    'invitation' => $invitation,
                    'renvoyer' => $id !== null ? $this->jeton('ctf-invitation-renvoyer-'.$id) : '',
                    'revoquer' => $id !== null ? $this->jeton('ctf-invitation-revoquer-'.$id) : '',
                ];
            }
        }

        return [
            'equipe' => $equipe,
            'ctf' => $ctf,
            'estCapitaine' => $estCapitaine,
            'capitaine' => $capitaine,
            'membres' => $membres,
            'participation' => $participation,
            'statut' => $statut,
            'statutLibelle' => match ($statut) {
                StatutParticipation::Terminee => 'Gagnée',
                StatutParticipation::EnCours => 'En cours',
                StatutParticipation::Abandonnee, null => 'Pas gagnée',
            },
            'statutClasse' => match ($statut) {
                StatutParticipation::Terminee => 'cd-statut-gagnee',
                StatutParticipation::EnCours => 'cd-statut-encours',
                StatutParticipation::Abandonnee, null => 'cd-statut-nongagnee',
            },
            'invitations' => $invitations,
        ];
    }

    private function jeton(string $id): string
    {
        return $this->csrf->getToken($id)->getValue();
    }
}
