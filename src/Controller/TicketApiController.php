<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Ticket;
use App\Repository\TicketRepository;
use App\Service\TicketService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/tickets')]
class TicketApiController extends AbstractController
{
    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly TicketService $service,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[Route('', name: 'api_tickets_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $tickets = $this->tickets->findFiltered(
            $request->query->get('status'),
            $request->query->get('priority'),
            $request->query->get('q'),
        );

        return $this->json([
            'tickets' => array_map(static fn (Ticket $t) => $t->toArray(), $tickets),
            'summary' => $this->service->summarize($tickets),
        ]);
    }

    #[Route('/{id}', name: 'api_tickets_get', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $ticket = $this->tickets->find($id);
        if ($ticket === null) {
            return $this->json(['error' => 'Ticket not found.'], Response::HTTP_NOT_FOUND);
        }

        return $this->json($ticket->toArray());
    }

    #[Route('', name: 'api_tickets_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json(['error' => 'Request body must be valid JSON.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            $ticket = $this->service->createTicket($data);
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $this->em->persist($ticket);
        $this->em->flush();

        return $this->json($ticket->toArray(), Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'api_tickets_update', methods: ['PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $ticket = $this->tickets->find($id);
        if ($ticket === null) {
            return $this->json(['error' => 'Ticket not found.'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!\is_array($data)) {
            return $this->json(['error' => 'Request body must be valid JSON.'], Response::HTTP_BAD_REQUEST);
        }

        try {
            if (isset($data['title'])) {
                $title = trim((string) $data['title']);
                if ($title === '') {
                    throw new \InvalidArgumentException('Title must not be empty.');
                }
                $ticket->setTitle($title);
            }
            if (\array_key_exists('description', $data)) {
                $ticket->setDescription($data['description'] !== null ? (string) $data['description'] : null);
            }
            if (isset($data['priority'])) {
                if (!\in_array($data['priority'], Ticket::PRIORITIES, true)) {
                    throw new \InvalidArgumentException(\sprintf('Invalid priority "%s".', $data['priority']));
                }
                $ticket->setPriority((string) $data['priority']);
            }
            if (isset($data['category'])) {
                if (!\in_array($data['category'], Ticket::CATEGORIES, true)) {
                    throw new \InvalidArgumentException(\sprintf('Invalid category "%s".', $data['category']));
                }
                $ticket->setCategory((string) $data['category']);
            }
            if (isset($data['status'])) {
                $this->service->changeStatus($ticket, (string) $data['status']);
            }
        } catch (\InvalidArgumentException $e) {
            return $this->json(['error' => $e->getMessage()], Response::HTTP_BAD_REQUEST);
        }

        $this->em->flush();

        return $this->json($ticket->toArray());
    }

    #[Route('/{id}', name: 'api_tickets_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $ticket = $this->tickets->find($id);
        if ($ticket === null) {
            return $this->json(['error' => 'Ticket not found.'], Response::HTTP_NOT_FOUND);
        }

        $this->em->remove($ticket);
        $this->em->flush();

        return $this->json(null, Response::HTTP_NO_CONTENT);
    }
}
