<?php

namespace App\Entity;

use App\Enum\TypeCertificat;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Certificat international CyberDojo délivré au plus une fois par (User, Cours),
 * et une fois par participant ou équipe pour une CTF terminée.
 */
#[ORM\Entity]
class Certificat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80, unique: true)]
    private string $code = '';

    #[ORM\Column(type: 'string', enumType: TypeCertificat::class)]
    private TypeCertificat $type;

    /** Nom imprimé sur le certificat (membre, invité ou équipe). */
    #[ORM\Column(length: 255)]
    private string $nomAffiche = '';

    #[ORM\Column]
    private \DateTimeImmutable $delivreLe;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierPdf = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'certificats')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?User $destinataire = null;

    #[ORM\ManyToOne(targetEntity: Cours::class, inversedBy: 'certificats')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Cours $cours = null;

    #[ORM\ManyToOne(targetEntity: Ctf::class, inversedBy: 'certificats')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Ctf $ctf = null;

    #[ORM\ManyToOne(targetEntity: Equipe::class, inversedBy: 'certificats')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Equipe $equipe = null;

    public function __construct()
    {
        $this->type = TypeCertificat::Cours;
        $this->delivreLe = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getType(): TypeCertificat
    {
        return $this->type;
    }

    public function setType(TypeCertificat $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getNomAffiche(): string
    {
        return $this->nomAffiche;
    }

    public function setNomAffiche(string $nomAffiche): static
    {
        $this->nomAffiche = $nomAffiche;

        return $this;
    }

    public function getDelivreLe(): \DateTimeImmutable
    {
        return $this->delivreLe;
    }

    public function getFichierPdf(): ?string
    {
        return $this->fichierPdf;
    }

    public function setFichierPdf(?string $fichierPdf): static
    {
        $this->fichierPdf = $fichierPdf;

        return $this;
    }

    public function getDestinataire(): ?User
    {
        return $this->destinataire;
    }

    public function setDestinataire(?User $destinataire): static
    {
        $this->destinataire = $destinataire;

        return $this;
    }

    public function getCours(): ?Cours
    {
        return $this->cours;
    }

    public function setCours(?Cours $cours): static
    {
        $this->cours = $cours;

        return $this;
    }

    public function getCtf(): ?Ctf
    {
        return $this->ctf;
    }

    public function setCtf(?Ctf $ctf): static
    {
        $this->ctf = $ctf;

        return $this;
    }

    public function getEquipe(): ?Equipe
    {
        return $this->equipe;
    }

    public function setEquipe(?Equipe $equipe): static
    {
        $this->equipe = $equipe;

        return $this;
    }

    public function getTitre(): string
    {
        return $this->cours?->getTitre() ?? $this->ctf?->getTitre() ?? 'Mission CyberDojo';
    }

    public function __toString(): string
    {
        return $this->code;
    }
}
