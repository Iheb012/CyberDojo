<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity]
class Ctf
{
    public const MODE_SOLO = 'solo';
    public const MODE_EQUIPE = 'equipe';

    /** Icônes symboliques disponibles pour les missions prêtes à jouer. */
    public const ICONES = ['🛡️', '🎯', '💻', '🔐', '🕵️', '🧪', '🏆', '☠️', '📡', '🧩'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank]
    private string $titre = '';

    #[ORM\Column(length: 160, unique: true)]
    private string $slug = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(length: 10)]
    private string $icone = '🛡️';

    #[ORM\Column(length: 20)]
    private string $difficulte = 'moyen';

    #[ORM\Column(length: 10)]
    #[Assert\Choice(choices: [self::MODE_SOLO, self::MODE_EQUIPE])]
    private string $mode = self::MODE_SOLO;

    #[ORM\Column]
    private int $pointsRequis = 0;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateDebut = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $dateFin = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'ctfsCrees')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $createdBy = null;

    /** @var Collection<int, Challenge> */
    #[ORM\OneToMany(mappedBy: 'ctf', targetEntity: Challenge::class)]
    private Collection $challenges;

    /** @var Collection<int, ParticipationCtf> */
    #[ORM\OneToMany(mappedBy: 'ctf', targetEntity: ParticipationCtf::class, cascade: ['persist', 'remove'])]
    private Collection $participations;

    /** @var Collection<int, Equipe> */
    #[ORM\OneToMany(mappedBy: 'ctf', targetEntity: Equipe::class)]
    private Collection $equipes;

    /** @var Collection<int, Certificat> */
    #[ORM\OneToMany(mappedBy: 'ctf', targetEntity: Certificat::class)]
    private Collection $certificats;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->challenges = new ArrayCollection();
        $this->participations = new ArrayCollection();
        $this->equipes = new ArrayCollection();
        $this->certificats = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): static
    {
        $this->slug = $slug;

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getIcone(): string
    {
        return $this->icone;
    }

    public function setIcone(string $icone): static
    {
        $this->icone = $icone;

        return $this;
    }

    public function getDifficulte(): string
    {
        return $this->difficulte;
    }

    public function setDifficulte(string $difficulte): static
    {
        $this->difficulte = $difficulte;

        return $this;
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function setMode(string $mode): static
    {
        $this->mode = $mode;

        return $this;
    }

    public function estSolo(): bool
    {
        return $this->mode === self::MODE_SOLO;
    }

    public function estEquipe(): bool
    {
        return $this->mode === self::MODE_EQUIPE;
    }

    /** Une équipe doit comporter au moins 2 personnes. */
    public function getMinimumJoueurs(): int
    {
        return $this->estEquipe() ? 2 : 1;
    }

    public function getPointsRequis(): int
    {
        return $this->pointsRequis;
    }

    public function setPointsRequis(int $pointsRequis): static
    {
        $this->pointsRequis = $pointsRequis;

        return $this;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getDateDebut(): ?\DateTimeImmutable
    {
        return $this->dateDebut;
    }

    public function setDateDebut(?\DateTimeImmutable $dateDebut): static
    {
        $this->dateDebut = $dateDebut;

        return $this;
    }

    public function getDateFin(): ?\DateTimeImmutable
    {
        return $this->dateFin;
    }

    public function setDateFin(?\DateTimeImmutable $dateFin): static
    {
        $this->dateFin = $dateFin;

        return $this;
    }

    public function estOuvert(\DateTimeImmutable $maintenant): bool
    {
        if (!$this->actif) {
            return false;
        }
        if ($this->dateDebut !== null && $maintenant < $this->dateDebut) {
            return false;
        }

        return $this->dateFin === null || $maintenant <= $this->dateFin;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): static
    {
        $this->createdBy = $createdBy;

        return $this;
    }

    /** @return Collection<int, Challenge> */
    public function getChallenges(): Collection
    {
        return $this->challenges;
    }

    public function addChallenge(Challenge $challenge): static
    {
        if (!$this->challenges->contains($challenge)) {
            $this->challenges->add($challenge);
            $challenge->setCtf($this);
        }

        return $this;
    }

    /** @return Collection<int, ParticipationCtf> */
    public function getParticipations(): Collection
    {
        return $this->participations;
    }

    public function addParticipation(ParticipationCtf $participation): static
    {
        if (!$this->participations->contains($participation)) {
            $this->participations->add($participation);
            $participation->setCtf($this);
        }

        return $this;
    }

    /** @return Collection<int, Equipe> */
    public function getEquipes(): Collection
    {
        return $this->equipes;
    }

    /** @return Collection<int, Certificat> */
    public function getCertificats(): Collection
    {
        return $this->certificats;
    }

    public function getTotalPoints(): int
    {
        return array_sum(
            $this->challenges->map(static fn (Challenge $challenge): int => $challenge->getPoints())->toArray()
        );
    }

    public function __toString(): string
    {
        return $this->titre;
    }
}
