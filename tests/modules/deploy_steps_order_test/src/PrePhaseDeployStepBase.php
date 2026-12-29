<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test;

use Drupal\deploy_steps\DeployStepBase;

/**
 * Provides a phase to the steps that extend it.
 */
abstract class PrePhaseDeployStepBase extends DeployStepBase {

  /**
   * {@inheritdoc}
   */
  public function getPhase(): string {
    return self::PHASE_PRE;
  }

}
