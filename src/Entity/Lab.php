<?php

namespace App\Entity;

use App\Enum\StatutSession;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Laboratoire de practice : sa capacité limite les sessions confirmées simultanées. */
#[ORM\Entity]
class Lab
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank]
    private string $nom = '';

    #[ORM\Column(type: \Doctrine\DBAL\Types\Types::TEXT, nullable: true)]
    private ?string $description = null;

    /** Nombre maximum de sessions confirmées en parallèle. */
    #[ORM\Column]
    #[Assert\GreaterThanOrEqual(1)]
    private int $capacite = 1;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, LabSession> */
    #[ORM\OneToMany(mappedBy: 'lab', targetEntity: LabSession::class, orphanRemoval: true)]
    private Collection $sessions;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->sessions = new ArrayCollection();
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

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, LabSession> */
    public function getSessions(): Collection
    {
        return $this->sessions;
    }

    public function addSession(LabSession $session): static
    {
        if (!$this->sessions->contains($session)) {
            $this->sessions->add($session);
            $session->setLab($this);
        }

        return $this;
    }

    public function removeSession(LabSession $session): static
    {
        if ($this->sessions->removeElement($session) && $session->getLab() === $this) {
            $session->setLab(null);
        }

        return $this;
    }

    public function sessionsConfirmees(): int
    {
        return $this->sessions->filter(
            static fn (LabSession $session): bool => $session->getStatut() === StatutSession::Confirmee,
        )->count();
    }

    public function peutConfirmer(): bool
    {
        return $this->actif && $this->sessionsConfirmees() < $this->capacite;
    }
}
