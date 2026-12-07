<?php

namespace App\Entity;

use App\Repository\LabRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * A timed lab attached to a course module. It unlocks once the player solved
 * every challenge of the module and has to be finished before the time limit.
 *
 * Two kinds, none of them needs a server paid by the project:
 *  - "simulated": runs in the game window (assets/game/lab-shell.js), the
 *    scenario is JSON stored in $scenario. Each session gets its own flag.
 *  - "docker": the player downloads a docker-compose file ($fichierCompose,
 *    under public/labs/) and runs it on their own machine. The flag is the
 *    one hashed in $flagHash.
 */
#[ORM\Entity(repositoryClass: LabRepository::class)]
class Lab
{
    public const TYPE_SIMULATED = 'simulated';
    public const TYPE_DOCKER = 'docker';

    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 160)]
    private string $titre = '';

    #[ORM\Column(type: Types::TEXT)]
    private string $description = '';

    #[ORM\Column(length: 20)]
    private string $type = self::TYPE_SIMULATED;

    #[ORM\Column(options: ['default' => 900])]
    private int $dureeSecondes = 900;

    #[ORM\Column(options: ['default' => 30])]
    private int $points = 30;

    /** Docker labs only: the flag to find, stored hashed. */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $flagHash = null;

    /** Simulated labs only: JSON scenario (see docs/courses-and-labs.md). */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $scenario = null;

    /** Docker labs only: path under public/labs/, e.g. "web-hidden-files/docker-compose.yml". */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $fichierCompose = null;

    #[ORM\Column(options: ['default' => 0])]
    private int $ordre = 0;

    #[ORM\Column(options: ['default' => true])]
    private bool $actif = true;

    #[ORM\ManyToOne(inversedBy: 'labs')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Module $module = null;

    public function getId(): ?int { return $this->id; }

    public function getTitre(): string { return $this->titre; }
    public function setTitre(string $titre): static { $this->titre = $titre; return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): static
    {
        $this->type = $type === self::TYPE_DOCKER ? self::TYPE_DOCKER : self::TYPE_SIMULATED;

        return $this;
    }
    public function isSimulated(): bool { return $this->type === self::TYPE_SIMULATED; }
    public function isDocker(): bool { return $this->type === self::TYPE_DOCKER; }

    public function getDureeSecondes(): int { return $this->dureeSecondes; }
    public function setDureeSecondes(int $dureeSecondes): static { $this->dureeSecondes = max(60, $dureeSecondes); return $this; }

    public function getPoints(): int { return $this->points; }
    public function setPoints(int $points): static { $this->points = max(0, $points); return $this; }

    public function getFlagHash(): ?string { return $this->flagHash; }
    public function setFlagHash(?string $flagHash): static { $this->flagHash = $flagHash; return $this; }

    public function getScenario(): ?string { return $this->scenario; }
    public function setScenario(?string $scenario): static { $this->scenario = $scenario; return $this; }

    public function getFichierCompose(): ?string { return $this->fichierCompose; }
    public function setFichierCompose(?string $fichierCompose): static { $this->fichierCompose = $fichierCompose; return $this; }

    public function getOrdre(): int { return $this->ordre; }
    public function setOrdre(int $ordre): static { $this->ordre = $ordre; return $this; }

    public function isActif(): bool { return $this->actif; }
    public function setActif(bool $actif): static { $this->actif = $actif; return $this; }

    public function getModule(): ?Module { return $this->module; }
    public function setModule(?Module $module): static { $this->module = $module; return $this; }
}
