<?php

namespace App\Controller\Ctf;

use App\Repository\CtfSoumissionRepository;
use App\Repository\ProfilCtfRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** « Tableau des scores » de la salle CTF : les 6 meilleurs joueurs du mois. */
#[IsGranted('ROLE_USER')]
final class ScoresController extends AbstractController
{
    #[Route('/ctf/scores', name: 'app_ctf_scores', methods: ['GET'])]
    public function index(CtfSoumissionRepository $soumissions, ProfilCtfRepository $profils): Response
    {
        $debut = new \DateTimeImmutable('first day of this month midnight');
        $top = $soumissions->classementDepuis($debut, 6);

        $noms = [];
        if ([] !== $top) {
            foreach ($profils->findBy(['user' => array_map(static fn (array $l) => $l['user'], $top)]) as $profil) {
                $noms[(int) $profil->getUser()?->getId()] = $profil->nomComplet();
            }
        }
        foreach ($top as &$ligne) {
            $id = (int) $ligne['user']->getId();
            $ligne['nom'] = $noms[$id] ?? (strstr((string) $ligne['user']->getEmail(), '@', true) ?: 'Joueur');
        }

        return $this->render('ctf/scores.html.twig', ['section' => '', 'top' => $top, 'debut' => $debut]);
    }
}
