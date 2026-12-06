<?php

namespace App\Dto;

use App\Enum\CtfCategorie;
use App\Enum\CtfDifficulte;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\Validator\Constraints as Assert;

/** Un défi en cours de saisie dans le formulaire « Création des défis ». */
final class DefiDraft
{
    #[Assert\NotBlank(message: 'Donnez un titre au défi.')]
    #[Assert\Length(min: 3, max: 80, minMessage: 'Au moins {{ limit }} caractères.', maxMessage: 'Au plus {{ limit }} caractères.')]
    public string $titre = '';

    #[Assert\NotNull(message: 'Choisissez une catégorie.')]
    public ?CtfCategorie $categorie = CtfCategorie::Web;

    public CtfDifficulte $difficulte = CtfDifficulte::Facile;

    #[Assert\Length(max: 40)]
    public string $auteur = '';

    #[Assert\NotBlank(message: 'L’énoncé est obligatoire.')]
    #[Assert\Length(min: 20, max: 4000, minMessage: 'Un énoncé CTF complet fait au moins {{ limit }} caractères.')]
    public string $enonce = '';

    #[Assert\NotBlank(message: 'Le flag est obligatoire.')]
    #[Assert\Length(min: 4, max: 120, minMessage: 'Un flag doit faire au moins {{ limit }} caractères.', maxMessage: 'Au plus {{ limit }} caractères.')]
    public string $flag = '';

    /** @var list<UploadedFile> Documents joints à l'épreuve. */
    #[Assert\Count(max: 5, maxMessage: 'Au plus {{ limit }} documents par épreuve.')]
    #[Assert\All([
        new Assert\File(maxSize: '10M', maxSizeMessage: 'Chaque document est limité à 10 Mo.'),
    ])]
    public array $fichiers = [];
}
