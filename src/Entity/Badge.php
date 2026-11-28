<?php

namespace App\Entity;

use App\Repository\BadgeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BadgeRepository::class)]
class Badge
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120)]
    private ?string $nom = null;

    #[ORM\Column(length: 255)]
    private ?string $description = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column]
    private ?int $pointsRequis = 0;

    /**
     * @var Collection<int, AttributionBadge>
     */
    #[ORM\OneToMany(targetEntity: AttributionBadge::class, mappedBy: 'badge', orphanRemoval: true)]
    private Collection $attributions;

    public function __construct()
    {
        $this->attributions = new ArrayCollection();
    }

    public function estEligible(User $user): bool
    {
        return $user->getPoints() >= ($this->pointsRequis ?? 0);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): ?string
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

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): static
    {
        $this->image = $image;

        return $this;
    }

    public function getPointsRequis(): ?int
    {
        return $this->pointsRequis;
    }

    public function setPointsRequis(int $pointsRequis): static
    {
        $this->pointsRequis = $pointsRequis;

        return $this;
    }

    /**
     * @return Collection<int, AttributionBadge>
     */
    public function getAttributions(): Collection
    {
        return $this->attributions;
    }
}
