<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Badge;
use App\Enum\BadgeConditionType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Badge> */
class BadgeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Badge::class);
    }

    /** @return list<Badge> */
    public function findByType(BadgeConditionType $type): array
    {
        /** @var list<Badge> $rows */
        $rows = $this->findBy(['conditionType' => $type], ['seuilPoints' => 'ASC', 'nom' => 'ASC']);

        return $rows;
    }

    /** @return list<Badge> */
    public function findAllOrdered(): array
    {
        /** @var list<Badge> $rows */
        $rows = $this->findBy([], ['seuilPoints' => 'ASC', 'nom' => 'ASC']);

        return $rows;
    }
}
