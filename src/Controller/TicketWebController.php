<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\TicketRepository;
use App\Service\TicketService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TicketWebController extends AbstractController
{
    #[Route('/', name: 'tickets_index', methods: ['GET'])]
    public function index(TicketRepository $tickets, TicketService $service): Response
    {
        $all = $tickets->findFiltered();

        return $this->render('ticket/index.html.twig', [
            'tickets' => $all,
            'summary' => $service->summarize($all),
        ]);
    }
}
