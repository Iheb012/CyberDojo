<?php

namespace App\Entity;

use App\Repository\ModuleProgressRepository;
use Doctrine\ORM\Mapping as ORM;

/** A player marked a course module as read: this unlocks its challenges. */
#[ORM\Entity(repositoryClass: ModuleProgressRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_module_progress_user_module', columns: ['user_id', 'module_id'])]
class ModuleProgress
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Module $module = null;

    #[ORM\Column]
    private \DateTimeImmutable $completedAt;

    public function __construct(User $user, Module $module)
    {
        $this->user = $user;
        $this->module = $module;
        $this->completedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function getModule(): ?Module { return $this->module; }
    public function getCompletedAt(): \DateTimeImmutable { return $this->completedAt; }
}
