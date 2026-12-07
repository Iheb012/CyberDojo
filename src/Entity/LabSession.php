<?php

namespace App\Entity;

use App\Repository\LabSessionRepository;
use Doctrine\ORM\Mapping as ORM;

/**
 * One attempt of a player at a lab. The deadline is fixed by the server when
 * the session starts, so the time limit cannot be extended from the browser.
 */
#[ORM\Entity(repositoryClass: LabSessionRepository::class)]
#[ORM\Index(name: 'idx_lab_session_user_lab', columns: ['user_id', 'lab_id'])]
class LabSession
{
    public const RUNNING = 'running';
    public const SOLVED = 'solved';
    public const EXPIRED = 'expired';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Lab $lab = null;

    #[ORM\Column]
    private \DateTimeImmutable $startedAt;

    #[ORM\Column]
    private \DateTimeImmutable $expiresAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    #[ORM\Column(length: 12)]
    private string $status = self::RUNNING;

    public function __construct(User $user, Lab $lab, ?\DateTimeImmutable $now = null)
    {
        $now ??= new \DateTimeImmutable();
        $this->user = $user;
        $this->lab = $lab;
        $this->startedAt = $now;
        $this->expiresAt = $now->modify(sprintf('+%d seconds', $lab->getDureeSecondes()));
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function getLab(): ?Lab { return $this->lab; }
    public function getStartedAt(): \DateTimeImmutable { return $this->startedAt; }
    public function getExpiresAt(): \DateTimeImmutable { return $this->expiresAt; }
    public function getFinishedAt(): ?\DateTimeImmutable { return $this->finishedAt; }
    public function getStatus(): string { return $this->status; }

    public function isRunning(?\DateTimeImmutable $now = null): bool
    {
        return $this->status === self::RUNNING && $this->expiresAt > ($now ?? new \DateTimeImmutable());
    }

    public function secondsLeft(?\DateTimeImmutable $now = null): int
    {
        return max(0, $this->expiresAt->getTimestamp() - ($now ?? new \DateTimeImmutable())->getTimestamp());
    }

    public function markSolved(?\DateTimeImmutable $now = null): static
    {
        $this->status = self::SOLVED;
        $this->finishedAt = $now ?? new \DateTimeImmutable();

        return $this;
    }

    public function markExpired(?\DateTimeImmutable $now = null): static
    {
        if ($this->status === self::RUNNING) {
            $this->status = self::EXPIRED;
            $this->finishedAt = $now ?? new \DateTimeImmutable();
        }

        return $this;
    }
}
