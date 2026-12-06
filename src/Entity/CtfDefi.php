<?php

namespace App\Entity;

use App\Enum\CtfCategorie;
use App\Enum\CtfDifficulte;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

/** Un défi d'une mission. Le flag n'est jamais stocké en clair : seul son hash l'est (voir FlagChecker). */
#[ORM\Entity]
class CtfDefi
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'defis')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Ctf $ctf = null;

    #[ORM\Column(length: 80)]
    private string $titre = '';

    #[ORM\Column(length: 20, enumType: CtfCategorie::class)]
    private CtfCategorie $categorie = CtfCategorie::Web;

    #[ORM\Column(length: 20, enumType: CtfDifficulte::class, options: ['default' => 'facile'])]
    private CtfDifficulte $difficulte = CtfDifficulte::Facile;

    /** Auteur affiché de l'épreuve (facultatif). */
    #[ORM\Column(length: 40, options: ['default' => 'CyberDojo'])]
    private string $auteur = 'CyberDojo';

    /** Copie du barème à la création : modifier le barème plus tard ne change pas les missions publiées. */
    #[ORM\Column]
    private int $points = 0;

    /** Énoncé complet : contexte, objectif, indices et format du flag. */
    #[ORM\Column(type: 'text')]
    private string $enonce = '';

    #[ORM\Column(length: 255)]
    private string $flagHash = '';

    #[ORM\Column]
    private int $position = 1;

    /** @var Collection<int, CtfFichier> */
    #[ORM\OneToMany(targetEntity: CtfFichier::class, mappedBy: 'defi', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['id' => 'ASC'])]
    private Collection $fichiers;

    public function __construct()
    {
        $this->fichiers = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = trim($titre);

        return $this;
    }

    public function getCategorie(): CtfCategorie
    {
        return $this->categorie;
    }

    public function setCategorie(CtfCategorie $categorie): static
    {
        $this->categorie = $categorie;
        $this->points = $categorie->points();

        return $this;
    }

    public function getDifficulte(): CtfDifficulte
    {
        return $this->difficulte;
    }

    public function setDifficulte(CtfDifficulte $difficulte): static
    {
        $this->difficulte = $difficulte;

        return $this;
    }

    public function getAuteur(): string
    {
        return $this->auteur;
    }

    public function setAuteur(?string $auteur): static
    {
        $auteur = trim((string) $auteur);
        $this->auteur = '' !== $auteur ? $auteur : 'CyberDojo';

        return $this;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function getEnonce(): string
    {
        return $this->enonce;
    }

    public function setEnonce(string $enonce): static
    {
        $this->enonce = trim($enonce);

        return $this;
    }

    public function getFlagHash(): string
    {
        return $this->flagHash;
    }

    public function setFlagHash(string $flagHash): static
    {
        $this->flagHash = $flagHash;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    /** @return Collection<int, CtfFichier> */
    public function getFichiers(): Collection
    {
        return $this->fichiers;
    }

    public function addFichier(CtfFichier $fichier): static
    {
        if (!$this->fichiers->contains($fichier)) {
            $this->fichiers->add($fichier);
            $fichier->setDefi($this);
        }

        return $this;
    }
}
