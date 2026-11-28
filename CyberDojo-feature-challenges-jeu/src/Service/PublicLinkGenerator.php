<?php

namespace App\Service;

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Construit les liens envoyés par e-mail.
 *
 * Quand PUBLIC_APP_URL est renseignée (adresse LAN ou domaine public), le lien
 * est utilisable depuis un téléphone qui n'a pas accès à « localhost ». Sans
 * configuration, Symfony utilise l'hôte de la requête courante.
 */
final class PublicLinkGenerator
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly ?string $publicUrl = null,
    ) {
    }

    /** @param array<string, mixed> $parameters */
    public function absolute(string $route, array $parameters = []): string
    {
        $base = rtrim($this->publicUrl ?? '', '/');
        if ($base === '') {
            return $this->urlGenerator->generate($route, $parameters, UrlGeneratorInterface::ABSOLUTE_URL);
        }

        return $base.$this->urlGenerator->generate($route, $parameters, UrlGeneratorInterface::ABSOLUTE_PATH);
    }
}
