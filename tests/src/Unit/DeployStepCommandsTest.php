<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Consolidation\AnnotatedCommand\AnnotationData;
use Consolidation\AnnotatedCommand\CommandData;
use Consolidation\AnnotatedCommand\CommandError;
use Consolidation\AnnotatedCommand\CommandProcessor;
use Consolidation\AnnotatedCommand\Hooks\HookManager;
use Consolidation\OutputFormatters\Options\FormatterOptions;
use Drupal\deploy_steps\Drush\Commands\DeployStepCommands;
use Drupal\deploy_steps\DeployStepInterface;
use Drupal\deploy_steps\DeployStepRunner;
use Drupal\Tests\UnitTestCase;
use Drush\Commands\DrushCommands;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

/**
 * Tests the DeployStepCommands runner hooks.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
class DeployStepCommandsTest extends UnitTestCase {

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    if (!class_exists(DrushCommands::class)) {
      $this->markTestSkipped('The installed Drush does not run annotated commands.');
    }
  }

  /**
   * Tests that the pre-command hook runs the PRE phase.
   */
  public function testPreHookRunsPrePhase(): void {
    $runner = $this->createMock(DeployStepRunner::class);
    $runner->expects($this->once())->method('run')->with(DeployStepInterface::PHASE_PRE);

    $commands = new DeployStepCommands($runner);
    $commands->runPreDeploySteps($this->createStub(CommandData::class));
  }

  /**
   * Tests that the post-command hook runs the POST phase only on success.
   *
   * @dataProvider dataProviderPostHookRunsPostPhase
   */
  #[DataProvider('dataProviderPostHookRunsPostPhase')]
  public function testPostHookRunsPostPhase(\Closure $result, bool $expected): void {
    $runner = $this->createMock(DeployStepRunner::class);
    $runner->expects($expected ? $this->once() : $this->never())->method('run')->with(DeployStepInterface::PHASE_POST);

    $commands = new DeployStepCommands($runner);
    $commands->runPostDeploySteps($result(), $this->createStub(CommandData::class));
  }

  /**
   * Data provider for testPostHookRunsPostPhase().
   */
  public static function dataProviderPostHookRunsPostPhase(): \Iterator {
    // The closures delay loading CommandError, which Drush 15 does not install.
    yield 'no result' => [static fn(): null => NULL, TRUE];
    yield 'exit code 0' => [static fn(): int => 0, TRUE];
    yield 'exit code 1' => [static fn(): int => 1, FALSE];
    yield 'exit code 2' => [static fn(): int => 2, FALSE];
    yield 'command error' => [static fn(): CommandError => new CommandError('Failed.'), FALSE];
    yield 'command error with exit code 3' => [static fn(): CommandError => new CommandError('Failed.', 3), FALSE];
    yield 'string output' => [static fn(): string => 'Done.', TRUE];
    yield 'array output' => [static fn(): array => ['done' => TRUE], TRUE];
  }

  /**
   * Tests the hooks through the annotated-command processor Drush 12-13 use.
   *
   * @param \Closure $command
   *   The `deploy:hook` command callback.
   * @param string[] $expected_phases
   *   The phases expected to run, in order.
   * @param class-string<\Throwable>|null $expected_exception
   *   The exception the command is expected to throw, or NULL.
   *
   * @dataProvider dataProviderHooksInCommandProcessor
   */
  #[DataProvider('dataProviderHooksInCommandProcessor')]
  public function testHooksInCommandProcessor(\Closure $command, array $expected_phases, ?string $expected_exception): void {
    $phases = [];
    $runner = $this->createMock(DeployStepRunner::class);
    $runner->method('run')->willReturnCallback(static function (string $phase) use (&$phases): void {
      $phases[] = $phase;
    });

    $commands = new DeployStepCommands($runner);

    $hook_manager = new HookManager();
    $hook_manager->add($commands->runPreDeploySteps(...), HookManager::PRE_COMMAND_HOOK, 'deploy:hook');
    $hook_manager->add($commands->runPostDeploySteps(...), HookManager::POST_COMMAND_HOOK, 'deploy:hook');

    $processor = new CommandProcessor($hook_manager);
    // Drush passes command exceptions through instead of converting them to a
    // CommandError result.
    $processor->setPassExceptions(TRUE);

    $output = new BufferedOutput();
    $command_data = new CommandData(new AnnotationData(), new ArrayInput([]), $output);
    $command_data->setFormatterOptions(new FormatterOptions());

    if ($expected_exception !== NULL) {
      $this->expectException($expected_exception);
    }

    try {
      $processor->process($output, ['deploy:hook'], $command, $command_data);
    }
    finally {
      $this->assertSame($expected_phases, $phases);
    }
  }

  /**
   * Data provider for testHooksInCommandProcessor().
   */
  public static function dataProviderHooksInCommandProcessor(): \Iterator {
    $both = [DeployStepInterface::PHASE_PRE, DeployStepInterface::PHASE_POST];
    $pre = [DeployStepInterface::PHASE_PRE];

    yield 'succeeded' => [static fn(): int => 0, $both, NULL];
    yield 'returned exit code 1' => [static fn(): int => 1, $pre, NULL];
    yield 'returned command error' => [static fn(): CommandError => new CommandError('Failed.'), $pre, NULL];
    yield 'threw' => [static fn(): never => throw new \RuntimeException('Failed.'), $pre, \RuntimeException::class];
  }

}
