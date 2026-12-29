<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepBase;

/**
 * Takes its phase and weight from the plugin definition.
 */
#[DeployStep(
  id: 'plain_first',
  label: new TranslatableMarkup('Plain first'),
)]
final class PlainFirstDeployStep extends DeployStepBase {

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

}
