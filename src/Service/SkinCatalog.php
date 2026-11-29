<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * The skins and their prices, read from the same descriptor the game loads
 * (assets/game/characters/character_1.json). The server decides prices: the
 * browser only displays them.
 */
final class SkinCatalog
{
    /** @var array<string, array{name: string, price: int, shop: bool}>|null */
    private ?array $skins = null;

    public function __construct(
        #[Autowire('%kernel.project_dir%/assets/game/characters/character_1.json')]
        private readonly string $descriptor,
    ) {
    }

    /** @return array<string, array{name: string, price: int, shop: bool}> */
    public function all(): array
    {
        if (null !== $this->skins) {
            return $this->skins;
        }

        $this->skins = [];
        $json = is_file($this->descriptor) ? file_get_contents($this->descriptor) : false;
        $data = false === $json ? null : json_decode($json, true);
        $variants = \is_array($data) && \is_array($data['variants'] ?? null) ? $data['variants'] : [];

        foreach ($variants as $id => $variant) {
            if (!\is_array($variant)) {
                continue;
            }
            $this->skins[(string) $id] = [
                'name' => (string) ($variant['name'] ?? $id),
                'price' => max(0, (int) ($variant['price'] ?? 0)),
                'shop' => (bool) ($variant['shop'] ?? false),
            ];
        }

        return $this->skins;
    }

    public function has(string $id): bool
    {
        return isset($this->all()[$id]);
    }

    public function price(string $id): ?int
    {
        return $this->all()[$id]['price'] ?? null;
    }

    public function isForSale(string $id): bool
    {
        $skin = $this->all()[$id] ?? null;

        return null !== $skin && $skin['shop'] && $skin['price'] > 0;
    }
}
