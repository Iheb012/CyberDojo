<?php

namespace App\Repository;

use App\Entity\Module;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Module>
 */
class ModuleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Module::class);
    }

    /**
     * Modules drawn in a course room: the room comes from the category of the
     * module's course (Category::$salle), the position from Module::$slot.
     *
     * @return list<Module>
     */
    public function findForRoom(string $salle): array
    {
        return $this->createQueryBuilder('m')
            ->innerJoin('m.course', 'c')
            ->innerJoin('c.category', 'cat')
            ->andWhere('cat.salle = :salle')
            ->andWhere('m.slot IS NOT NULL')
            ->andWhere('c.publie = true')
            ->setParameter('salle', $salle)
            ->orderBy('m.slot', 'ASC')
            ->getQuery()
            ->getResult();
    }

//    /**
//     * @return Module[] Returns an array of Module objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('m.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Module
//    {
//        return $this->createQueryBuilder('m')
//            ->andWhere('m.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }
}
