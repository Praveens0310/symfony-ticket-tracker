<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Service\TicketService;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function __construct(private readonly TicketService $service)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $seed = [
            ['title' => 'Payment gateway times out at checkout', 'description' => 'Customers see a 30s hang on the payment step, then a generic error. Started after the last gateway deploy.', 'status' => 'open', 'priority' => 'critical', 'category' => 'billing'],
            ['title' => 'Refund not reflected after 48 hours', 'description' => 'Refund was approved in the dashboard but the customer wallet balance is unchanged.', 'status' => 'in_progress', 'priority' => 'high', 'category' => 'billing'],
            ['title' => 'Password reset email never arrives', 'description' => 'Users on one email provider report no reset mail, not even in spam.', 'status' => 'open', 'priority' => 'high', 'category' => 'account'],
            ['title' => 'Dashboard SLA widget shows stale numbers', 'description' => 'The 7-day SLA compliance figure does not update after new tickets close.', 'status' => 'in_progress', 'priority' => 'medium', 'category' => 'technical'],
            ['title' => 'Export to CSV truncates long descriptions', 'description' => 'Ticket descriptions longer than 255 characters are cut off in the CSV export.', 'status' => 'resolved', 'priority' => 'medium', 'category' => 'technical'],
            ['title' => 'Add dark mode to the support portal', 'description' => 'Feature request from several customers who work night shifts.', 'status' => 'open', 'priority' => 'low', 'category' => 'feature'],
            ['title' => 'Duplicate tickets created on double-click', 'description' => 'Double-clicking Submit on the ticket form creates two identical tickets.', 'status' => 'resolved', 'priority' => 'high', 'category' => 'technical'],
            ['title' => 'Account locked after three failed logins', 'description' => 'Lockout message gives no way to contact support or reset from the same screen.', 'status' => 'closed', 'priority' => 'low', 'category' => 'account'],
        ];

        foreach ($seed as $row) {
            $ticket = $this->service->createTicket($row);
            // Spread creation dates over the past 5 days so the SLA view is realistic.
            $ticket->setCreatedAt(new \DateTimeImmutable(\sprintf('-%d days', random_int(0, 5))));
            $manager->persist($ticket);
        }

        $manager->flush();
    }
}
