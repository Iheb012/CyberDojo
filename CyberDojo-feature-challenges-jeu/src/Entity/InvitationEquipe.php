<?php

namespace App\Entity;

use App\Enum\StatutInvitation;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class InvitationEquipe
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    private string $email = '';

    #[ORM\Column(length: 64, unique: true)]
    private string $token = '';

    #[ORM\Column(type: 'string', enumType: StatutInvitation::class)]
    private StatutInvitation $statut;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    private \DateTimeImmutable $expireLe;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $accepteLe = null;

    #[ORM\Column(length: 180, nullable: true)]
    private ?string $emailAccepte = null;

    /** Envoyée, échec ou indisponible : trace de la dernière tentative d'envoi. */
    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    private ?string $statutEnvoi = null;

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $dernierErreur = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $envoyeLe = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $tentativesEnvoi = 0;

    #[ORM\ManyToOne(targetEntity: Equipe::class, inversedBy: 'invitations')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Equipe $equipe = null;

    #[ORM\ManyToOne(targetEntity: Ctf::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ctf $ctf = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'invitationsEnvoyees')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $invitedBy = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->expireLe = $this->createdAt->modify('+7 days');
        $this->statut = StatutInvitation::EnAttente;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = mb_strtolower(trim($email));

        return $this;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function setToken(string $token): static
    {
        $this->token = $token;

        return $this;
    }

    public function getStatut(): StatutInvitation
    {
        return $this->statut;
    }

    public function setStatut(StatutInvitation $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Délai lisible affiché dans l'e-mail et sur la page d'invitation. */
    public function getDelaiExpiration(): string
    {
        $jours = (int) $this->createdAt->diff($this->expireLe)->days;

        return $jours === 1 ? '1 jour' : $jours.' jours';
    }

    public function getExpireLe(): \DateTimeImmutable
    {
        return $this->expireLe;
    }

    public function setExpireLe(\DateTimeImmutable $expireLe): static
    {
        $this->expireLe = $expireLe;

        return $this;
    }

    public function getAccepteLe(): ?\DateTimeImmutable
    {
        return $this->accepteLe;
    }

    public function getEmailAccepte(): ?string
    {
        return $this->emailAccepte;
    }

    public function getStatutEnvoi(): ?string
    {
        return $this->statutEnvoi;
    }

    public function setStatutEnvoi(?string $statutEnvoi): static
    {
        $this->statutEnvoi = $statutEnvoi;

        return $this;
    }

    public function getDernierErreur(): ?string
    {
        return $this->dernierErreur;
    }

    public function setDernierErreur(?string $dernierErreur): static
    {
        $this->dernierErreur = $dernierErreur === null ? null : mb_substr($dernierErreur, 0, 2000);

        return $this;
    }

    public function getEnvoyeLe(): ?\DateTimeImmutable
    {
        return $this->envoyeLe;
    }

    public function setEnvoyeLe(?\DateTimeImmutable $envoyeLe): static
    {
        $this->envoyeLe = $envoyeLe;

        return $this;
    }

    public function getTentativesEnvoi(): int
    {
        return $this->tentativesEnvoi;
    }

    public function incrementerTentatives(): static
    {
        ++$this->tentativesEnvoi;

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

    public function getCtf(): ?Ctf
    {
        return $this->ctf;
    }

    public function setCtf(?Ctf $ctf): static
    {
        $this->ctf = $ctf;

        return $this;
    }

    public function getInvitedBy(): ?User
    {
        return $this->invitedBy;
    }

    public function setInvitedBy(?User $invitedBy): static
    {
        $this->invitedBy = $invitedBy;

        return $this;
    }

    public function estValide(\DateTimeImmutable $maintenant): bool
    {
        return $this->statut === StatutInvitation::EnAttente && $maintenant <= $this->expireLe;
    }

    public function accepter(string $emailAccepte): static
    {
        $this->statut = StatutInvitation::Acceptee;
        $this->accepteLe = new \DateTimeImmutable();
        $this->emailAccepte = mb_strtolower(trim($emailAccepte));

        return $this;
    }

    public function refuser(): static
    {
        $this->statut = StatutInvitation::Refusee;

        return $this;
    }

    public function annuler(): static
    {
        $this->statut = StatutInvitation::Annulee;

        return $this;
    }

    public function expire(): static
    {
        if ($this->statut === StatutInvitation::EnAttente) {
            $this->statut = StatutInvitation::Expiree;
        }

        return $this;
    }
}
