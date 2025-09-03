<?php

namespace Drupal\ticket_api\Form;

use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Provides a custom_api form.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * {@inheritDoc}
   */
  protected function getEditableConfigNames(): array {
    return ['ticket_api.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'ticket_api_settings';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {

    $config = $this->config('ticket_api.settings');

    $form['key'] = [
      '#type' => 'number',
      '#title' => $this->t('Api key'),
      '#default_value' => is_string($config->get('key')) ? $config->get('key') : '',
      '#required' => TRUE,
    ];

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('ticket_api.settings');
    $config->set('key', $form_state->getValue('key'));
    $config->save();
    parent::submitForm($form, $form_state);
  }

}
