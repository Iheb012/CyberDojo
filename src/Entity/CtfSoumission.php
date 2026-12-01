<?php

namespace App\Entity;

use App\Repository\CtfSoumissionRepository;
use Doctrine\ORM\Mapping as ORM;

/** Une tentative de flag. Le flag saisi n'est pas conservé : on ne garde que le résultat. */
#[ORM\Entity(repositoryClass: CtfSoumissionRepository::class)]
#[ORM\Index(name: 'idx_ctf_soumission_user_defi', columns: ['user_id', 'defi_id', 'correct'])]
class CtfSoumission
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CtfDefi $defi = null;

    #[ORM\Column]
    private bool $correct = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, CtfDefi $defi, bool $correct)
    {
        $this->user = $user;
        $this->defi = $defi;
        $this->correct = $correct;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getDefi(): ?CtfDefi
    {
        return $this->defi;
    }

    public function isCorrect(): bool
    {
        return $this->correct;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
