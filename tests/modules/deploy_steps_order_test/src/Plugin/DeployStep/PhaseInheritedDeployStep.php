<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps_order_test\PrePhaseDeployStepBase;

/**
 * Overrides the phase of its attribute with a parent class.
 */
#[DeployStep(
  id: 'phase_inherited',
  label: new TranslatableMarkup('Phase inherited'),
  weight: 2,
)]
final class PhaseInheritedDeployStep extends PrePhaseDeployStepBase {

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

}
