<?php

namespace App\Service;

use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

/** Coins, owned skins and the equipped skin of a player. The server is the only authority. */
final class WalletService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SkinCatalog $skins,
    ) {
    }

    /** @return array{coins: int, points: int, ownedSkins: list<string>, selectedSkin: ?string} */
    public function profile(User $user): array
    {
        $owned = array_values(array_filter(
            $user->getOwnedSkins(),
            fn (string $id): bool => $this->skins->has($id),
        ));
        $selected = $user->getSelectedSkin();
        if (null !== $selected && !$this->canUse($user, $selected)) {
            $selected = null;
        }

        return [
            'coins' => $user->getCoins(),
            'points' => $user->getPoints(),
            'ownedSkins' => $owned,
            'selectedSkin' => $selected,
        ];
    }

    /** Free skins are always usable; the others must have been bought. */
    public function canUse(User $user, string $id): bool
    {
        $price = $this->skins->price($id);

        return null !== $price && (0 === $price || $user->ownsSkin($id));
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function buy(User $user, string $id): array
    {
        $price = $this->skins->price($id);
        if (null === $price) {
            return ['ok' => false, 'status' => 404, 'error' => 'Skin inconnu.'];
        }
        if (0 === $price) {
            return ['ok' => true, 'status' => 200];
        }
        if (!$this->skins->isForSale($id)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Ce skin n\'est pas en vente.'];
        }

        // The row is locked so two quick clicks cannot spend the same coins twice.
        return $this->entityManager->wrapInTransaction(function () use ($user, $id, $price): array {
            $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);

            if ($user->ownsSkin($id)) {
                return ['ok' => true, 'status' => 200];
            }
            if ($user->getCoins() < $price) {
                return ['ok' => false, 'status' => 402, 'error' => 'Pas assez de pièces.'];
            }

            $user->setCoins($user->getCoins() - $price);
            $user->addOwnedSkin($id);

            return ['ok' => true, 'status' => 200];
        });
    }

    /** @return array{ok: bool, status: int, error?: string} */
    public function select(User $user, string $id): array
    {
        if (!$this->skins->has($id)) {
            return ['ok' => false, 'status' => 404, 'error' => 'Skin inconnu.'];
        }
        if (!$this->canUse($user, $id)) {
            return ['ok' => false, 'status' => 403, 'error' => 'Skin non possédé.'];
        }

        $user->setSelectedSkin($id);
        $this->entityManager->flush();

        return ['ok' => true, 'status' => 200];
    }
}
