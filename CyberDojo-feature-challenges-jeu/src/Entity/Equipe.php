<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Equipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private string $nom = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column]
    private int $capacite = 6;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'equipesCreees')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $createur = null;

    #[ORM\ManyToOne(targetEntity: Ctf::class, inversedBy: 'equipes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ctf $ctf = null;

    /** @var Collection<int, User> */
    #[ORM\ManyToMany(targetEntity: User::class, inversedBy: 'equipes')]
    #[ORM\JoinTable(name: 'equipe_membre')]
    private Collection $membres;

    /** @var Collection<int, InvitationEquipe> */
    #[ORM\OneToMany(mappedBy: 'equipe', targetEntity: InvitationEquipe::class, cascade: ['persist', 'remove'])]
    private Collection $invitations;

    /** @var Collection<int, ParticipationCtf> */
    #[ORM\OneToMany(mappedBy: 'equipe', targetEntity: ParticipationCtf::class)]
    private Collection $participations;

    /** @var Collection<int, Certificat> */
    #[ORM\OneToMany(mappedBy: 'equipe', targetEntity: Certificat::class)]
    private Collection $certificats;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->membres = new ArrayCollection();
        $this->invitations = new ArrayCollection();
        $this->participations = new ArrayCollection();
        $this->certificats = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = $nom;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getCapacite(): int
    {
        return $this->capacite;
    }

    public function setCapacite(int $capacite): static
    {
        $this->capacite = $capacite;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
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

    public function getCtf(): ?Ctf
    {
        return $this->ctf;
    }

    public function setCtf(?Ctf $ctf): static
    {
        $this->ctf = $ctf;

        return $this;
    }

    /** @return Collection<int, User> */
    public function getMembres(): Collection
    {
        return $this->membres;
    }

    public function addMembre(User $membre): static
    {
        if (!$this->membres->contains($membre)) {
            $this->membres->add($membre);
        }

        return $this;
    }

    public function removeMembre(User $membre): static
    {
        $this->membres->removeElement($membre);

        return $this;
    }

    public function contient(User $user): bool
    {
        return $this->membres->contains($user);
    }

    public function getNombreMembres(): int
    {
        return $this->membres->count();
    }

    public function peutAccueillir(): bool
    {
        return $this->getNombreMembres() < $this->capacite;
    }

    public function estComplet(Ctf $ctf): bool
    {
        return $this->getNombreMembres() >= $ctf->getMinimumJoueurs();
    }

    /** @return Collection<int, InvitationEquipe> */
    public function getInvitations(): Collection
    {
        return $this->invitations;
    }

    /** @return Collection<int, ParticipationCtf> */
    public function getParticipations(): Collection
    {
        return $this->participations;
    }

    /** @return Collection<int, Certificat> */
    public function getCertificats(): Collection
    {
        return $this->certificats;
    }

    /** @return list<string> */
    public function getNomsMembres(): array
    {
        return $this->membres->map(static fn (User $user): string => $user->getPseudo())->toArray();
    }

    public function __toString(): string
    {
        return $this->nom;
    }
}
