<?php

namespace App\Twig;

use App\Entity\ProfilCtf;
use App\Service\Ctf\AvatarCatalogue;
use Symfony\Component\Asset\Packages;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Fonctions Twig du terminal CTF : rendu de l'avatar et durées lisibles. */
final class CtfExtension extends AbstractExtension
{
    public function __construct(
        private readonly AvatarCatalogue $avatars,
        private readonly Packages $packages,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('ctf_avatar', $this->avatar(...), ['is_safe' => ['html']]),
            new TwigFunction('ctf_avatar_preset', $this->avatars->svg(...), ['is_safe' => ['html']]),
            new TwigFunction('ctf_countdown', $this->countdown(...)),
        ];
    }

    /** Photo importée si elle existe, sinon sprite du préréglage choisi. */
    public function avatar(ProfilCtf $profil): string
    {
        $photo = $profil->getPhoto();
        if (null !== $photo) {
            $url = $this->packages->getUrl('uploads/ctf-avatars/'.$photo);

            return \sprintf('<img src="%s" alt="Photo de %s">', htmlspecialchars($url, \ENT_QUOTES), htmlspecialchars($profil->nomComplet(), \ENT_QUOTES));
        }

        return $this->avatars->svg($profil->getAvatar());
    }

    /** Secondes restantes jusqu'à la date donnée (0 si passée, null si sans limite). */
    public function countdown(?\DateTimeImmutable $fin): ?int
    {
        return null === $fin ? null : max(0, $fin->getTimestamp() - time());
    }
}
