<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test;

use Drupal\deploy_steps\DeployStepInterface;

/**
 * Provides a phase to the step that uses it.
 */
trait PrePhaseTrait {

  /**
   * {@inheritdoc}
   */
  public function getPhase(): string {
    return DeployStepInterface::PHASE_PRE;
  }

}
