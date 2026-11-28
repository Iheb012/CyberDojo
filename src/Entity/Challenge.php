<?php

<<<<<<< HEAD
declare(strict_types=1);

namespace App\Entity;

use App\Enum\Difficulty;
use App\Repository\ChallengeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ChallengeRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Challenge
{
    public const ROOMS = [
        'Le Dojo (hub)' => 'dojo',
        'Lab Web' => 'web',
        'Lab Crypto' => 'crypto',
        'Lab Réseau' => 'reseau',
        'Lab Forensic' => 'forensic',
    ];

    public const OBJECT_TYPES = [
        'Terminal' => 'terminal',
        'Coffre' => 'coffre',
        'Porte à code' => 'porte',
        'Serveur' => 'serveur',
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 160)]
    private string $titre = '';

    #[ORM\Column(length: 180, unique: true)]
    private string $slug = '';

    #[ORM\Column(length: 280)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 280)]
    private string $descriptionCourte = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private string $enonce = '';

    #[ORM\Column(length: 40)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 40)]
    private string $categorie = '';

    #[ORM\Column(enumType: Difficulty::class, length: 20)]
    private Difficulty $difficulte = Difficulty::Facile;

    #[ORM\Column]
    #[Assert\Range(min: 10, max: 1000)]
    private int $points = 100;
=======
namespace App\Entity;

use App\Repository\ChallengeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChallengeRepository::class)]
class Challenge
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 150)]
    private string $titre = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $enonce = '';

    #[ORM\Column(length: 10)]
    private string $difficulte = 'facile'; // facile | moyen | difficile

    #[ORM\Column]
    private int $points = 10;
>>>>>>> origin/feature/challange

    #[ORM\Column(length: 255)]
    private string $flagHash = '';

<<<<<<< HEAD
=======
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierJoint = null;

    #[ORM\Column]
    private bool $actif = true;

>>>>>>> origin/feature/challange
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $indice = null;

    #[ORM\Column]
