<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepBase;
use Drupal\deploy_steps\DeployStepInterface;
use Drupal\deploy_steps_order_test\CreationRecorderTrait;

/**
 * Overrides the phase of its attribute.
 */
#[DeployStep(
  id: 'phase_override',
  label: new TranslatableMarkup('Phase override'),
  phase: DeployStepInterface::PHASE_POST,
)]
final class PhaseOverrideDeployStep extends DeployStepBase {

  use CreationRecorderTrait;

  /**
   * {@inheritdoc}
   */
  public function getPhase(): string {
    return self::PHASE_PRE;
  }

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

}
