<?php

namespace App\Entity;

use App\Repository\ChallengeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChallengeRepository::class)]
class Challenge
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $titre = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $enonce = null;

    #[ORM\Column(length: 60)]
    private ?string $difficulte = null;

    #[ORM\Column]
    private ?int $points = null;

    #[ORM\Column(length: 255)]
    private ?string $flagHash = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierJoint = null;

    #[ORM\Column]
    private ?bool $actif = true;

    #[ORM\Column]
    private ?int $dureeSecondes = 180;

    #[ORM\ManyToOne(inversedBy: 'challenges')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Module $module = null;

    /**
     * @var Collection<int, Soumission>
     */
    #[ORM\OneToMany(targetEntity: Soumission::class, mappedBy: 'challenge', orphanRemoval: true)]
    private Collection $soumissions;

    public function __construct()
    {
        $this->soumissions = new ArrayCollection();
        $this->actif = true;
        $this->dureeSecondes = 180;
    }

    public function verifierFlag(string $flag): bool
    {
        if ($this->flagHash === null) {
            return false;
        }

        return password_verify(trim($flag), $this->flagHash);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitre(): ?string
    {
        return $this->titre;
    }

    public function setTitre(string $titre): static
    {
        $this->titre = $titre;

        return $this;
    }

    public function getEnonce(): ?string
    {
        return $this->enonce;
    }

    public function setEnonce(string $enonce): static
    {
        $this->enonce = $enonce;

        return $this;
    }

    public function getDifficulte(): ?string
    {
        return $this->difficulte;
    }

    public function setDifficulte(string $difficulte): static
    {
        $this->difficulte = $difficulte;

        return $this;
    }

    public function getPoints(): ?int
    {
        return $this->points;
    }

    public function setPoints(int $points): static
    {
        $this->points = $points;

        return $this;
    }

    public function getFlagHash(): ?string
    {
        return $this->flagHash;
    }

    public function setFlagHash(string $flagHash): static
    {
        $this->flagHash = $flagHash;

        return $this;
    }

    public function getFichierJoint(): ?string
    {
        return $this->fichierJoint;
    }

    public function setFichierJoint(?string $fichierJoint): static
    {
        $this->fichierJoint = $fichierJoint;

        return $this;
    }

    public function isActif(): ?bool
    {
        return $this->actif;
    }

    public function setActif(bool $actif): static
    {
        $this->actif = $actif;

        return $this;
    }

    public function getDureeSecondes(): ?int
    {
        return $this->dureeSecondes;
    }

    public function setDureeSecondes(int $dureeSecondes): static
    {
        $this->dureeSecondes = $dureeSecondes;

        return $this;
    }

    public function getModule(): ?Module
    {
        return $this->module;
    }

    public function setModule(?Module $module): static
    {
        $this->module = $module;

        return $this;
    }

    /**
     * @return Collection<int, Soumission>
     */
    public function getSoumissions(): Collection
    {
        return $this->soumissions;
    }
}
