<?php

namespace App\Service\Ctf;

use App\Entity\Equipe;
use App\Entity\EquipeMembre;
use App\Entity\User;
use App\Enum\EquipeRole;
use App\Exception\CtfException;
use App\Repository\EquipeMembreRepository;
use App\Repository\EquipeRepository;
use Doctrine\ORM\EntityManagerInterface;

/** Règles des équipes : une seule équipe active par joueur, capacité limitée, un capitaine. */
final class EquipeService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // sans I, O, 0, 1 : lisible à voix haute

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EquipeRepository $equipes,
        private readonly EquipeMembreRepository $membres,
    ) {
    }

    public function equipeDe(User $user): ?Equipe
    {
        return $this->membres->findActif($user)?->getEquipe();
    }

    /** Persiste une équipe déjà validée (formulaire) et en nomme le joueur capitaine. */
    public function creer(User $user, Equipe $equipe): Equipe
    {
        $this->exigerSansEquipe($user);

        $equipe->setCodeInvitation($this->genererCode());
        $equipe->addMembre((new EquipeMembre())->setUser($user)->setRole(EquipeRole::Capitaine));

        $this->entityManager->persist($equipe);
        $this->entityManager->flush();

        return $equipe;
    }

    public function rejoindre(User $user, Equipe $equipe): void
    {
        $this->exigerSansEquipe($user);
        if ($equipe->estPleine()) {
            throw new CtfException('Cette équipe est complète.', 409);
        }
        if (0 === $equipe->nombreMembres()) {
            throw new CtfException('Cette équipe n’existe plus.', 404);
        }

        $equipe->addMembre((new EquipeMembre())->setUser($user));
        $this->entityManager->flush();
    }

    public function rejoindreParCode(User $user, string $code): Equipe
    {
        $equipe = $this->equipes->findOneByCode($code);
        if (null === $equipe) {
            throw new CtfException('Code d’invitation inconnu.', 404);
        }
        $this->rejoindre($user, $equipe);

        return $equipe;
    }

    /** Si le capitaine part, le membre le plus ancien devient capitaine. Une équipe vide n'est plus proposée. */
    public function quitter(User $user): void
    {
        $membre = $this->membres->findActif($user) ?? throw new CtfException('Vous n’êtes dans aucune équipe.', 409);
        $equipe = $membre->getEquipe();
        $etaitCapitaine = EquipeRole::Capitaine === $membre->getRole();

        $membre->quitter();
        if ($etaitCapitaine && null !== $equipe) {
            $membre->setRole(EquipeRole::Membre);
            $suivant = $equipe->membresActifs()[0] ?? null;
            $suivant?->setRole(EquipeRole::Capitaine);
        }
        $this->entityManager->flush();
    }

    public function regenererCode(User $user, Equipe $equipe): string
    {
        if (EquipeRole::Capitaine !== $equipe->membreActif($user)?->getRole()) {
            throw new CtfException('Seul le capitaine peut changer le code d’invitation.', 403);
        }
        $equipe->setCodeInvitation($this->genererCode());
        $this->entityManager->flush();

        return $equipe->getCodeInvitation();
    }

    private function exigerSansEquipe(User $user): void
    {
        if (null !== $this->membres->findActif($user)) {
            throw new CtfException('Quittez votre équipe actuelle avant d’en rejoindre une autre.', 409);
        }
    }

    private function genererCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; ++$i) {
                $code .= self::ALPHABET[random_int(0, \strlen(self::ALPHABET) - 1)];
            }
        } while (null !== $this->equipes->findOneByCode($code));

        return $code;
    }
}
