<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class SecureUploadService
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/uploads/challenges')]
        private readonly string $challengeDirectory,
        #[Autowire('%kernel.project_dir%/public/uploads/badges')]
        private readonly string $badgeDirectory,
    ) {
    }

    /** @return array{0: string, 1: string} */
    public function storeChallengeFile(UploadedFile $file): array
    {
        $extension = $this->assertAllowed($file, [
            'pdf' => ['application/pdf'],
            'zip' => ['application/zip', 'application/x-zip-compressed'],
            'txt' => ['text/plain'],
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'webp' => ['image/webp'],
        ], 8_000_000);

        $this->ensureDirectory($this->challengeDirectory);
        $stored = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move($this->challengeDirectory, $stored);

        return [$stored, $this->safeOriginalName($file->getClientOriginalName(), $extension)];
    }

    /**
     * Enregistre un fichier généré côté serveur (ex: seeding/fixtures CTF)
     * dans le répertoire sécurisé des challenges.
     *
     * @return array{0: string, 1: string}
     */
    public function storeGeneratedChallengeFile(string $contents, string $originalName): array
    {
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($extension, ['txt', 'zip', 'png', 'jpg', 'webp', 'pdf'], true)) {
            throw new \RuntimeException('Extension de fichier généré non autorisée : '.$extension);
        }

        $this->ensureDirectory($this->challengeDirectory);
        $stored = bin2hex(random_bytes(16)).'.'.$extension;
        $target = $this->challengeDirectory.\DIRECTORY_SEPARATOR.$stored;
        if (file_put_contents($target, $contents) === false) {
            throw new \RuntimeException('Impossible d\'écrire le fichier généré.');
        }

        return [$stored, $this->safeOriginalName($originalName, $extension)];
    }

    public function storeBadgeImage(UploadedFile $file): string
    {
        $extension = $this->assertAllowed($file, [
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'webp' => ['image/webp'],
        ], 2_000_000);

        $this->ensureDirectory($this->badgeDirectory);
        $stored = bin2hex(random_bytes(16)).'.'.$extension;
        $file->move($this->badgeDirectory, $stored);

        return 'uploads/badges/'.$stored;
    }

    public function challengeAbsolutePath(string $storedName): string
    {
        $directory = realpath($this->challengeDirectory);
        $path = realpath($this->challengeDirectory.\DIRECTORY_SEPARATOR.$storedName);
        if ($directory === false || $path === false || !str_starts_with($path, $directory.\DIRECTORY_SEPARATOR)) {
            throw new \RuntimeException('Fichier introuvable.');
        }

        return $path;
    }

    public function deleteChallengeFile(?string $storedName): void
    {
        if ($storedName === null || $storedName === '') {
            return;
        }

        $path = $this->challengeDirectory.\DIRECTORY_SEPARATOR.$storedName;
        if (is_file($path)) {
            unlink($path);
        }
    }

    public function deleteBadgeImage(?string $publicPath): void
    {
        if ($publicPath === null || !str_starts_with($publicPath, 'uploads/badges/')) {
            return;
        }

        $path = $this->badgeDirectory.\DIRECTORY_SEPARATOR.basename($publicPath);
        if (is_file($path)) {
            unlink($path);
        }
    }

    /**
     * @param array<string, list<string>> $allowed
     */
    private function assertAllowed(UploadedFile $file, array $allowed, int $maxBytes): string
    {
        if ($file->getSize() === false || $file->getSize() > $maxBytes) {
            throw new \RuntimeException('Fichier trop volumineux.');
        }

        $mime = (string) $file->getMimeType();
        foreach ($allowed as $extension => $mimes) {
            if (in_array($mime, $mimes, true)) {
                return $extension;
            }
        }

        throw new \RuntimeException('Type de fichier non autorisé.');
    }

    private function safeOriginalName(string $original, string $extension): string
    {
        $base = pathinfo($original, PATHINFO_FILENAME);
        $base = preg_replace('/[^A-Za-z0-9_-]/', '_', $base) ?: 'piece-jointe';

        return mb_substr($base, 0, 80).'.'.$extension;
    }

    private function ensureDirectory(string $directory): void
    {
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Impossible de créer le dossier d\'upload.');
        }
    }
}
