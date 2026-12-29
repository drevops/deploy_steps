<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepBase;

/**
 * Overrides the weight of its attribute.
 */
#[DeployStep(
  id: 'weight_override',
  label: new TranslatableMarkup('Weight override'),
  weight: -10,
)]
final class WeightOverrideDeployStep extends DeployStepBase {

  /**
   * {@inheritdoc}
   */
  public function getWeight(): int {
    return 10;
  }

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

}
