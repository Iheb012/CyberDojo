<?php

declare(strict_types=1);

namespace App\Entity;

use App\Enum\BadgeConditionType;
use App\Repository\BadgeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BadgeRepository::class)]
#[UniqueEntity('nom', message: 'Ce nom de badge existe déjà.')]
class Badge
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 120, unique: true)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 120)]
    private string $nom = '';

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    private string $description = '';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(enumType: BadgeConditionType::class, length: 30)]
    private BadgeConditionType $conditionType = BadgeConditionType::Points;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $seuilPoints = null;

    #[ORM\Column]
    private \DateTimeImmutable $creeLe;

    public function __construct()
    {
        $this->creeLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): void
    {
        $this->nom = trim($nom);
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = trim($description);
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): void
    {
        $this->image = $image;
    }

    public function getConditionType(): BadgeConditionType
    {
        return $this->conditionType;
    }

    public function setConditionType(BadgeConditionType $conditionType): void
    {
        $this->conditionType = $conditionType;
    }

    public function getSeuilPoints(): ?int
    {
        return $this->seuilPoints;
    }

    public function setSeuilPoints(?int $seuilPoints): void
    {
        $this->seuilPoints = $seuilPoints;
    }

    public function getCreeLe(): \DateTimeImmutable
    {
        return $this->creeLe;
    }

    public function conditionLabel(): string
    {
        if ($this->conditionType === BadgeConditionType::FirstBlood) {
            return 'Être le premier à résoudre un challenge';
        }

        return sprintf('Atteindre %d points', (int) $this->seuilPoints);
    }
}
