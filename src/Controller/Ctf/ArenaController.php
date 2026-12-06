<?php

namespace App\Controller\Ctf;

use App\Entity\CtfParticipation;
use App\Entity\User;
use App\Enum\CtfCategorie;
use App\Repository\CtfParticipationRepository;
use App\Repository\CtfSoumissionRepository;
use App\Repository\ProfilCtfRepository;
use App\Service\Ctf\CtfProgression;
use App\Service\Ctf\ProfilCtfService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * L'arène d'une mission, uniquement sur les ordinateurs ctf-01 à ctf-04 de la salle CTF : le joueur
 * y accède avec le poste que « Mes missions → Entrer » lui a attribué, une fois la CTF commencée
 * (sinon un compte à rebours s'affiche) et jusqu'à sa fin (« Time is up »).
 */
#[IsGranted('ROLE_USER')]
final class ArenaController extends AbstractController
{
    #[Route('/ctf/poste/{n<[1-4]>}', name: 'app_ctf_poste', methods: ['GET'])]
    public function poste(
        int $n,
        #[CurrentUser] User $user,
        CtfParticipationRepository $participations,
        CtfSoumissionRepository $soumissions,
        ProfilCtfRepository $profils,
        ProfilCtfService $profilService,
        CtfProgression $progression,
    ): Response {
        $participation = $participations->enCoursSurPoste($user, $n);
        if (null === $participation) {
            return $this->render('ctf/poste_libre.html.twig', [
                'section' => '',
                'poste' => $n,
                'mes_postes' => $participations->postesDuJoueur($user),
            ]);
        }

        $ctf = $participation->getCtf() ?? throw $this->createNotFoundException();
        $now = new \DateTimeImmutable();
        if ($ctf->estTermine($now)) {
            return $this->render('ctf/temps_ecoule.html.twig', ['section' => '', 'ctf' => $ctf, 'poste' => $n]);
        }
        if (!$ctf->estCommence($now)) {
            return $this->render('ctf/attente.html.twig', [
                'section' => '',
                'ctf' => $ctf,
                'poste' => $n,
                'secondes' => max(1, $ctf->debutEffectif()->getTimestamp() - $now->getTimestamp()),
            ]);
        }

        return $this->arene($participation, $user, $n, $participations, $soumissions, $profils, $profilService, $progression);
    }

    private function arene(
        CtfParticipation $participation,
        User $user,
        int $poste,
        CtfParticipationRepository $participations,
        CtfSoumissionRepository $soumissions,
        ProfilCtfRepository $profils,
        ProfilCtfService $profilService,
        CtfProgression $progression,
    ): Response {
        $ctf = $participation->getCtf();
        $classement = $participations->classement($ctf);
        $rang = null;
        foreach ($classement as $i => $ligne) {
            if ($ligne->getUser() === $user) {
                $rang = $i + 1;
            }
        }

        $noms = [];
        foreach ($profils->findBy(['user' => array_map(static fn ($l) => $l->getUser(), $classement)]) as $p) {
            $noms[(int) $p->getUser()?->getId()] = $p->nomComplet();
        }

        return $this->render('ctf/arene.html.twig', [
            'profil' => $profilService->pour($user),
            'noms' => $noms,
            'section' => 'missions',
            'ctf' => $ctf,
            'poste' => $poste,
            'participation' => $participation,
            'resolus' => $soumissions->defisResolus($user, $ctf),
            'resolutions' => $soumissions->resolutionsParDefi($ctf),
            'classement' => $classement,
            'rang' => $rang,
            'moi' => $user,
            'categories' => CtfCategorie::cases(),
            'progression' => $progression->progressionParCategorie($user, $ctf),
        ]);
    }
}
