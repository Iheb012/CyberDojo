<?php

namespace App\Entity;

use App\Repository\ProfilCtfRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Identité de joueur affichée sur « Mon bureau » : prénom, nom et avatar (préréglage ou photo). */
#[ORM\Entity(repositoryClass: ProfilCtfRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_profil_ctf_user', fields: ['user'])]
class ProfilCtf
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')]
    #[Assert\Length(max: 40)]
    private string $prenom = '';

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 40)]
    private string $nom = '';

    /** Identifiant d'un préréglage de AvatarCatalogue. */
    #[ORM\Column(length: 20, options: ['default' => 'cipher'])]
    private string $avatar = 'cipher';

    /** Nom du fichier de la photo importée (dans public/uploads/ctf-avatars), prioritaire sur le préréglage. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\Column]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getPrenom(): string
    {
        return $this->prenom;
    }

    public function setPrenom(?string $prenom): static
    {
        $this->prenom = trim((string) $prenom);

        return $this;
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

    public function getAvatar(): string
    {
        return $this->avatar;
    }

    public function setAvatar(string $avatar): static
    {
        $this->avatar = $avatar;

        return $this;
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function touch(): static
    {
        $this->updatedAt = new \DateTimeImmutable();

        return $this;
    }

    public function nomComplet(): string
    {
        return $this->prenom.' '.$this->nom;
    }
}
