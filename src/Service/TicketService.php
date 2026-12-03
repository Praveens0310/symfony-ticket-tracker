<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Ticket;

/**
 * Business rules for tickets: creation validation, status transitions
 * and SLA reporting. Kept free of Doctrine so it is unit-testable.
 */
class TicketService
{
    /**
     * Allowed status transitions. A closed ticket can only be reopened;
     * a resolved ticket can be closed or reopened.
     */
    private const TRANSITIONS = [
        'open' => ['in_progress', 'resolved', 'closed'],
        'in_progress' => ['open', 'resolved', 'closed'],
        'resolved' => ['open', 'closed'],
        'closed' => ['open'],
    ];

    /**
     * @param array<string, mixed> $data
     *
     * @throws \InvalidArgumentException on invalid input
     */
    public function createTicket(array $data): Ticket
    {
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Title must not be empty.');
        }
        if (\strlen($title) > 255) {
            throw new \InvalidArgumentException('Title must be 255 characters or fewer.');
        }

        $status = (string) ($data['status'] ?? 'open');
        $priority = (string) ($data['priority'] ?? 'medium');
        $category = (string) ($data['category'] ?? 'technical');

        if (!\in_array($status, Ticket::STATUSES, true)) {
            throw new \InvalidArgumentException(\sprintf('Invalid status "%s".', $status));
        }
        if (!\in_array($priority, Ticket::PRIORITIES, true)) {
            throw new \InvalidArgumentException(\sprintf('Invalid priority "%s".', $priority));
        }
        if (!\in_array($category, Ticket::CATEGORIES, true)) {
            throw new \InvalidArgumentException(\sprintf('Invalid category "%s".', $category));
        }

        $ticket = new Ticket();
        $ticket->setTitle($title);
        $ticket->setDescription(isset($data['description']) ? (string) $data['description'] : null);
        $ticket->setStatus($status);
        $ticket->setPriority($priority);
        $ticket->setCategory($category);

        return $ticket;
    }

    /** @throws \InvalidArgumentException on an illegal transition */
    public function changeStatus(Ticket $ticket, string $newStatus): void
    {
        if (!\in_array($newStatus, Ticket::STATUSES, true)) {
            throw new \InvalidArgumentException(\sprintf('Invalid status "%s".', $newStatus));
        }

        $current = $ticket->getStatus();
        if ($newStatus !== $current && !\in_array($newStatus, self::TRANSITIONS[$current], true)) {
            throw new \InvalidArgumentException(
                \sprintf('Cannot move a ticket from "%s" to "%s".', $current, $newStatus)
            );
        }

        $ticket->setStatus($newStatus);

        if (\in_array($newStatus, ['resolved', 'closed'], true)) {
            $ticket->setResolvedAt(new \DateTimeImmutable());
        } else {
            $ticket->setResolvedAt(null);
        }
    }

    /**
     * True when a ticket is still open and older than the SLA window.
     * Resolved/closed tickets never breach, however old they are.
     */
    public function isSlaBreached(Ticket $ticket, int $slaHours = 48): bool
    {
        if (\in_array($ticket->getStatus(), ['resolved', 'closed'], true)) {
            return false;
        }

        $ageSeconds = time() - $ticket->getCreatedAt()->getTimestamp();

        return $ageSeconds > $slaHours * 3600;
    }

    /**
     * @param Ticket[] $tickets
     *
     * @return array{total: int, byStatus: array<string, int>, byPriority: array<string, int>}
     */
    public function summarize(array $tickets): array
    {
        $byStatus = array_fill_keys(Ticket::STATUSES, 0);
        $byPriority = array_fill_keys(Ticket::PRIORITIES, 0);

        foreach ($tickets as $ticket) {
            ++$byStatus[$ticket->getStatus()];
            ++$byPriority[$ticket->getPriority()];
        }

        return [
            'total' => \count($tickets),
            'byStatus' => $byStatus,
            'byPriority' => $byPriority,
        ];
    }
}
