<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepBase;
use Drupal\deploy_steps\DeployStepInterface;
use Drupal\deploy_steps\DrushTrait;

/**
 * Redispatches a command in the pre phase.
 */
#[DeployStep(
  id: 'test_pre',
  label: new TranslatableMarkup('Test pre'),
  phase: DeployStepInterface::PHASE_PRE,
)]
final class PreTestDeployStep extends DeployStepBase {

  use DrushTrait;

  /**
   * {@inheritdoc}
   */
  public function run(): void {
    $this->drush('php:eval', ['print "Redispatched in the pre phase.";']);
  }

}
