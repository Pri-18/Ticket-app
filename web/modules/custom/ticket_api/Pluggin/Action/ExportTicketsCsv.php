<?php

namespace Drupal\ticket_api\Plugin\Action;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Action\ActionBase;
use Drupal\Core\Session\AccountInterface;
use Drupal\node\NodeInterface;
use Drupal\ticket_api\Batch\TicketExportBatch;

/**
 * @Action(
 *   id = "ticket_api_export_tickets_csv",
 *   label = @Translation("Export Tickets (CSV)"),
 *   type = "node"
 * )
 */
class ExportTicketsCsv extends ActionBase {

  /**
   * {@inheritdoc}
   */
  public function access($object, ?AccountInterface $account = NULL, $return_as_object = FALSE) {
  {
    $result = ($object instanceof NodeInterface && $object->bundle() === 'ticket')
      ? AccessResult::allowedIfHasPermission($account, 'export tickets csv')
      : AccessResult::forbidden();

    return $return_as_object ? $result : $result->isAllowed();
    }
  }
  /**
   * {@inheritdoc}
   */
  public function executeMultiple(array $entities) {
    // We don’t directly export selected rows, we use filters provided
    // on the action configuration to build an entity query and batch.
    // However, if you prefer to export *exactly* selected entities,
    // you can collect their IDs here and pass into the batch instead.

    $filters = [
      'status' => $this->configuration['status'] ?? 'all',
      'priority' => $this->configuration['priority'] ?? 'all',
    ];
    TicketExportBatch::start($filters);
  }

  /**
   * {@inheritdoc}
   */
  public function execute($entity = NULL) {
    // Not used; we use executeMultiple.
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, \Drupal\Core\Form\FormStateInterface $form_state) {
    // Same filters as the admin form.
    $form['status'] = [
      '#type' => 'select',
      '#title' => $this->t('Status'),
      '#options' => [
        'all' => $this->t('All'),
        'Open' => $this->t('Open'),
        'Closed' => $this->t('Closed'),
        'In Progress' => $this->t('In Progress'),
      ],
      '#default_value' => $this->configuration['status'] ?? 'all',
    ];

    $form['priority'] = [
      '#type' => 'select',
      '#title' => $this->t('Priority'),
      '#options' => [
        'all' => $this->t('All'),
        'Low' => $this->t('Low'),
        'Medium' => $this->t('Medium'),
        'High' => $this->t('High'),
        'Critical' => $this->t('Critical'),
      ],
      '#default_value' => $this->configuration['priority'] ?? 'all',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, \Drupal\Core\Form\FormStateInterface $form_state) {
    $this->configuration['status'] = $form_state->getValue('status');
    $this->configuration['priority'] = $form_state->getValue('priority');
  }

}
