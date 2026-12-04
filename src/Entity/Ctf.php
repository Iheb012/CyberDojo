<?php

namespace App\Entity;

use App\Enum\CtfDifficulte;
use App\Repository\CtfRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/** Une mission CTF : un ensemble ordonné de défis, publiée par un joueur ou un administrateur. */
#[ORM\Entity(repositoryClass: CtfRepository::class)]
#[ORM\Index(name: 'idx_ctf_publie_le', columns: ['publie_le'])]
class Ctf
{
    public const ICONES = ['reseau', 'crypto', 'serveur'];

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    private string $titre = '';

    #[ORM\Column(type: 'text')]
    private string $description = '';

    /** Clé d'une icône de la carte de mission (voir ctf/_icones.html.twig). */
    #[ORM\Column(length: 20, options: ['default' => 'reseau'])]
    private string $icone = 'reseau';

    /** Nombre minimum d'agents (1 = solo possible ; 2 = il faut une équipe d'au moins 2 membres). */
    #[ORM\Column(options: ['default' => 1])]
    private int $agentsMin = 1;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $createur = null;

    #[ORM\Column]
    private \DateTimeImmutable $publieLe;

    /** Fin de la mission (compte à rebours de l'arène) ; null = sans limite. */
    /** Début de la CTF ; null = elle commence dès sa publication. */
    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $debutLe = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $finLe = null;

    /** @var Collection<int, CtfDefi> */
    #[ORM\OneToMany(targetEntity: CtfDefi::class, mappedBy: 'ctf', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $defis;

    public function __construct()
    {
        $this->publieLe = new \DateTimeImmutable();
        $this->defis = new ArrayCollection();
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
        $this->titre = trim($titre);

        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = trim($description);

        return $this;
    }

    public function getIcone(): string
    {
        return $this->icone;
    }

    public function setIcone(string $icone): static
    {
        $this->icone = \in_array($icone, self::ICONES, true) ? $icone : 'reseau';

        return $this;
    }

    public function getAgentsMin(): int
    {
        return $this->agentsMin;
    }

    public function setAgentsMin(int $agentsMin): static
    {
        $this->agentsMin = max(1, $agentsMin);

        return $this;
    }

    public function getCreateur(): ?User
    {
        return $this->createur;
    }

    public function setCreateur(?User $createur): static
    {
        $this->createur = $createur;

        return $this;
    }

    public function getPublieLe(): \DateTimeImmutable
    {
        return $this->publieLe;
    }

    public function getDebutLe(): ?\DateTimeImmutable
    {
        return $this->debutLe;
    }

    public function setDebutLe(?\DateTimeImmutable $debutLe): static
    {
        $this->debutLe = $debutLe;

        return $this;
    }

    /** Moment où les flags peuvent être soumis. */
    public function debutEffectif(): \DateTimeImmutable
    {
        return $this->debutLe ?? $this->publieLe;
    }

    public function estCommence(?\DateTimeImmutable $now = null): bool
    {
        return $this->debutEffectif() <= ($now ?? new \DateTimeImmutable());
    }

    public function estTermine(?\DateTimeImmutable $now = null): bool
    {
        return null !== $this->finLe && $this->finLe <= ($now ?? new \DateTimeImmutable());
    }

    public function getFinLe(): ?\DateTimeImmutable
    {
        return $this->finLe;
    }

    public function setFinLe(?\DateTimeImmutable $finLe): static
    {
        $this->finLe = $finLe;

        return $this;
    }

    /** @return Collection<int, CtfDefi> */
    public function getDefis(): Collection
    {
        return $this->defis;
    }

    public function addDefi(CtfDefi $defi): static
    {
        if (!$this->defis->contains($defi)) {
            $defi->setPosition($this->defis->count() + 1);
            $this->defis->add($defi);
            $defi->setCtf($this);
        }

        return $this;
    }

    public function totalPoints(): int
    {
        return array_sum($this->defis->map(static fn (CtfDefi $d): int => $d->getPoints())->toArray());
    }

    public function difficulte(): CtfDifficulte
    {
        return CtfDifficulte::fromPoints($this->totalPoints());
    }

    public function estSolo(): bool
    {
        return 1 === $this->agentsMin;
    }
}
