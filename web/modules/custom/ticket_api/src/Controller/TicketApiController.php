<?php

namespace Drupal\ticket_api\Controller;

use Drupal\Core\Controller\ControllerBase;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Drupal\node\Entity\Node;

/**
 * Returns responses for ticket_api routes.
 */
class TicketApiController extends ControllerBase {
  /**
   * GET /api/v1/tickets
   * Returns list of tickets with filters & pagination.
   */
  public function listTickets(Request $request) {
    $query = \Drupal::entityQuery('node')
      ->condition('type', 'ticket')
        ->accessCheck(TRUE);

    // Filtering by status if provided.
    if ($status = $request->query->get('status')) {
      $query->condition('field_status', $status);
    }

    // Filtering by priority if provided.
    if ($priority = $request->query->get('priority')) {
      $query->condition('field_priority', $priority);
    }

    // Pagination.
    $limit = $request->query->get('limit') ?? 10;
    $page = $request->query->get('page') ?? 0;
    $query->range($page * $limit, $limit);

    $nids = $query->execute();
    $nodes = Node::loadMultiple($nids);

    $tickets = [];
    foreach ($nodes as $node) {
      $tickets[] = [
        'id' => $node->id(),
        'title' => $node->getTitle(),
        'status' => $node->get('field_status')->value,
        'priority' => $node->get('field_priority')->value,
        'reporter_email' => $node->get('field_reporter_email')->value,
        'assigned_to' => $node->get('field_assigned_to')->entity?->label(),
      ];
    }

    return new JsonResponse([
      'page' => (int) $page,
      'limit' => (int) $limit,
      'count' => count($tickets),
      'tickets' => $tickets,
    ]);
  }

  /**
   * Get details of the ticeket by its id.
   * @param mixed $id
   *
   * @return JsonResponse
   */
  public function getTicket($id) {
    $node = Node::load($id);
    if (!$node || $node->bundle() !== 'ticket') {
      return new JsonResponse(['error' => 'Ticket not found'], 404);
    }
    $ticket = [
      'id' => $node->id(),
      'title' => $node->getTitle(),
      'assigned_to' => $node->get('field_assigned_to')->entity ? $node->get('field_assigned_to')->entity->getDisplayName() : null,
      'priority' => $node->get('field_priority')->value,
      'reporter_email' => $node->get('field_reporter_email')->value,
      'status' => $node->get('field_status')->value,
      'created' => $node->getCreatedTime(),
      'body' => $node->get('body')->value,
    ];
    return new JsonResponse($ticket);
  }

  public function createTicket(Request $request)  {
    $data = json_decode($request->getContent(), true);
    
    if(empty($data['title']) || empty($data['body']) || empty($data['reporter_email'])) {
      return new JsonResponse(
        [
          'error' => 'Missing fields',
        ]
        );
    }

    try {
      $node = Node::create([
        'type' => 'ticket',
        'title' => $data['title'],
        'body' => $data['body'],
        'field_status' => $data['status'] ?? 'open',
        'field_priority' => $data['priority'] ?? 'Low',
        'field_reporter_email' => $data['reporter_email'],
        'field_assigned_to' => $data['assigned_to'] ?? null
      ]);
      $node->save();

      return new JsonResponse([
        'message' => 'Ticket created successfully',
        'ticket_id' => $node->id(),
      ],201);

    } catch(\Exception $e) {
      return new JsonResponse([
        'error' => $e->getMessage(),
      ], 500);
    }

  }

  public function updateTicketStatus($id, Request $request): JsonResponse {
    $data = json_decode($request->getContent(), true);
    $node = Node::load($id);
    $valid_statuses = ['open', 'in_progress', 'resolved', 'closed'];

    if (!$node || $node->getType() !== 'ticket') {
      return new JsonResponse(['error' => 'Ticket not found'], 404);
    }
    
    if (empty($data['status'])) {
      return new JsonResponse(['error' => 'Status is required'], 400);
    }

    if (!in_array($data['status'], $valid_statuses)) {
      return new JsonResponse(['error' => 'Invalid status'], 400);
    }

    //save the status.
    $node->set('field_status', $data['status']);
    $node->save();

    return new JsonResponse([
      'message' => 'Status updated successfully.',
      'id' => $node->id(),
      'status' => $node->get('field_status')->value,
    ]);
  }

}
