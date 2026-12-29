<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test;

use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Records the plugin ID of each created step in the state.
 */
trait CreationRecorderTrait {

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    $state = $container->get('state');
    $state->set('deploy_steps_order_test.created', [...$state->get('deploy_steps_order_test.created', []), $plugin_id]);

    return parent::create($container, $configuration, $plugin_id, $plugin_definition);
  }

}
