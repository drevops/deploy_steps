<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepBase;
use Drupal\deploy_steps_order_test\CreationRecorderTrait;

/**
 * Takes its phase and weight from the plugin definition.
 */
#[DeployStep(
  id: 'plain_second',
  label: new TranslatableMarkup('Plain second'),
)]
final class PlainSecondDeployStep extends DeployStepBase {

  use CreationRecorderTrait;

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

}
