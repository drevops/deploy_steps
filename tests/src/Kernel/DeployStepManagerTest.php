<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\deploy_steps\DeployStepInterface;
use Drupal\KernelTests\KernelTestBase;

/**
 * Tests the phase and the order that the manager gives the steps.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
#[RunTestsInSeparateProcesses]
class DeployStepManagerTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['deploy_steps', 'deploy_steps_order_test'];

  /**
   * Tests the steps of each phase and their order.
   *
   * @param array $changes
   *   The definition values to alter, keyed by plugin ID in definition order.
   * @param string[] $expected_pre
   *   The expected plugin IDs of the pre phase, in order.
   * @param string[] $expected_post
   *   The expected plugin IDs of the post phase, in order.
   *
   * @dataProvider dataProviderGetSortedSteps
   */
  #[DataProvider('dataProviderGetSortedSteps')]
  public function testGetSortedSteps(array $changes, array $expected_pre, array $expected_post): void {
    $this->container->get('state')->set('deploy_steps_order_test.changes', $changes);
    $manager = $this->container->get('plugin.manager.deploy_step');

    $actual_pre = array_keys($manager->getSortedSteps(DeployStepInterface::PHASE_PRE));
    $actual_post = array_keys($manager->getSortedSteps(DeployStepInterface::PHASE_POST));

    $this->assertSame(['pre' => $expected_pre, 'post' => $expected_post], ['pre' => $actual_pre, 'post' => $actual_post]);
  }

  /**
   * Data provider for testGetSortedSteps().
   *
   * @return array<string, array{array, string[], string[]}>
   *   The altered definition values and the expected plugin IDs of each phase.
   */
  public static function dataProviderGetSortedSteps(): array {
    $pre = DeployStepInterface::PHASE_PRE;
    $post = DeployStepInterface::PHASE_POST;
    $overridden = ['phase_override', 'phase_trait', 'phase_inherited', 'phase_direct'];

    return [
      'overridden phase and weight' => [
        ['plain_first' => [], 'plain_second' => []],
        $overridden,
        ['plain_first', 'plain_second', 'weight_override'],
      ],
      'equal weights in the reverse definition order' => [
        ['plain_second' => [], 'plain_first' => []],
        $overridden,
        ['plain_second', 'plain_first', 'weight_override'],
      ],
      'altered phase without an override' => [
        ['phase_override' => [], 'plain_first' => ['phase' => $pre]],
        ['phase_override', 'plain_first', 'phase_trait', 'phase_inherited', 'phase_direct'],
        ['plain_second', 'weight_override'],
      ],
      'altered weight without an override' => [
        ['plain_first' => ['weight' => 20], 'plain_second' => []],
        $overridden,
        ['plain_second', 'weight_override', 'plain_first'],
      ],
      'altered phase and weight with an override' => [
        ['plain_first' => [], 'plain_second' => [], 'phase_override' => ['phase' => $post], 'weight_override' => ['weight' => -20]],
        $overridden,
        ['plain_first', 'plain_second', 'weight_override'],
      ],
      'definition without a phase and a weight' => [
        ['plain_first' => ['phase' => NULL, 'weight' => NULL], 'plain_second' => ['weight' => -1]],
        $overridden,
        ['plain_second', 'plain_first', 'weight_override'],
      ],
    ];
  }

  /**
   * Tests that a step without a phase override is created only in its phase.
   */
  public function testGetSortedStepsCreatesStepsOfPhase(): void {
    $state = $this->container->get('state');
    $state->set('deploy_steps_order_test.changes', ['phase_override' => [], 'plain_first' => [], 'plain_second' => ['phase' => DeployStepInterface::PHASE_PRE]]);
    $manager = $this->container->get('plugin.manager.deploy_step');

    $manager->getSortedSteps(DeployStepInterface::PHASE_PRE);
    $this->assertSame(['phase_override', 'plain_second'], $state->get('deploy_steps_order_test.created'));

    $state->delete('deploy_steps_order_test.created');
    $manager->getSortedSteps(DeployStepInterface::PHASE_POST);
    $this->assertSame(['phase_override', 'plain_first'], $state->get('deploy_steps_order_test.created'));
  }

  /**
   * Tests that each call creates the steps again.
   *
   * A deploy hook can install a module between the phases, so a step of the
   * post phase needs the services of the current container.
   */
  public function testGetSortedStepsCreatesNewInstances(): void {
    $manager = $this->container->get('plugin.manager.deploy_step');

    $first = $manager->getSortedSteps(DeployStepInterface::PHASE_POST);
    $second = $manager->getSortedSteps(DeployStepInterface::PHASE_POST);

    $this->assertNotSame($first['plain_first'], $second['plain_first']);
  }

}
