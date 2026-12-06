<?php

namespace App\Entity;

use App\Enum\EquipeRole;
use App\Repository\EquipeMembreRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Appartenance d'un joueur à une équipe. Quitter une équipe renseigne quitteLe au lieu de
 * supprimer la ligne : on conserve ainsi l'historique affiché dans « Équipes rejointes ».
 */
#[ORM\Entity(repositoryClass: EquipeMembreRepository::class)]
#[ORM\Index(name: 'idx_equipe_membre_actif', columns: ['user_id', 'quitte_le'])]
class EquipeMembre
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'membres')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Equipe $equipe = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 20, enumType: EquipeRole::class)]
    private EquipeRole $role = EquipeRole::Membre;

    #[ORM\Column]
    private \DateTimeImmutable $rejointLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $quitteLe = null;

    public function __construct()
    {
        $this->rejointLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getRole(): EquipeRole
    {
        return $this->role;
    }

    public function setRole(EquipeRole $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getRejointLe(): \DateTimeImmutable
    {
        return $this->rejointLe;
    }

    public function getQuitteLe(): ?\DateTimeImmutable
    {
        return $this->quitteLe;
    }

    public function quitter(): static
    {
        $this->quitteLe = new \DateTimeImmutable();

        return $this;
    }

    public function isActif(): bool
    {
        return null === $this->quitteLe;
    }
}
