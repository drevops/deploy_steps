<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Kernel;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\deploy_steps\DeployStepInterface;
use Drupal\deploy_steps\DeployStepRunner;
use Drupal\KernelTests\KernelTestBase;
use Psr\Log\LoggerInterface;

/**
 * Tests the log of a deploy that has steps with an invalid phase.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
#[RunTestsInSeparateProcesses]
class DeployStepInvalidPhaseTest extends KernelTestBase {

  /**
   * The log messages of the steps with a valid phase, by phase.
   */
  protected const array RUNNING = [
    DeployStepInterface::PHASE_PRE => [
      'notice: Running deploy step "Phase override".',
      'notice: Running deploy step "Phase trait".',
      'notice: Running deploy step "Phase inherited".',
      'notice: Running deploy step "Phase direct".',
    ],
    DeployStepInterface::PHASE_POST => [
      'notice: Running deploy step "Plain second".',
      'notice: Running deploy step "Weight override".',
    ],
  ];

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['deploy_steps', 'deploy_steps_order_test'];

  /**
   * Tests that a deploy warns once about a step and runs the other steps.
   *
   * @param array $changes
   *   The definition values of the 'plain_first' step to alter.
   * @param string $expected
   *   The expected warning about the 'plain_first' step.
   *
   * @dataProvider dataProviderWarning
   */
  #[DataProvider('dataProviderWarning')]
  public function testWarning(array $changes, string $expected): void {
    $this->container->get('state')->set('deploy_steps_order_test.changes', ['plain_first' => $changes, 'phase_invalid' => []]);

    $actual = $this->runPhases([DeployStepInterface::PHASE_PRE, DeployStepInterface::PHASE_POST]);

    $warnings = [$expected, 'warning: Deploy step "phase_invalid" does not run, because its phase "during" is invalid. Valid phases: pre, post.'];
    $this->assertSame([...$warnings, ...self::RUNNING[DeployStepInterface::PHASE_PRE], ...self::RUNNING[DeployStepInterface::PHASE_POST]], $actual);
    $this->assertNotContains('plain_first', $this->container->get('state')->get('deploy_steps_order_test.created'));
  }

  /**
   * Data provider for testWarning().
   *
   * @return array<string, array{array, string}>
   *   The altered definition values and the expected warning.
   */
  public static function dataProviderWarning(): array {
    return [
      'unknown phase' => [
        ['phase' => 'before'],
        'warning: Deploy step "plain_first" does not run, because its phase "before" is invalid. Valid phases: pre, post.',
      ],
      'valid phase in another letter case' => [
        ['phase' => 'PRE'],
        'warning: Deploy step "plain_first" does not run, because its phase "PRE" is invalid. Valid phases: pre, post.',
      ],
      'empty phase' => [
        ['phase' => ''],
        'warning: Deploy step "plain_first" does not run, because its phase "" is invalid. Valid phases: pre, post.',
      ],
      'phase that is not a string' => [
        ['phase' => ['pre']],
        'warning: Deploy step "plain_first" does not run, because its phase "array" is invalid. Valid phases: pre, post.',
      ],
      'label that cannot be cast to a string' => [
        ['phase' => 'before', 'label' => new \stdClass()],
        'warning: Deploy step "plain_first" does not run, because its phase "before" is invalid. Valid phases: pre, post.',
      ],
    ];
  }

  /**
   * Tests that the warning comes with the pre phase only.
   */
  public function testWarningPhase(): void {
    $this->container->get('state')->set('deploy_steps_order_test.changes', ['plain_first' => ['phase' => 'before']]);
    $is_warning = static fn(string $message): bool => str_starts_with($message, 'warning: ');

    $this->assertCount(2, array_filter($this->runPhases([NULL]), $is_warning));
    $this->assertCount(2, array_filter($this->runPhases([DeployStepInterface::PHASE_PRE]), $is_warning));
    $this->assertSame(self::RUNNING[DeployStepInterface::PHASE_POST], $this->runPhases([DeployStepInterface::PHASE_POST]));
  }

  /**
   * Runs phases, each with its own runner, and collects the log messages.
   *
   * @param array<string|null> $phases
   *   The phases to run.
   *
   * @return string[]
   *   The log messages with their level, in order.
   */
  protected function runPhases(array $phases): array {
    $messages = [];
    $logger = $this->createStub(LoggerInterface::class);
    foreach (['notice', 'warning'] as $level) {
      $logger->method($level)->willReturnCallback(static function (string|\Stringable $message, array $context = []) use (&$messages, $level): void {
        $messages[] = $level . ': ' . strtr((string) $message, $context);
      });
    }

    foreach ($phases as $phase) {
      (new DeployStepRunner($this->container->get('plugin.manager.deploy_step'), $logger))->run($phase);
    }

    return $messages;
  }

}
