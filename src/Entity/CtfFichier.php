<?php

namespace App\Entity;

use App\Repository\CtfFichierRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * Document joint à une épreuve CTF (archive, capture réseau, binaire, image…).
 * Le fichier est servi par un contrôleur : le chemin de stockage n'est jamais exposé.
 */
#[ORM\Entity(repositoryClass: CtfFichierRepository::class)]
#[ORM\Index(name: 'idx_ctf_fichier_defi', columns: ['defi_id'])]
class CtfFichier
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'fichiers')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CtfDefi $defi = null;

    /** Nom affiché au joueur. */
    #[ORM\Column(length: 180)]
    private string $nomOriginal = '';

    /** Nom aléatoire sur le disque (jamais exposé). */
    #[ORM\Column(length: 80)]
    private string $nomStocke = '';

    #[ORM\Column]
    private int $taille = 0;

    #[ORM\Column(length: 120)]
    private string $mime = 'application/octet-stream';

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

    public function getDefi(): ?CtfDefi
    {
        return $this->defi;
    }

    public function setDefi(?CtfDefi $defi): static
    {
        $this->defi = $defi;

        return $this;
    }

    public function getNomOriginal(): string
    {
        return $this->nomOriginal;
    }

    public function setNomOriginal(string $nomOriginal): static
    {
        $this->nomOriginal = trim($nomOriginal);

        return $this;
    }

    public function getNomStocke(): string
    {
        return $this->nomStocke;
    }

    public function setNomStocke(string $nomStocke): static
    {
        $this->nomStocke = $nomStocke;

        return $this;
    }

    public function getTaille(): int
    {
        return $this->taille;
    }

    public function setTaille(int $taille): static
    {
        $this->taille = $taille;

        return $this;
    }

    public function getMime(): string
    {
        return $this->mime;
    }

    public function setMime(string $mime): static
    {
        $this->mime = $mime;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** Taille lisible par un humain (Ko, Mo). */
    public function tailleLisible(): string
    {
        if ($this->taille < 1024) {
            return $this->taille.' o';
        }
        if ($this->taille < 1024 * 1024) {
            return round($this->taille / 1024, 1).' Ko';
        }

        return round($this->taille / (1024 * 1024), 1).' Mo';
    }
}
