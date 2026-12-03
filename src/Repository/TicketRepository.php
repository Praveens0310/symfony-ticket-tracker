<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Ticket;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ticket>
 */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    /**
     * Filtered ticket list used by both the web UI and the REST API.
     * All filters are optional; results are newest first.
     *
     * @return Ticket[]
     */
    public function findFiltered(?string $status = null, ?string $priority = null, ?string $search = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->orderBy('t.createdAt', 'DESC')
            ->addOrderBy('t.id', 'DESC');

        if ($status !== null && $status !== '') {
            $qb->andWhere('t.status = :status')->setParameter('status', $status);
        }

        if ($priority !== null && $priority !== '') {
            $qb->andWhere('t.priority = :priority')->setParameter('priority', $priority);
        }

        if ($search !== null && $search !== '') {
            $qb->andWhere('t.title LIKE :search OR t.description LIKE :search')
                ->setParameter('search', '%'.$search.'%');
        }

        return $qb->getQuery()->getResult();
    }

    /** @return array<string, int> counts keyed by status */
    public function countByStatus(): array
    {
        $rows = $this->createQueryBuilder('t')
            ->select('t.status, COUNT(t.id) AS c')
            ->groupBy('t.status')
            ->getQuery()
            ->getResult();

        $counts = array_fill_keys(Ticket::STATUSES, 0);
        foreach ($rows as $row) {
            $counts[$row['status']] = (int) $row['c'];
        }

        return $counts;
    }
}
