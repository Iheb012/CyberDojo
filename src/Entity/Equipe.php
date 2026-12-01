<?php

namespace App\Entity;

use App\Enum\EquipeRole;
use App\Repository\EquipeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

/** Une équipe de joueurs (« Mon équipe »). Le code d'invitation permet de la rejoindre sans validation. */
#[ORM\Entity(repositoryClass: EquipeRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_equipe_nom', fields: ['nom'])]
#[ORM\UniqueConstraint(name: 'uniq_equipe_code', fields: ['codeInvitation'])]
#[UniqueEntity(fields: ['nom'], message: 'Ce nom d’équipe est déjà pris.')]
class Equipe
{
    public const CAPACITE_PAR_DEFAUT = 6;

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 24)]
    #[Assert\NotBlank(message: 'Donnez un nom à votre équipe.')]
    #[Assert\Length(min: 3, max: 24, minMessage: 'Au moins {{ limit }} caractères.', maxMessage: 'Au plus {{ limit }} caractères.')]
    #[Assert\Regex('/^[\p{L}\p{N} _\-]+$/u', message: 'Lettres, chiffres, espaces, tirets et underscores uniquement.')]
    private string $nom = '';

    #[ORM\Column(length: 12)]
    private string $codeInvitation = '';

    #[ORM\Column(options: ['default' => self::CAPACITE_PAR_DEFAUT])]
    private int $capacite = self::CAPACITE_PAR_DEFAUT;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, EquipeMembre> */
    #[ORM\OneToMany(targetEntity: EquipeMembre::class, mappedBy: 'equipe', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['rejointLe' => 'ASC'])]
    private Collection $membres;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->membres = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(?string $nom): static
    {
        $this->nom = trim((string) $nom);

        return $this;
    }

    public function getCodeInvitation(): string
    {
        return $this->codeInvitation;
    }

    public function setCodeInvitation(string $codeInvitation): static
    {
        $this->codeInvitation = $codeInvitation;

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

    /** @return Collection<int, EquipeMembre> */
    public function getMembres(): Collection
    {
        return $this->membres;
    }

    public function addMembre(EquipeMembre $membre): static
    {
        if (!$this->membres->contains($membre)) {
            $this->membres->add($membre);
            $membre->setEquipe($this);
        }

        return $this;
    }

    /** @return list<EquipeMembre> Membres qui n'ont pas quitté l'équipe, du plus ancien au plus récent. */
    public function membresActifs(): array
    {
        return array_values($this->membres->filter(static fn (EquipeMembre $m): bool => $m->isActif())->toArray());
    }

    public function nombreMembres(): int
    {
        return \count($this->membresActifs());
    }

    public function estPleine(): bool
    {
        return $this->nombreMembres() >= $this->capacite;
    }

    public function membreActif(User $user): ?EquipeMembre
    {
        foreach ($this->membresActifs() as $membre) {
            if ($membre->getUser() === $user) {
                return $membre;
            }
        }

        return null;
    }

    public function capitaine(): ?EquipeMembre
    {
        foreach ($this->membresActifs() as $membre) {
            if (EquipeRole::Capitaine === $membre->getRole()) {
                return $membre;
            }
        }

        return null;
    }
}
