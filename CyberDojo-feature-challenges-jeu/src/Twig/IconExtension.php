<?php

namespace App\Twig;

use App\Entity\Ctf;
use Symfony\Component\Routing\Exception\RouteNotFoundException;
use Symfony\Component\Routing\RouterInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/** Icônes SVG inline : nettes sur écran, sans dépendance réseau ni police externe. */
final class IconExtension extends AbstractExtension
{
    public function __construct(private readonly RouterInterface $router)
    {
    }

    private const PATHS = [
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'target' => '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>',
        'terminal' => '<rect x="2" y="3" width="20" height="18" rx="2"/><path d="m6 9 3 3-3 3"/><path d="M12 15h5"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'radar' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/><path d="M11 8v3l2 2"/>',
        'flask' => '<path d="M9 3h6"/><path d="M10 3v6l-5 10a2 2 0 0 0 2 3h10a2 2 0 0 0 2-3l-5-10V3"/><path d="M7 15h10"/>',
        'trophy' => '<path d="M7 4h10v5a5 5 0 0 1-10 0V4Z"/><path d="M7 6H4v2a3 3 0 0 0 3 3"/><path d="M17 6h3v2a3 3 0 0 1-3 3"/><path d="M12 14v4"/><path d="M8 21h8"/><path d="M10 18h4v3h-4z"/>',
        'skull' => '<path d="M12 2a8 8 0 0 0-8 8c0 3 1.5 5 4 6v3h8v-3c2.5-1 4-3 4-6a8 8 0 0 0-8-8Z"/><circle cx="9" cy="11" r="1.5"/><circle cx="15" cy="11" r="1.5"/><path d="M10 19v-3m4 3v-3"/>',
        'signal' => '<path d="M4 18h2v3H4zM9 13h2v8H9zM14 8h2v13h-2zM19 3h2v18h-2z"/>',
        'puzzle' => '<path d="M10 3h4v2a2 2 0 1 0 4 0h3v5h-2a2 2 0 1 0 0 4h2v5h-5v-2a2 2 0 1 0-4 0v2H6v-5h2a2 2 0 1 0 0-4H6V5h4V3Z"/>',
        'chart' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'team' => '<circle cx="9" cy="8" r="3"/><path d="M3 20a6 6 0 0 1 12 0"/><path d="M16 6a3 3 0 0 1 0 6"/><path d="M18 14a6 6 0 0 1 3 5"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m3 6 9 7 9-7"/>',
        'check' => '<path d="m4 12 5 5L20 6"/>',
        'plus' => '<path d="M12 4v16M4 12h16"/>',
        'desktop' => '<rect x="2" y="3" width="20" height="14" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
        'book' => '<path d="M4 5a2 2 0 0 1 2-2h13v18H6a2 2 0 0 1-2-2Z"/><path d="M8 7h7M8 11h7"/>',
        'ranking' => '<path d="M4 20h16"/><rect x="5" y="11" width="4" height="9"/><rect x="10" y="6" width="4" height="14"/><rect x="15" y="14" width="4" height="6"/>',
        'certificate' => '<circle cx="12" cy="9" r="5"/><path d="M8 13v8l4-2 4 2v-8"/><path d="m12 6 1 2 2 .5-2 1-1 2-1-2-2-1 2-.5Z"/>',
        'logout' => '<path d="M10 4H5v16h5"/><path d="M14 8l4 4-4 4"/><path d="M18 12H9"/>',
        'wifi' => '<path d="M5 12a10 10 0 0 1 14 0"/><path d="M8 15a6 6 0 0 1 8 0"/><circle cx="12" cy="19" r="1"/>',
        'palette' => '<path d="M12 3a9 9 0 1 0 0 18h1.5a2.5 2.5 0 0 0 0-5H13a2 2 0 0 1 0-4h5a3 3 0 0 0 3-3A6 6 0 0 0 12 3Z"/><circle cx="7.5" cy="11" r="1"/><circle cx="10" cy="7" r="1"/><circle cx="15" cy="7" r="1"/>',
    ];

    /** @var array<string, string> */
    private const CTF_ICONS = [
        '🛡️' => 'shield',
        '🎯' => 'target',
        '💻' => 'terminal',
        '🔐' => 'lock',
        '🕵️' => 'radar',
        '🧪' => 'flask',
        '🏆' => 'trophy',
        '☠️' => 'skull',
        '📡' => 'signal',
        '🧩' => 'puzzle',
    ];

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cd_icon', [$this, 'icon'], ['is_safe' => ['html']]),
            new TwigFunction('cd_ctf_icon', [$this, 'ctfIcon'], ['is_safe' => ['html']]),
            new TwigFunction('cd_path', [$this, 'safePath']),
        ];
    }

    /**
     * Chemin d'une route optionnelle : permet au bureau d'afficher ses raccourcis
     * même lorsque les pages CTF associées ne sont pas encore enregistrées.
     */
    public function safePath(string $routeName, string $fallback = ''): string
    {
        try {
            return $this->router->generate($routeName);
        } catch (RouteNotFoundException) {
            return $fallback;
        }
    }

    public function icon(string $name, string $class = 'cd-icon'): string
    {
        $paths = self::PATHS[$name] ?? self::PATHS['shield'];

        return sprintf(
            '<svg class="%s" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" '
            .'stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
            htmlspecialchars($class, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'),
            $paths,
        );
    }

    public function ctfIcon(string $icone): string
    {
        $name = self::CTF_ICONS[$icone] ?? 'shield';
        if (!\in_array($icone, Ctf::ICONES, true)) {
            $name = 'shield';
        }

        return $this->icon($name, 'cd-icon cd-icon-ctf');
    }
}
