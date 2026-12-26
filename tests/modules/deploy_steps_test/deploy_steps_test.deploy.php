<?php

/**
 * @file
 * Deploy hooks for the Deploy Steps test module.
 */

declare(strict_types=1);

/**
 * Installs the example module, or fails when the test asks for a failure.
 */
function deploy_steps_test_deploy_install_example(): string {
  if (\Drupal::state()->get('deploy_steps_test.fail', FALSE)) {
    throw new \RuntimeException('The deploy hook failed.');
  }

  \Drupal::service('module_installer')->install(['deploy_steps_example']);

  return 'Installed the example module.';
}
