<?php

namespace App\Entity;

use App\Repository\ModuleRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A learning module. Used by the game (fixed module shown in a room, placed by
 * slot id) and by the course catalogue (module of a Course, with content, order
 * and an optional PDF). Game modules have no course, content or order, so those
 * are nullable / defaulted.
 */
#[ORM\Entity(repositoryClass: ModuleRepository::class)]
class Module
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $titre = '';

    // --- Game fields -------------------------------------------------------

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $salle = null;

    #[ORM\Column(nullable: true)]
    private ?int $posX = null;

    #[ORM\Column(nullable: true)]
    private ?int $posY = null;

    #[ORM\Column(length: 100, nullable: true)]
    private ?string $slot = null;

    // --- Catalogue fields --------------------------------------------------

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $contenu = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $ordre = 0;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierPdf = null;

    #[ORM\ManyToOne(inversedBy: 'modules')]
    private ?Course $course = null;

    /**
     * @var Collection<int, Challenge>
     */
    #[ORM\OneToMany(targetEntity: Challenge::class, mappedBy: 'module', orphanRemoval: true)]
    private Collection $challenges;

    /**
     * @var Collection<int, Lab>
     */
    #[ORM\OneToMany(targetEntity: Lab::class, mappedBy: 'module', orphanRemoval: true)]
    #[ORM\OrderBy(['ordre' => 'ASC', 'id' => 'ASC'])]
    private Collection $labs;

    public function __construct()
    {
        $this->challenges = new ArrayCollection();
        $this->labs = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function getSalle(): ?string { return $this->salle; }
    public function setSalle(?string $salle): static { $this->salle = $salle; return $this; }

    public function getPosX(): ?int { return $this->posX; }
    public function setPosX(?int $posX): static { $this->posX = $posX; return $this; }

    public function getPosY(): ?int { return $this->posY; }
    public function setPosY(?int $posY): static { $this->posY = $posY; return $this; }

    public function getSlot(): ?string { return $this->slot; }
    public function setSlot(?string $slot): static { $this->slot = $slot; return $this; }

    public function getContenu(): ?string { return $this->contenu; }
    public function setContenu(?string $contenu): static { $this->contenu = $contenu; return $this; }

    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $ordre): static { $this->ordre = $ordre; return $this; }

    public function getFichierPdf(): ?string { return $this->fichierPdf; }
    public function setFichierPdf(?string $fichierPdf): static { $this->fichierPdf = $fichierPdf; return $this; }

    public function getCourse(): ?Course { return $this->course; }
    public function setCourse(?Course $course): static { $this->course = $course; return $this; }

    /**
     * @return Collection<int, Challenge>
     */
    public function getChallenges(): Collection { return $this->challenges; }

    /**
     * @return Collection<int, Lab>
     */
    public function getLabs(): Collection { return $this->labs; }
}
