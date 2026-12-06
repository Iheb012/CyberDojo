<?php

namespace App\Service\Ctf;

use App\Entity\CtfParticipation;
use App\Exception\CtfException;
use App\Repository\CtfParticipationRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Les 4 ordinateurs de la salle CTF (ctf-01 à ctf-04). Entrer dans une mission attribue au joueur
 * le premier poste libre ; l'arène ne s'ouvre que sur ce poste. Un poste est libéré quand la
 * mission est terminée par le joueur ou que la CTF est expirée.
 */
final class PosteService
{
    public const POSTES = [1, 2, 3, 4];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CtfParticipationRepository $participations,
    ) {
    }

    /** Attribue le premier poste libre ; la participation doit déjà être persistée ou persistable. */
    public function attribuer(CtfParticipation $participation): int
    {
        for ($essai = 0; $essai < 3; ++$essai) {
            $occupes = $this->participations->postesOccupes();
            $libre = null;
            foreach (self::POSTES as $poste) {
                if (!isset($occupes[$poste])) {
                    $libre = $poste;
                    break;
                }
            }
            if (null === $libre) {
                throw new CtfException('Les 4 postes de la salle sont occupés. Réessayez dans un moment.', 409);
            }

            $participation->setPoste($libre);
            $this->entityManager->persist($participation);
            $this->entityManager->flush();

            // Deux joueurs ont pu choisir le même poste en même temps : le plus ancien le garde.
            if ($this->participations->premierOccupant($libre) === $participation->getId()) {
                return $libre;
            }
            $participation->setPoste(null);
            $this->entityManager->flush();
        }

        throw new CtfException('Les postes sont très demandés, réessayez.', 409);
    }

    /** @return list<int> postes libres */
    public function libres(): array
    {
        $occupes = $this->participations->postesOccupes();

        return array_values(array_filter(self::POSTES, static fn (int $p): bool => !isset($occupes[$p])));
    }
}
