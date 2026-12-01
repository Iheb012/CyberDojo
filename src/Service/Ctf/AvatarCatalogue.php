<?php

namespace App\Service\Ctf;

/**
 * Préréglages d'avatars (« Cipher » est celui de la maquette). Le rendu est un sprite pixel-art
 * 24×24 généré côté serveur à partir d'une liste blanche : aucune donnée utilisateur dans le SVG.
 */
final class AvatarCatalogue
{
    public const DEFAUT = 'cipher';

    /** h = capuche, d = tissu sombre, v = visière */
    private const PRESETS = [
        'cipher' => ['Cipher', '#1f4f66', '#143645', '#35e6ee'],
        'phantom' => ['Phantom', '#5a2f8c', '#3a1c63', '#ff6ad5'],
        'viper' => ['Viper', '#1f6b3a', '#134625', '#9dff4a'],
        'ember' => ['Ember', '#8c3b1f', '#5c2512', '#ffb347'],
        'glacier' => ['Glacier', '#3a5a8c', '#243a5e', '#bfe3ff'],
        'crimson' => ['Crimson', '#8c1f3a', '#5c1226', '#ff5a6e'],
        'gold' => ['Gold', '#7a6a1f', '#4f4412', '#ffe45a'],
        'shadow' => ['Shadow', '#3b3b4a', '#23232e', '#c7c7ff'],
    ];

    /** h/H capuche, f visage, v visière, w reflet, b/B corps, z fermeture, « . » transparent. */
    private const SPRITE = [
        '........hhhhhhhh........', '......hhHHHHHHhhhh......', '.....hhHHhhhhhhHHhh.....', '....hhHhhhhhhhhhhHhh....',
        '...hhHhhffffffffhhHhh...', '...hhhhffffffffffhhhh...', '..hhhhfvvvvvvvvvvfhhhh..', '..hhhhfvwwvvvvvvvfhhhh..',
        '..hhhhfvvvvvvvvvvfhhhh..', '..hhhhffffffffffffhhhh..', '..hhhhhffffffffffhhhhh..', '...hhhhhdffffffdhhhhh...',
        '...hhhhhhdddddddhhhhhh..', '..hhhhhhhhddddhhhhhhhh..', '.hhhhhhhhhhhhhhhhhhhhhh.', 'hhHbbbbhhhhhhhhhhbbbbHhh',
        'hhbbbbbbbbzzzzbbbbbbbbhh', 'hbbbbbbbbbbzzbbbbbbbbbbh', 'bbbbbbbbbbbbzzbbbbbbbbbb', 'bbbbBBbbbbbzzbbbbbBBbbbb',
        'bbbBBBbbbbbzzbbbbbBBBbbb', 'bbBBBBBbbbbzzbbbbbBBBBBb', 'bbBBBBBBBbbbbbbbbbBBBBBB', 'BBBBBBBBBBBBBBBBBBBBBBBB',
    ];

    /** @return array<string, string> id => libellé */
    public function liste(): array
    {
        return array_map(static fn (array $p): string => $p[0], self::PRESETS);
    }

    public function existe(string $id): bool
    {
        return isset(self::PRESETS[$id]);
    }

    public function svg(string $id): string
    {
        [$nom, $h, $d, $v] = self::PRESETS[$id] ?? self::PRESETS[self::DEFAUT];
        $palette = [
            'h' => $h, 'H' => $this->nuance($h, 0.35), 'd' => $d, 'f' => '#05070f', 'v' => $v,
            'w' => '#ffffffcc', 'b' => $d, 'B' => $this->nuance($d, -0.4), 'z' => $v,
        ];

        $rects = '';
        foreach (self::SPRITE as $y => $ligne) {
            $largeur = \strlen($ligne);
            for ($x = 0; $x < $largeur;) {
                $c = $ligne[$x];
                $fin = $x;
                while ($fin < $largeur && $ligne[$fin] === $c) {
                    ++$fin;
                }
                if (isset($palette[$c])) {
                    $rects .= \sprintf('<rect x="%d" y="%d" width="%d" height="1" fill="%s"/>', $x, $y, $fin - $x, $palette[$c]);
                }
                $x = $fin;
            }
        }

        return \sprintf('<svg viewBox="0 0 24 24" shape-rendering="crispEdges" role="img" aria-label="Avatar %s">%s</svg>', $nom, $rects);
    }

    /** Éclaircit (> 0) ou assombrit (< 0) une couleur #rrggbb. */
    private function nuance(string $hex, float $ratio): string
    {
        $n = hexdec(ltrim($hex, '#'));
        $canaux = [($n >> 16) & 255, ($n >> 8) & 255, $n & 255];
        $canaux = array_map(static fn (int $c): int => (int) max(0, min(255, round($ratio < 0 ? $c * (1 + $ratio) : $c + (255 - $c) * $ratio))), $canaux);

        return \sprintf('#%02x%02x%02x', ...$canaux);
    }
}