<<<<<<< HEAD
    #[Assert\PositiveOrZero]
    private int $coutIndice = 0;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $solution = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichier = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierNomOriginal = null;

    #[ORM\Column(length: 40, nullable: true)]
    private ?string $salle = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $typeObjet = 'terminal';

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $posX = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $posY = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?self $prerequis = null;

    #[ORM\Column]
    private bool $actif = true;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    #[ORM\Column]
    private \DateTimeImmutable $modifieLe;

    public function __construct()
    {
        $now = new \DateTimeImmutable();
        $this->creeLe = $now;
        $this->modifieLe = $now;
    }

    #[ORM\PreUpdate]
    public function touch(): void
    {
        $this->modifieLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): void
    {
        $this->titre = trim($titre);
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): void
    {
        $this->slug = $slug;
    }

    public function getDescriptionCourte(): string
    {
        return $this->descriptionCourte;
    }

    public function setDescriptionCourte(string $descriptionCourte): void
    {
        $this->descriptionCourte = trim($descriptionCourte);
    }

    public function getEnonce(): string
    {
        return $this->enonce;
    }

    public function setEnonce(string $enonce): void
    {
        $this->enonce = trim($enonce);
    }

    public function getCategorie(): string
    {
        return $this->categorie;
    }

    public function setCategorie(string $categorie): void
    {
        $this->categorie = trim($categorie);
    }

    public function getDifficulte(): Difficulty
    {
        return $this->difficulte;
    }

    public function setDifficulte(Difficulty $difficulte): void
    {
        $this->difficulte = $difficulte;
    }

    public function getPoints(): int
    {
        return $this->points;
    }

    public function setPoints(int $points): void
    {
        $this->points = $points;
    }

    public function getFlagHash(): string
    {
        return $this->flagHash;
    }

    public function setFlagHash(string $flagHash): void
    {
        $this->flagHash = $flagHash;
    }

    public function hasIndice(): bool
    {
        return $this->indice !== null && trim($this->indice) !== '';
    }

    public function getIndice(): ?string
    {
        return $this->indice;
    }

    public function setIndice(?string $indice): void
    {
        $indice = $indice !== null ? trim($indice) : null;
        $this->indice = $indice === '' ? null : $indice;
    }

    public function getCoutIndice(): int
    {
        return $this->coutIndice;
    }

    public function setCoutIndice(int $coutIndice): void
    {
        $this->coutIndice = $coutIndice;
    }

    public function getSolution(): ?string
    {
        return $this->solution;
    }

    public function setSolution(?string $solution): void
    {
        $solution = $solution !== null ? trim($solution) : null;
        $this->solution = $solution === '' ? null : $solution;
    }

    public function getFichier(): ?string
    {
        return $this->fichier;
    }

    public function setFichier(?string $fichier): void
    {
        $this->fichier = $fichier;
    }

    public function getFichierNomOriginal(): ?string
    {
        return $this->fichierNomOriginal;
    }

    public function setFichierNomOriginal(?string $fichierNomOriginal): void
    {
        $this->fichierNomOriginal = $fichierNomOriginal;
    }

    public function getSalle(): ?string
    {
        return $this->salle;
    }

    public function setSalle(?string $salle): void
    {
        $this->salle = $salle !== null && trim($salle) !== '' ? trim($salle) : null;
    }

    public function getTypeObjet(): ?string
    {
        return $this->typeObjet;
    }

    public function setTypeObjet(?string $typeObjet): void
    {
        $this->typeObjet = $typeObjet !== null && trim($typeObjet) !== '' ? trim($typeObjet) : null;
    }

    public function getPosX(): ?int
    {
        return $this->posX;
    }

    public function setPosX(?int $posX): void
    {
        $this->posX = $posX;
    }

    public function getPosY(): ?int
    {
        return $this->posY;
    }

    public function setPosY(?int $posY): void
    {
        $this->posY = $posY;
    }

    public function getPrerequis(): ?self
    {
        return $this->prerequis;
    }

    public function setPrerequis(?self $prerequis): void
    {
        $this->prerequis = $prerequis !== $this ? $prerequis : null;
    }

    public function isActif(): bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): void
    {
        $this->actif = $actif;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function getModifieLe(): \DateTimeImmutable
    {
        return $this->modifieLe;
    }
}
=======
    private int $coutIndice = 0;

    #[ORM\Column(length: 20)]
    private string $typeObjet = 'terminal'; // terminal | coffre | porte | serveur

    #[ORM\Column(nullable: true)]
    private ?int $posX = null;

    #[ORM\Column(nullable: true)]
    private ?int $posY = null;

    // TEMPORARY: map id such as 'lab-web'. Becomes a ManyToOne Lab once member C's entity exists.
    #[ORM\Column(length: 50, nullable: true)]
    private ?string $salle = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?self $prerequis = null;

    public function getId(): ?int { return $this->id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function getEnonce(): string { return $this->enonce; }
    public function setEnonce(string $enonce): static { $this->enonce = $enonce; return $this; }

    public function getDifficulte(): string { return $this->difficulte; }
    public function setDifficulte(string $difficulte): static { $this->difficulte = $difficulte; return $this; }

    public function getPoints(): int { return $this->points; }
    public function setPoints(int $points): static { $this->points = $points; return $this; }

    public function getFlagHash(): string { return $this->flagHash; }
    public function setFlagHash(string $flagHash): static { $this->flagHash = $flagHash; return $this; }

    public function getFichierJoint(): ?string { return $this->fichierJoint; }
    public function setFichierJoint(?string $fichierJoint): static { $this->fichierJoint = $fichierJoint; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getIndice(): ?string { return $this->indice; }
    public function setIndice(?string $indice): static { $this->indice = $indice; return $this; }

    public function getCoutIndice(): int { return $this->coutIndice; }
    public function setCoutIndice(int $coutIndice): static { $this->coutIndice = $coutIndice; return $this; }

    public function getTypeObjet(): string { return $this->typeObjet; }
    public function setTypeObjet(string $typeObjet): static { $this->typeObjet = $typeObjet; return $this; }

    public function getPosX(): ?int { return $this->posX; }
    public function setPosX(?int $posX): static { $this->posX = $posX; return $this; }

    public function getPosY(): ?int { return $this->posY; }
    public function setPosY(?int $posY): static { $this->posY = $posY; return $this; }

    public function getSalle(): ?string { return $this->salle; }
    public function setSalle(?string $salle): static { $this->salle = $salle; return $this; }

    public function getPrerequis(): ?self { return $this->prerequis; }
    public function setPrerequis(?self $prerequis): static { $this->prerequis = $prerequis; return $this; }
}
>>>>>>> origin/feature/challange
