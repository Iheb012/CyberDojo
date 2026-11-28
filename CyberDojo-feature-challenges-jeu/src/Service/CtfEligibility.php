<?php

namespace App\Service;

use App\Entity\User;
use App\Repository\CertificatRepository;
use App\Repository\ChallengeRepository;
use App\Repository\CoursRepository;
use App\Repository\SoumissionRepository;

/**
 * Règle métier : seules les personnes ayant terminé TOUS les cours publiés,
 * TOUS les challenges actifs et obtenu leurs certificats peuvent construire une CTF.
 */
final class CtfEligibility
{
    public function __construct(
        private readonly CoursRepository $cours,
        private readonly ChallengeRepository $challenges,
        private readonly CertificatRepository $certificats,
        private readonly SoumissionRepository $soumissions,
    ) {
    }

    public function peutCreer(User $user): bool
    {
        return $this->raisonsManquantes($user) === [];
    }

    /** @return list<string> */
    public function raisonsManquantes(User $user): array
    {
        $raisons = [];
        $cours = $this->cours->findPublies();
        $challenges = $this->challenges->findActifs();

        if ($cours === []) {
            $raisons[] = 'Aucun cours publié n\'est disponible.';
        }
        if ($challenges === []) {
            $raisons[] = 'Aucun challenge actif n\'est disponible.';
        }

        foreach ($cours as $coursItem) {
            if ($this->certificats->findForCours($user, $coursItem) === null) {
                $raisons[] = sprintf('Certificat manquant pour le cours « %s ».', $coursItem->getTitre());
            }
        }

        foreach ($challenges as $challenge) {
            if (!$this->soumissions->aResolu($user, $challenge)) {
                $raisons[] = sprintf('Challenge non résolu : « %s ».', $challenge->getTitre());
            }
        }

        return $raisons;
    }

    /** @return array{total: int, terminees: int, pourcentage: int} */
    public function progression(User $user): array
    {
        $cours = $this->cours->findPublies();
        $challenges = $this->challenges->findActifs();
        $total = count($cours) + count($challenges);

        if ($total === 0) {
            return ['total' => 0, 'terminees' => 0, 'pourcentage' => 0];
        }

        $terminees = 0;
        foreach ($cours as $coursItem) {
            if ($this->certificats->findForCours($user, $coursItem) !== null) {
                ++$terminees;
            }
        }
        foreach ($challenges as $challenge) {
            if ($this->soumissions->aResolu($user, $challenge)) {
                ++$terminees;
            }
        }

        return [
            'total' => $total,
            'terminees' => $terminees,
            'pourcentage' => (int) round($terminees / $total * 100),
        ];
    }
}
