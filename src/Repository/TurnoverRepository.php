<?php

namespace App\Repository;

use App\Entity\Turnover;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Turnover>
 */
class TurnoverRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Turnover::class);
    }

    /**
     * Calculate the national average turnover for a given date
     */
    public function getNationalAverage(\DateTime $date): float
    {
        $result = $this->createQueryBuilder('t')
            ->select('AVG(t.amount) as average')
            ->where('t.date = :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->getOneOrNullResult();

        return $result['average'] ?? 0.0;
    }

    /**
     * Calculate the regional average turnover for a given date and department
     */
    public function getRegionalAverage(\DateTime $date, string $region): float
    {
        $result = $this->createQueryBuilder('t')
            ->select('AVG(t.amount) as average')
            ->where('t.date = :date')
            ->andWhere('t.dept LIKE :region')
            ->setParameter('date', $date)
            ->setParameter('region', substr($region, 0, 1) . '%') // First digit represents the region
            ->getQuery()
            ->getOneOrNullResult();

        return $result['average'] ?? 0.0;
    }

    /**
     * Calculate the departmental average turnover for a given date and department
     */
    public function getDepartmentalAverage(\DateTime $date, string $dept): float
    {
        $result = $this->createQueryBuilder('t')
            ->select('AVG(t.amount) as average')
            ->where('t.date = :date')
            ->andWhere('t.dept = :dept')
            ->setParameter('date', $date)
            ->setParameter('dept', $dept)
            ->getQuery()
            ->getOneOrNullResult();

        return $result['average'] ?? 0.0;
    }

    /**
     * Get turnover for a specific salon and date
     */
    public function getSalonTurnover(\DateTime $date, Salons $salon): ?float
    {
        $result = $this->createQueryBuilder('t')
            ->select('t.amount')
            ->where('t.date = :date')
            ->andWhere('t.salon_fk = :salon')
            ->setParameter('date', $date)
            ->setParameter('salon', $salon)
            ->getQuery()
            ->getOneOrNullResult();

        return $result['amount'] ?? null;
    }
}
