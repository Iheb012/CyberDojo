<?php

namespace App\Controller\Ctf;

use App\Entity\Ctf;
use App\Entity\User;
use App\Enum\CtfCategorie;
use App\Repository\CtfParticipationRepository;
use App\Repository\CtfRepository;
use App\Repository\CtfSoumissionRepository;
use App\Repository\ProfilCtfRepository;
use App\Service\Ctf\ProfilCtfService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** L'arène d'une mission : radar, défis, scoreboard. Lecture seule tant que le joueur n'est pas entré. */
#[IsGranted('ROLE_USER')]
final class ArenaController extends AbstractController
{
    /** Poste du jeu (ctf-01..04) : ouvre l'arène de la n-ième mission publiée, sinon la liste des missions. */
    #[Route('/ctf/poste/{n<[1-9]\d*>}', name: 'app_ctf_poste', methods: ['GET'])]
    public function poste(int $n, CtfRepository $ctfs): Response
    {
        $mission = $ctfs->findPubliees()[$n - 1] ?? null;

        return null === $mission
            ? $this->redirectToRoute('app_ctf_missions')
            : $this->redirectToRoute('app_ctf_arene', ['id' => $mission->getId()]);
    }

    #[Route('/ctf/arene/{id<\d+>}', name: 'app_ctf_arene', methods: ['GET'])]
    public function index(Ctf $ctf, #[CurrentUser] User $user, CtfParticipationRepository $participations, CtfSoumissionRepository $soumissions, ProfilCtfRepository $profils, ProfilCtfService $profilService): Response
    {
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
            'participation' => $participations->findOneFor($user, $ctf),
            'resolus' => $soumissions->defisResolus($user, $ctf),
            'resolutions' => $soumissions->resolutionsParDefi($ctf),
            'classement' => $classement,
            'rang' => $rang,
            'moi' => $user,
            'categories' => CtfCategorie::cases(),
        ]);
    }
}
