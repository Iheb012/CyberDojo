<?php

namespace App\Entity;

use App\Repository\SoumissionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SoumissionRepository::class)]
class Soumission
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $flagSoumis = null;

    #[ORM\Column]
    private ?bool $correct = false;

    #[ORM\Column(nullable: true)]
    private ?int $tempsPasse = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\ManyToOne(inversedBy: 'soumissions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Challenge $challenge = null;

    #[ORM\ManyToOne(inversedBy: 'soumissions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->correct = false;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFlagSoumis(): ?string
    {
        return $this->flagSoumis;
    }

    public function setFlagSoumis(?string $flagSoumis): static
    {
        $this->flagSoumis = $flagSoumis;

        return $this;
    }

    public function isCorrect(): ?bool
    {
        return $this->correct;
    }

    public function setCorrect(bool $correct): static
    {
        $this->correct = $correct;

        return $this;
    }

    public function getTempsPasse(): ?int
    {
        return $this->tempsPasse;
    }

    public function setTempsPasse(?int $tempsPasse): static
    {
        $this->tempsPasse = $tempsPasse;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getChallenge(): ?Challenge
    {
        return $this->challenge;
    }

    public function setChallenge(?Challenge $challenge): static
    {
        $this->challenge = $challenge;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }
}
