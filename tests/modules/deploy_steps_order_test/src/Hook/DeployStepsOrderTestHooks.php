<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;

/**
 * Hook implementations for the Deploy Steps order test module.
 */
class DeployStepsOrderTestHooks {

  /**
   * Constructs a DeployStepsOrderTestHooks object.
   *
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   */
  public function __construct(
    protected readonly StateInterface $state,
  ) {}

  /**
   * Implements hook_deploy_step_info_alter().
   */
  #[Hook('deploy_step_info_alter')]
  public function deployStepInfoAlter(array &$definitions): void {
    $altered = [];
    foreach ($this->state->get('deploy_steps_order_test.changes', []) as $id => $changes) {
      $altered[$id] = $changes + $definitions[$id];
    }

    // Discovery order depends on the file system, so the listed steps go first,
    // in the order of the list.
    $definitions = $altered + $definitions;
  }

}
