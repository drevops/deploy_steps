<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepBase;
use Drupal\deploy_steps_order_test\PrePhaseTrait;

/**
 * Overrides the phase of its attribute with a trait.
 */
#[DeployStep(
  id: 'phase_trait',
  label: new TranslatableMarkup('Phase trait'),
  weight: 1,
)]
final class PhaseTraitDeployStep extends DeployStepBase {

  use PrePhaseTrait;

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

}
