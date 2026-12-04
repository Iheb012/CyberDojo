<?php

namespace App\Service\Ctf;

use App\Entity\CtfFichier;
use App\Exception\CtfException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Stockage des documents des épreuves hors de la racine web (var/ctf-files).
 * Les noms de stockage sont aléatoires ; le nom d'origine n'est utilisé que pour le téléchargement.
 */
final class FichierService
{
    public const TAILLE_MAX = 10 * 1024 * 1024;
    public const MAX_PAR_DEFI = 5;

    /** Extensions acceptées pour les artéfacts CTF. */
    private const EXTENSIONS = [
        'zip', 'tar', 'gz', 'tgz', '7z', 'rar',
        'txt', 'md', 'csv', 'json', 'log', 'conf', 'env', 'html', 'htm', 'js', 'css',
        'py', 'php', 'c', 'h', 'sh', 'ps1', 'java',
        'pcap', 'pcapng', 'cap', 'bin', 'elf', 'img', 'iso',
        'png', 'jpg', 'jpeg', 'gif', 'bmp', 'webp', 'pdf', 'mp3', 'wav',
    ];

    public function __construct(
        #[Autowire('%kernel.project_dir%/var/ctf-files')]
        private readonly string $dossier,
    ) {
    }

    public function depuisUpload(UploadedFile $upload): CtfFichier
    {
        if (!$upload->isValid()) {
            throw new CtfException('Le fichier n’a pas pu être téléversé.', 422);
        }

        $taille = (int) ($upload->getSize() ?? 0);
        if ($taille <= 0) {
            throw new CtfException('Le fichier est vide.', 422);
        }
        if ($taille > self::TAILLE_MAX) {
            throw new CtfException('Chaque fichier est limité à 10 Mo.', 422);
        }

        $extension = strtolower($upload->getClientOriginalExtension());
        if (!\in_array($extension, self::EXTENSIONS, true)) {
            throw new CtfException(\sprintf('Extension « %s » refusée pour un document de défi.', $extension ?: '?'), 422);
        }

        $this->preparerDossier();
        $nomStocke = bin2hex(random_bytes(16)).'.'.$extension;
        $upload->move($this->dossier, $nomStocke);

        return (new CtfFichier())
            ->setNomOriginal($this->nomSain($upload->getClientOriginalName()))
            ->setNomStocke($nomStocke)
            ->setTaille($taille)
            ->setMime($upload->getMimeType() ?: 'application/octet-stream');
    }

    /** Installe un document déjà présent sur le disque (jeu de données de démonstration). */
    public function installerDepuis(string $cheminSource, ?string $nomOriginal = null): CtfFichier
    {
        if (!is_file($cheminSource)) {
            throw new CtfException(\sprintf('Document source introuvable : %s', basename($cheminSource)), 500);
        }

        $this->preparerDossier();
        $nomOriginal ??= basename($cheminSource);
        $extension = strtolower(pathinfo($nomOriginal, \PATHINFO_EXTENSION));
        $nomStocke = bin2hex(random_bytes(16)).'.'.$extension;
        copy($cheminSource, $this->dossier.'/'.$nomStocke);

        return (new CtfFichier())
            ->setNomOriginal($nomOriginal)
            ->setNomStocke($nomStocke)
            ->setTaille((int) filesize($this->dossier.'/'.$nomStocke))
            ->setMime((string) (mime_content_type($this->dossier.'/'.$nomStocke) ?: 'application/octet-stream'));
    }

    public function chemin(CtfFichier $fichier): string
    {
        return $this->dossier.'/'.basename($fichier->getNomStocke());
    }

    public function dossier(): string
    {
        return $this->dossier;
    }

    private function preparerDossier(): void
    {
        if (!is_dir($this->dossier) && !mkdir($this->dossier, 0775, true) && !is_dir($this->dossier)) {
            throw new CtfException('Impossible de préparer le dossier des documents.', 500);
        }
    }

    private function nomSain(string $nom): string
    {
        $nom = preg_replace('/[^\p{L}\p{N}._\- ()]+/u', '_', basename($nom)) ?? 'document';

        return mb_substr(trim($nom), 0, 170) ?: 'document';
    }
}
