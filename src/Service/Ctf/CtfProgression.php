<?php

namespace App\Service\Ctf;

use App\Entity\Ctf;
use App\Entity\CtfDefi;
use App\Entity\CtfParticipation;
use App\Entity\CtfSoumission;
use App\Entity\User;
use App\Enum\CtfCategorie;
use App\Enum\CtfStatut;
use App\Exception\CtfException;
use App\Repository\CtfParticipationRepository;
use App\Repository\CtfSoumissionRepository;
use App\Service\FlagChecker;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Cycle de vie d'une mission pour un joueur : démarrer, soumettre des flags, terminer. */
final class CtfProgression
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly FlagChecker $flagChecker,
        private readonly CtfParticipationRepository $participations,
        private readonly CtfSoumissionRepository $soumissions,
        private readonly EquipeService $equipes,
        private readonly PosteService $postes,
    ) {
    }

    /**
     * Le joueur entre dans la mission (idempotent) et reçoit un poste de la salle (1 à 4).
     * Une mission « en équipe » exige assez d'agents.
     */
    public function demarrer(User $user, Ctf $ctf): CtfParticipation
    {
        if ($ctf->estTermine()) {
            throw new CtfException('Cette mission est terminée.', 409);
        }
        $existante = $this->participations->findOneFor($user, $ctf);
        if (null !== $existante) {
            if (CtfStatut::EnCours === $existante->getStatut() && null === $existante->getPoste()) {
                $this->postes->attribuer($existante);
            }

            return $existante;
        }
        if ($ctf->getDefis()->isEmpty()) {
            throw new CtfException('Cette mission ne contient aucun défi.', 409);
        }
        $this->exigerAgents($user, $ctf);

        $participation = new CtfParticipation($user, $ctf);
        $this->postes->attribuer($participation); // persiste et enregistre

        return $participation;
    }

    /**
     * Avancement de l'équipe du joueur (ou du joueur seul) par catégorie de la mission.
     *
     * @return list<array{cat: string, label: string, resolus: int, total: int, pct: int}>
     */
    public function progressionParCategorie(User $user, Ctf $ctf): array
    {
        $equipe = $this->equipes->equipeDe($user);
        $joueurs = [$user];
        if (null !== $equipe) {
            $joueurs = array_values(array_filter(array_map(static fn ($m) => $m->getUser(), $equipe->membresActifs())));
        }
        $resolus = $this->soumissions->defisResolusPar($joueurs, $ctf);

        $parCat = [];
        foreach (CtfCategorie::cases() as $cat) {
            $parCat[$cat->value] = ['cat' => $cat->value, 'label' => $cat->label(), 'resolus' => 0, 'total' => 0, 'pct' => 0];
        }
        foreach ($ctf->getDefis() as $defi) {
            $cat = $defi->getCategorie();
            ++$parCat[$cat->value]['total'];
            if (isset($resolus[$defi->getId()])) {
                ++$parCat[$cat->value]['resolus'];
            }
        }
        foreach ($parCat as &$ligne) {
            $ligne['pct'] = $ligne['total'] > 0 ? (int) round($ligne['resolus'] / $ligne['total'] * 100) : 0;
        }

        return array_values($parCat);
    }

    /**
     * Vérifie un flag. Les points ne sont versés qu'une fois par défi et par joueur.
     *
     * @return array{correct: bool, message: string, points: int, total: int, termine: bool, rang: int|null}
     */
    public function soumettre(User $user, CtfDefi $defi, string $flag): array
    {
        $ctf = $defi->getCtf() ?? throw new CtfException('Défi introuvable.', 404);
        $participation = $this->participations->findOneFor($user, $ctf)
            ?? throw new CtfException('Entrez dans la mission avant de soumettre un flag.', 403);

        if (!$ctf->estCommence()) {
            throw new CtfException('La mission n’a pas encore commencé.', 409);
        }
        if ($ctf->estTermine()) {
            throw new CtfException('Time is up : cette mission est terminée.', 409);
        }
        $correct = $this->flagChecker->matches($defi->getFlagHash(), $flag);

        return $this->entityManager->wrapInTransaction(function () use ($user, $defi, $ctf, $participation, $correct): array {
            // Verrou sur la participation : deux envois simultanés ne doivent pas verser deux fois les points.
            $this->entityManager->refresh($participation, LockMode::PESSIMISTIC_WRITE);

            if (CtfStatut::Termine === $participation->getStatut()) {
                throw new CtfException('Mission déjà terminée.', 409);
            }
            if ($this->soumissions->estResolu($user, $defi)) {
                throw new CtfException('Vous avez déjà résolu ce défi.', 409);
            }

            $this->entityManager->persist(new CtfSoumission($user, $defi, $correct));
            if (!$correct) {
                $this->entityManager->flush();

                return ['correct' => false, 'message' => 'Flag incorrect.', 'points' => 0, 'total' => $participation->getPoints(), 'termine' => false, 'rang' => null];
            }

            $participation->ajouterPoints($defi->getPoints());
            $user->setPoints($user->getPoints() + $defi->getPoints());
            $this->entityManager->flush(); // la résolution devient visible pour le calcul ci-dessous

            $termine = $this->toutResolu($user, $ctf);
            if ($termine) {
                $participation->terminer($this->participations->nombreTerminesAvant($ctf) + 1);
                $this->entityManager->flush();
            }

            return [
                'correct' => true,
                'message' => $termine ? 'Mission terminée, bravo !' : 'Flag validé.',
                'points' => $defi->getPoints(),
                'total' => $participation->getPoints(),
                'termine' => $termine,
                'rang' => $participation->getRang(),
                'progression' => $this->progressionParCategorie($user, $ctf),
            ];
        });
    }

    public function statut(User $user, Ctf $ctf): CtfStatut
    {
        return $this->participations->findOneFor($user, $ctf)?->getStatut() ?? CtfStatut::Disponible;
    }

    private function toutResolu(User $user, Ctf $ctf): bool
    {
        return \count($this->soumissions->defisResolus($user, $ctf)) >= $ctf->getDefis()->count();
    }

    private function exigerAgents(User $user, Ctf $ctf): void
    {
        if ($ctf->getAgentsMin() <= 1) {
            return;
        }
        $equipe = $this->equipes->equipeDe($user);
        if (null === $equipe || $equipe->nombreMembres() < $ctf->getAgentsMin()) {
            throw new CtfException(\sprintf('Cette mission demande une équipe d’au moins %d agents.', $ctf->getAgentsMin()), 403);
        }
    }
}
