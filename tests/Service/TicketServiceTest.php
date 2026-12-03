<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Ticket;
use App\Service\TicketService;
use PHPUnit\Framework\TestCase;

final class TicketServiceTest extends TestCase
{
    private TicketService $service;

    protected function setUp(): void
    {
        $this->service = new TicketService();
    }

    public function testCreateTicketAppliesDefaults(): void
    {
        $ticket = $this->service->createTicket(['title' => 'Checkout page times out']);

        $this->assertSame('open', $ticket->getStatus());
        $this->assertSame('medium', $ticket->getPriority());
        $this->assertSame('technical', $ticket->getCategory());
        $this->assertNotNull($ticket->getCreatedAt());
        $this->assertNotNull($ticket->getUpdatedAt());
        $this->assertNull($ticket->getResolvedAt());
    }

    public function testCreateTicketRejectsEmptyTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Title must not be empty');

        $this->service->createTicket(['title' => '   ']);
    }

    public function testCreateTicketRejectsInvalidStatus(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->createTicket(['title' => 'x', 'status' => 'waiting']);
    }

    public function testCreateTicketRejectsInvalidPriority(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->createTicket(['title' => 'x', 'priority' => 'urgent']);
    }

    public function testChangeStatusAllowsOpenToInProgress(): void
    {
        $ticket = $this->service->createTicket(['title' => 'x']);

        $this->service->changeStatus($ticket, 'in_progress');

        $this->assertSame('in_progress', $ticket->getStatus());
        $this->assertNull($ticket->getResolvedAt());
    }

    public function testChangeStatusSetsResolvedAtWhenResolved(): void
    {
        $ticket = $this->service->createTicket(['title' => 'x']);

        $this->service->changeStatus($ticket, 'resolved');

        $this->assertSame('resolved', $ticket->getStatus());
        $this->assertNotNull($ticket->getResolvedAt());
    }

    public function testChangeStatusRejectsClosedToResolved(): void
    {
        $ticket = $this->service->createTicket(['title' => 'x']);
        $this->service->changeStatus($ticket, 'closed');

        $this->expectException(\InvalidArgumentException::class);

        $this->service->changeStatus($ticket, 'resolved');
    }

    public function testChangeStatusClearsResolvedAtOnReopen(): void
    {
        $ticket = $this->service->createTicket(['title' => 'x']);
        $this->service->changeStatus($ticket, 'resolved');
        $this->assertNotNull($ticket->getResolvedAt());

        $this->service->changeStatus($ticket, 'open');

        $this->assertSame('open', $ticket->getStatus());
        $this->assertNull($ticket->getResolvedAt());
    }

    public function testSummarizeCountsByStatusAndPriority(): void
    {
        $a = $this->service->createTicket(['title' => 'a', 'priority' => 'high']);
        $b = $this->service->createTicket(['title' => 'b', 'priority' => 'low']);
        $this->service->changeStatus($b, 'resolved');

        $summary = $this->service->summarize([$a, $b]);

        $this->assertSame(2, $summary['total']);
        $this->assertSame(1, $summary['byStatus']['open']);
        $this->assertSame(1, $summary['byStatus']['resolved']);
        $this->assertSame(1, $summary['byPriority']['high']);
        $this->assertSame(1, $summary['byPriority']['low']);
    }

    public function testSlaBreachedFlagsOldOpenTicket(): void
    {
        $old = $this->service->createTicket(['title' => 'old']);
        $old->setCreatedAt(new \DateTimeImmutable('-3 days'));

        $recent = $this->service->createTicket(['title' => 'recent']);

        $resolvedOld = $this->service->createTicket(['title' => 'resolved old']);
        $resolvedOld->setCreatedAt(new \DateTimeImmutable('-3 days'));
        $this->service->changeStatus($resolvedOld, 'resolved');

        $this->assertTrue($this->service->isSlaBreached($old, 48));
        $this->assertFalse($this->service->isSlaBreached($recent, 48));
        $this->assertFalse($this->service->isSlaBreached($resolvedOld, 48));
    }
}
