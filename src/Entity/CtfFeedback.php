<?php

namespace App\Entity;

use App\Enum\CtfFeedbackType;
use App\Repository\CtfFeedbackRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Retour d'un joueur sur le module CTF (avis, idée, bug). */
#[ORM\Entity(repositoryClass: CtfFeedbackRepository::class)]
#[ORM\Index(name: 'idx_ctf_feedback_created', columns: ['created_at'])]
class CtfFeedback
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $auteur;

    #[ORM\Column(length: 20, enumType: CtfFeedbackType::class)]
    private CtfFeedbackType $type = CtfFeedbackType::Avis;

    #[ORM\Column(type: 'smallint')]
    #[Assert\Range(min: 1, max: 5, notInRangeMessage: 'Donnez une note de 1 à 5.')]
    private int $note = 5;

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'Écrivez votre message.')]
    #[Assert\Length(min: 5, max: 1000, minMessage: 'Au moins {{ limit }} caractères.', maxMessage: 'Au plus {{ limit }} caractères.')]
    private string $message = '';

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $auteur)
    {
        $this->auteur = $auteur;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAuteur(): User
    {
        return $this->auteur;
    }

    public function getType(): CtfFeedbackType
    {
        return $this->type;
    }

    public function setType(CtfFeedbackType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getNote(): int
    {
        return $this->note;
    }

    public function setNote(int $note): static
    {
        $this->note = $note;

        return $this;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = trim($message);

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
