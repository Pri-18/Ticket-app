<?php

namespace Drupal\ticket_api\Access;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\Core\Access\AccessResult;
use Symfony\Component\HttpFoundation\RequestStack;

class ApiKeyAccessCheck implements AccessInterface {

  protected $config;
  protected $requestStack;

  public function __construct(ConfigFactoryInterface $config_factory, RequestStack $request_stack) {
    $this->config = $config_factory;
    $this->requestStack = $request_stack;
  }

  public function access() {
    $request = $this->requestStack->getCurrentRequest();
    
    // Get API key from query parameter
    $given_key = $request->query->get('key');

    // Load API key from config
    $config = $this->config->get('ticket_api.settings'); 
    $api_key = $config->get('key');

    // Compare keys
    if ($given_key && $given_key === $api_key) {
      return AccessResult::allowed();
    }

    return AccessResult::forbidden();
  }

}
