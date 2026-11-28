<?php

namespace App\Entity;

use App\Enum\StatutSession;
use Doctrine\ORM\Mapping as ORM;

/** Réservation d'un lab par un agent, éventuellement dans le cadre d'une CTF. */
#[ORM\Entity]
class LabSession
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Lab::class, inversedBy: 'sessions')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Lab $lab = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'sessionsLab')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne(targetEntity: Ctf::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Ctf $ctf = null;

    #[ORM\Column(length: 255, enumType: StatutSession::class)]
    private StatutSession $statut = StatutSession::EnAttente;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $debut = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $fin = null;

    /** Note finale comprise entre 0 et 1, attribuée uniquement après la fin de la session. */
    #[ORM\Column(nullable: true)]
    private ?float $note = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getLab(): ?Lab
    {
        return $this->lab;
    }

    public function setLab(?Lab $lab): static
    {
        $this->lab = $lab;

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

    public function getCtf(): ?Ctf
    {
        return $this->ctf;
    }

    public function setCtf(?Ctf $ctf): static
    {
        $this->ctf = $ctf;

        return $this;
    }

    public function getStatut(): StatutSession
    {
        return $this->statut;
    }

    public function setStatut(StatutSession $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDebut(): ?\DateTimeImmutable
    {
        return $this->debut;
    }

    public function getFin(): ?\DateTimeImmutable
    {
        return $this->fin;
    }

    public function getNote(): ?float
    {
        return $this->note;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Confirme la réservation si le lab peut accueillir une session supplémentaire. */
    public function confirmer(): static
    {
        if ($this->lab === null || !$this->lab->peutConfirmer()) {
            throw new \LogicException('Capacité du lab atteinte : session impossible.');
        }

        $this->statut = StatutSession::Confirmee;
        $this->debut ??= new \DateTimeImmutable();

        return $this;
    }

    public function terminer(?float $note = null): static
    {
        $this->fin = new \DateTimeImmutable();
        $this->statut = StatutSession::Terminee;
        if ($note !== null) {
            $this->noter($note);
        }

        return $this;
    }

    /** La note n'est autorisée qu'après la fin de la session et doit être comprise entre 0 et 1. */
    public function noter(?float $note): static
    {
        if ($note !== null && ($note < 0 || $note > 1)) {
            throw new \InvalidArgumentException('La note d\'une session doit être comprise entre 0 et 1.');
        }
        if (($note !== null || $this->note !== null) && ($this->statut !== StatutSession::Terminee || $this->fin === null)) {
            throw new \LogicException('Une session ne peut être notée qu\'après sa fin.');
        }

        $this->note = $note;

        return $this;
    }
}
