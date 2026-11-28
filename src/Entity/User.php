<?php

namespace App\Entity;

use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'app_user')]
#[ORM\UniqueConstraint(name: 'UNIQ_USER_EMAIL', fields: ['email'])]
#[ORM\UniqueConstraint(name: 'UNIQ_USER_BADGE', fields: ['badge'])]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse e-mail est déjà utilisée.')]
#[UniqueEntity(fields: ['badge'], message: 'Ce badge est déjà attribué à un autre agent.')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180)]
    #[Assert\NotBlank]
    #[Assert\Email]
    private string $email = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 2, max: 80)]
    private string $pseudo = '';

    /** Badge unique attribué à l'agent (Black Badge, etc.). */
    #[ORM\Column(length: 80, nullable: true)]
    private ?string $badge = null;

    #[ORM\Column]
    private string $password = '';

    #[ORM\Column(type: Types::JSON)]
    private array $roles = [];

    #[ORM\Column]
    private int $points = 0;

    #[ORM\Column]
    private bool $isVerified = false;

    #[ORM\Column]
    private bool $isBlocked = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Soumission> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: Soumission::class, orphanRemoval: true)]
    private Collection $soumissions;

    /** @var Collection<int, Certificat> */
    #[ORM\OneToMany(mappedBy: 'destinataire', targetEntity: Certificat::class)]
    private Collection $certificats;

    /** @var Collection<int, Ctf> */
    #[ORM\OneToMany(mappedBy: 'createdBy', targetEntity: Ctf::class)]
    private Collection $ctfsCrees;

    /** @var Collection<int, Equipe> */
    #[ORM\ManyToMany(targetEntity: Equipe::class, mappedBy: 'membres')]
    private Collection $equipes;

    /** @var Collection<int, Equipe> */
    #[ORM\OneToMany(mappedBy: 'createur', targetEntity: Equipe::class)]
    private Collection $equipesCreees;

    /** @var Collection<int, InvitationEquipe> */
    #[ORM\OneToMany(mappedBy: 'invitedBy', targetEntity: InvitationEquipe::class)]
    private Collection $invitationsEnvoyees;

    /** @var Collection<int, ParticipationCtf> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: ParticipationCtf::class)]
    private Collection $participations;

    /** @var Collection<int, LabSession> */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: LabSession::class, orphanRemoval: true)]
    private Collection $sessionsLab;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->soumissions = new ArrayCollection();
        $this->certificats = new ArrayCollection();
        $this->ctfsCrees = new ArrayCollection();
        $this->equipes = new ArrayCollection();
        $this->equipesCreees = new ArrayCollection();
        $this->invitationsEnvoyees = new ArrayCollection();
        $this->participations = new ArrayCollection();
        $this->sessionsLab = new ArrayCollection();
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

    public function getPseudo(): string
    {
        return $this->pseudo;
    }

    public function setPseudo(string $pseudo): static
    {
        $this->pseudo = trim($pseudo);

        return $this;
    }

    public function getBadge(): ?string
    {
        return $this->badge;
    }

    public function setBadge(?string $badge): static
    {
        $this->badge = $badge !== null && $badge !== '' ? $badge : null;

        return $this;
    }

    /** @return Collection<int, LabSession> */
    public function getSessionsLab(): Collection
    {
        return $this->sessionsLab;
    }

    public function addSessionLab(LabSession $session): static
    {
        if (!$this->sessionsLab->contains($session)) {
            $this->sessionsLab->add($session);
            $session->setUser($this);
        }

        return $this;
    }

    public function removeSessionLab(LabSession $session): static
    {
        if ($this->sessionsLab->removeElement($session) && $session->getUser() === $this) {
            $session->setUser(null);
        }

        return $this;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        $roles = $this->roles;
        $roles[] = 'ROLE_USER';

        return array_values(array_unique($roles));
    }

    /** @param list<string> $roles */
    public function setRoles(array $roles): static
    {
        $this->roles = array_values(array_unique($roles));

        return $this;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    public function eraseCredentials(): void
    {
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function ajouterPoints(int $points): static
    {
        $this->points = max(0, $this->points + $points);

        return $this;
    }

    public function retirerPoints(int $points): static
    {
        $this->points = max(0, $this->points - $points);

        return $this;
    }

    public function isVerified(): bool
    {
        return $this->isVerified;
    }

    public function setIsVerified(bool $isVerified): static
    {
        $this->isVerified = $isVerified;

        return $this;
    }

    public function isBlocked(): bool
    {
        return $this->isBlocked;
    }

    public function setIsBlocked(bool $isBlocked): static
    {
        $this->isBlocked = $isBlocked;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    /** @return Collection<int, Soumission> */
    public function getSoumissions(): Collection
    {
        return $this->soumissions;
    }

    public function addSoumission(Soumission $soumission): static
    {
        if (!$this->soumissions->contains($soumission)) {
            $this->soumissions->add($soumission);
            $soumission->setUser($this);
        }

        return $this;
    }

    /** @return Collection<int, Certificat> */
    public function getCertificats(): Collection
    {
        return $this->certificats;
    }

    public function addCertificat(Certificat $certificat): static
    {
        if (!$this->certificats->contains($certificat)) {
            $this->certificats->add($certificat);
            $certificat->setDestinataire($this);
        }

        return $this;
    }

    /** @return Collection<int, Ctf> */
    public function getCtfsCrees(): Collection
    {
        return $this->ctfsCrees;
    }

    /** @return Collection<int, Equipe> */
    public function getEquipes(): Collection
    {
        return $this->equipes;
    }

    public function addEquipe(Equipe $equipe): static
    {
        if (!$this->equipes->contains($equipe)) {
            $this->equipes->add($equipe);
            $equipe->addMembre($this);
        }

        return $this;
    }

    /** @return Collection<int, Equipe> */
    public function getEquipesCreees(): Collection
    {
        return $this->equipesCreees;
    }

    /** @return Collection<int, InvitationEquipe> */
    public function getInvitationsEnvoyees(): Collection
    {
        return $this->invitationsEnvoyees;
    }

    /** @return Collection<int, ParticipationCtf> */
    public function getParticipations(): Collection
    {
        return $this->participations;
    }

    public function estAdmin(): bool
    {
        return in_array('ROLE_ADMIN', $this->getRoles(), true);
    }
}
