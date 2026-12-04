<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/** Données saisies pour construire une mission ; validées avant toute écriture en base. */
final class CtfDraft
{
    #[Assert\Callback]
    public function validerDates(\Symfony\Component\Validator\Context\ExecutionContextInterface $context): void
    {
        if (null !== $this->finLe && $this->finLe <= new \DateTimeImmutable()) {
            $context->buildViolation('La fin doit être dans le futur.')->atPath('finLe')->addViolation();
        }
    }

    public const MAX_DEFIS = 12;

    #[Assert\NotBlank(message: 'Donnez un titre à la mission.')]
    #[Assert\Length(min: 3, max: 80, minMessage: 'Au moins {{ limit }} caractères.', maxMessage: 'Au plus {{ limit }} caractères.')]
    public string $titre = '';

    #[Assert\Length(max: 500)]
    public string $description = '';

    #[Assert\Choice(choices: [1, 2, 3, 4], message: 'Choisissez de 1 à 4 agents.')]
    public int $agentsMin = 1;

    /** Début de la CTF ; vide = elle commence dès sa publication. */
    public ?\DateTimeImmutable $debutLe = null;

    /** Fin de la CTF ; vide = sans limite de temps. */
    #[Assert\GreaterThan(propertyPath: 'debutLe', message: 'La fin doit être après le début.')]
    public ?\DateTimeImmutable $finLe = null;

    /** @var list<DefiDraft> */
    #[Assert\Count(min: 1, max: self::MAX_DEFIS, minMessage: 'Ajoutez au moins un défi.', maxMessage: 'Une mission contient au plus {{ limit }} défis.')]
    #[Assert\Valid]
    public array $defis = [];
}
