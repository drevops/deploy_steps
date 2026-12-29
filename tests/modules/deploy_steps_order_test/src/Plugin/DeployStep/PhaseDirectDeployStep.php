<?php

declare(strict_types=1);

namespace Drupal\deploy_steps_order_test\Plugin\DeployStep;

use Drupal\Core\Plugin\PluginBase;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\deploy_steps\Attribute\DeployStep;
use Drupal\deploy_steps\DeployStepInterface;

/**
 * Implements the step interface without the base class.
 */
#[DeployStep(
  id: 'phase_direct',
  label: new TranslatableMarkup('Phase direct'),
)]
final class PhaseDirectDeployStep extends PluginBase implements DeployStepInterface {

  /**
   * {@inheritdoc}
   */
  public function skip(): ?string {
    return NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function run(): void {
  }

  /**
   * {@inheritdoc}
   */
  public function getWeight(): int {
    return 3;
  }

  /**
   * {@inheritdoc}
   */
  public function getPhase(): string {
    return self::PHASE_PRE;
  }

  /**
   * {@inheritdoc}
   */
  public function label(): string {
    return 'Phase direct';
  }

}
