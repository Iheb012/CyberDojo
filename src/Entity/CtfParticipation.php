<?php

namespace App\Entity;

use App\Enum\CtfStatut;
use App\Repository\CtfParticipationRepository;
use Doctrine\ORM\Mapping as ORM;

/** La progression d'un joueur sur une mission : une ligne par joueur et par mission. */
#[ORM\Entity(repositoryClass: CtfParticipationRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_participation_user_ctf', fields: ['user', 'ctf'])]
class CtfParticipation
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ctf $ctf = null;

    #[ORM\Column(length: 20, enumType: CtfStatut::class)]
    private CtfStatut $statut = CtfStatut::EnCours;

    #[ORM\Column]
    private \DateTimeImmutable $debuteLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $termineLe = null;

    /** Classement obtenu en terminant la mission (1 = premier à la terminer). */
    #[ORM\Column(nullable: true)]
    private ?int $rang = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $points = 0;

    /** Ordinateur de la salle CTF (1 à 4) attribué au joueur pour cette mission. */
    #[ORM\Column(type: 'smallint', nullable: true)]
    private ?int $poste = null;

    public function __construct(User $user, Ctf $ctf)
    {
        $this->user = $user;
        $this->ctf = $ctf;
        $this->debuteLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getCtf(): ?Ctf
    {
        return $this->ctf;
    }

    public function getStatut(): CtfStatut
    {
        return $this->statut;
    }

    public function getDebuteLe(): \DateTimeImmutable
    {
        return $this->debuteLe;
    }

    public function getTermineLe(): ?\DateTimeImmutable
    {
        return $this->termineLe;
    }

    public function getRang(): ?int
    {
        return $this->rang;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function getPoste(): ?int
    {
        return $this->poste;
    }

    public function setPoste(?int $poste): static
    {
        $this->poste = $poste;

        return $this;
    }

    public function ajouterPoints(int $points): static
    {
        $this->points += $points;

        return $this;
    }

    public function terminer(int $rang): static
    {
        $this->statut = CtfStatut::Termine;
        $this->poste = null; // le poste est libéré pour un autre joueur
        $this->termineLe = new \DateTimeImmutable();
        $this->rang = $rang;

        return $this;
    }

    /** Durée de la mission en secondes, si elle est terminée. */
    public function dureeSecondes(): ?int
    {
        return null === $this->termineLe ? null : $this->termineLe->getTimestamp() - $this->debuteLe->getTimestamp();
    }
}
