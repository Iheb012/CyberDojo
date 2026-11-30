<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Game state of a player: shop coins, owned skins and the equipped skin.
 * Add `use GameProfileTrait;` inside the User class.
 *
 * Coins are the shop currency. User::$points is the score (flags solved,
 * minus the cost of hints). New accounts start with 500 coins.
 */
trait GameProfileTrait
{
    #[ORM\Column(options: ['default' => 500])]
    private int $coins = 500;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON)]
    private array $ownedSkins = [];

    #[ORM\Column(length: 50, nullable: true)]
    private ?string $selectedSkin = null;

    public function getCoins(): int
    {
        return $this->coins;
    }

    public function setCoins(int $coins): static
    {
        $this->coins = max(0, $coins);

        return $this;
    }

    public function addCoins(int $amount): static
    {
        return $this->setCoins($this->coins + $amount);
    }

    /** @return list<string> */
    public function getOwnedSkins(): array
    {
        return array_values(array_unique(array_map('strval', $this->ownedSkins)));
    }

    public function ownsSkin(string $id): bool
    {
        return \in_array($id, $this->ownedSkins, true);
    }

    public function addOwnedSkin(string $id): static
    {
        if (!$this->ownsSkin($id)) {
            $this->ownedSkins[] = $id;
        }

        return $this;
    }

    public function resetSkins(): static
    {
        $this->ownedSkins = [];
        $this->selectedSkin = null;

        return $this;
    }

    public function getSelectedSkin(): ?string
    {
        return $this->selectedSkin;
    }

    public function setSelectedSkin(?string $selectedSkin): static
    {
        $this->selectedSkin = $selectedSkin;

        return $this;
    }
}
