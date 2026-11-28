<?php

namespace App\Entity;

use App\Enum\StatutParticipation;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Participation d'un membre, d'une équipe ou d'un invité externe à une seule CTF.
 * Le token invité est propre à cette participation : il n'ouvre aucune autre mission.
 */
#[ORM\Entity]
class ParticipationCtf
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'string', enumType: StatutParticipation::class)]
    private StatutParticipation $statut;

    #[ORM\Column]
    private int $score = 0;

    #[ORM\Column]
    private \DateTimeImmutable $commenceLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $termineLe = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $emailInvite = null;

    #[ORM\Column(length: 64, nullable: true, unique: true)]
    private ?string $guestToken = null;

    #[ORM\Column(type: Types::JSON)]
    private array $challengesResolues = [];

    #[ORM\ManyToOne(targetEntity: Ctf::class, inversedBy: 'participations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ctf $ctf = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'participations')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Equipe::class, inversedBy: 'participations')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?Equipe $equipe = null;

    public function __construct()
    {
        $this->statut = StatutParticipation::EnCours;
        $this->commenceLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatut(): StatutParticipation
    {
        return $this->statut;
    }

    public function setStatut(StatutParticipation $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getScore(): int
    {
        return $this->score;
    }

    public function setScore(int $score): static
    {
        $this->score = $score;

        return $this;
    }

    public function getCommenceLe(): \DateTimeImmutable
    {
        return $this->commenceLe;
    }

    public function getTermineLe(): ?\DateTimeImmutable
    {
        return $this->termineLe;
    }

    public function getEmailInvite(): ?string
    {
        return $this->emailInvite;
    }

    public function setEmailInvite(?string $emailInvite): static
    {
        $this->emailInvite = $emailInvite === null ? null : mb_strtolower(trim($emailInvite));

        return $this;
    }

    public function getGuestToken(): ?string
    {
        return $this->guestToken;
    }

    public function setGuestToken(?string $guestToken): static
    {
        $this->guestToken = $guestToken;

        return $this;
    }

    /** @return list<int> */
    public function getChallengesResolues(): array
    {
        return $this->challengesResolues;
    }

    /** @param list<int> $ids */
    public function setChallengesResolues(array $ids): static
    {
        $this->challengesResolues = array_values(array_unique(array_map('intval', $ids)));

        return $this;
    }

    public function marquerResolue(Challenge $challenge): static
    {
        $ids = $this->challengesResolues;
        $ids[] = $challenge->getId();

        return $this->setChallengesResolues($ids);
    }

    public function aResolu(Challenge $challenge): bool
    {
        return in_array($challenge->getId(), $this->challengesResolues, true);
    }

    public function terminer(int $score): static
    {
        $this->statut = StatutParticipation::Terminee;
        $this->score = $score;
        $this->termineLe ??= new \DateTimeImmutable();

        return $this;
    }

    public function getCtf(): ?Ctf
    {
        return $this->ctf;
    }

    public function setCtf(?Ctf $ctf): static
    {
        $this->ctf = $ctf;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getEquipe(): ?Equipe
    {
        return $this->equipe;
    }

    public function setEquipe(?Equipe $equipe): static
    {
        $this->equipe = $equipe;

        return $this;
    }

    public function estInvite(): bool
    {
        return $this->user === null && $this->guestToken !== null;
    }

    public function getNomParticipant(): string
    {
        if ($this->equipe !== null) {
            return $this->equipe->getNom();
        }
        if ($this->user !== null) {
            return $this->user->getPseudo();
        }

        return $this->emailInvite ?? 'Invité';
    }
}
