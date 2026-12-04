<?php

namespace App\Entity;

use App\Enum\CtfMotif;
use App\Enum\CtfTicketStatut;
use App\Repository\CtfSignalementRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Ticket : un joueur en signale un autre (triche, partage de flags…). */
#[ORM\Entity(repositoryClass: CtfSignalementRepository::class)]
#[ORM\Index(name: 'idx_ctf_signalement_statut', columns: ['statut', 'created_at'])]
class CtfSignalement
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $auteur;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    #[Assert\NotNull(message: 'Choisissez le joueur signalé.')]
    private ?User $cible = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Ctf $ctf = null;

    #[ORM\Column(length: 20, enumType: CtfMotif::class)]
    private CtfMotif $motif = CtfMotif::Triche;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Décrivez ce qui s’est passé.')]
    #[Assert\Length(min: 10, max: 1000, minMessage: 'Au moins {{ limit }} caractères.', maxMessage: 'Au plus {{ limit }} caractères.')]
    private string $description = '';

    #[ORM\Column(length: 20, enumType: CtfTicketStatut::class)]
    private CtfTicketStatut $statut = CtfTicketStatut::Ouvert;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $auteur)
    {
        $this->auteur = $auteur;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuteur(): User
    {
        return $this->auteur;
    }

    public function getCible(): ?User
    {
        return $this->cible;
    }

    public function setCible(?User $cible): static
    {
        $this->cible = $cible;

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

    public function getMotif(): CtfMotif
    {
        return $this->motif;
    }

    public function setMotif(CtfMotif $motif): static
    {
        $this->motif = $motif;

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

    public function getStatut(): CtfTicketStatut
    {
        return $this->statut;
    }

    public function setStatut(CtfTicketStatut $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
