<?php

namespace App\Entity;

use App\Repository\CtfAnnonceRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Information publiée par un administrateur sur le « Mur des annonces ». */
#[ORM\Entity(repositoryClass: CtfAnnonceRepository::class)]
#[ORM\Index(name: 'idx_ctf_annonce_created', columns: ['created_at'])]
class CtfAnnonce
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    #[Assert\NotBlank(message: 'Donnez un titre à l’annonce.')]
    #[Assert\Length(max: 120)]
    private string $titre = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Écrivez le contenu de l’annonce.')]
    #[Assert\Length(max: 1000)]
    private string $contenu = '';

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $auteur = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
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

    public function getContenu(): string
    {
        return $this->contenu;
    }

    public function setContenu(string $contenu): static
    {
        $this->contenu = trim($contenu);

        return $this;
    }

    public function getAuteur(): ?User
    {
        return $this->auteur;
    }

    public function setAuteur(?User $auteur): static
    {
        $this->auteur = $auteur;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
