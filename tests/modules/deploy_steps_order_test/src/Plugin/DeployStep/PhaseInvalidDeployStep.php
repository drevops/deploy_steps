<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepBase;

/**
 * Has an invalid phase of its own and a label that fails.
 */
#[DeployStep(
  id: 'phase_invalid',
  label: new TranslatableMarkup('Phase invalid'),
)]
final class PhaseInvalidDeployStep extends DeployStepBase {

  /**
   * {@inheritdoc}
   */
  public function getPhase(): string {
    return 'during';
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    throw new \LogicException('The label is not available.');
  }

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

}
