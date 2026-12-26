<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Kernel;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Drupal\deploy_steps\DeployStepInterface;
use Drupal\deploy_steps\DeployStepRunner;
use Drupal\KernelTests\KernelTestBase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\ConsoleEvents;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;

/**
 * Tests deploy step discovery and the runner against a real site.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
#[RunTestsInSeparateProcesses]
class DeployStepKernelTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['deploy_steps', 'deploy_steps_example'];

  /**
   * Tests that the manager discovers plugins from enabled modules.
   */
  public function testManagerDiscoversSteps(): void {
    $manager = $this->container->get('plugin.manager.deploy_step');
    $steps = $manager->getSortedSteps(DeployStepInterface::PHASE_POST);
    $this->assertArrayHasKey('import_migrations', $steps);
    $this->assertArrayHasKey('reindex_search_api', $steps);
    $this->assertArrayHasKey('run_external_command', $steps);
  }

  /**
   * Tests that the Console events of `dr deploy:hook` reach the runner.
   *
   * The runner is replaced after the dispatcher exists, as when `deploy:hook`
   * rebuilds the container.
   */
  public function testConsoleEventsRunPhases(): void {
    $dispatcher = $this->container->get('event_dispatcher');

    $phases = [];
    $runner = $this->createStub(DeployStepRunner::class);
    $runner->method('run')->willReturnCallback(static function (?string $phase) use (&$phases): void {
      $phases[] = $phase;
    });
    $this->container->set(DeployStepRunner::class, $runner);

    foreach (['cache:rebuild', 'deploy:hook'] as $name) {
      $command = new Command($name);
      $dispatcher->dispatch(new ConsoleCommandEvent($command, new ArrayInput([]), new NullOutput()), ConsoleEvents::COMMAND);
      $dispatcher->dispatch(new ConsoleTerminateEvent($command, new ArrayInput([]), new NullOutput(), Command::SUCCESS), ConsoleEvents::TERMINATE);
    }

    $this->assertSame([DeployStepInterface::PHASE_PRE, DeployStepInterface::PHASE_POST], $phases);
  }

  /**
   * Tests that the runner discovers and skips steps with unmet prerequisites.
   */
  public function testRunnerSkipsStepsWithUnmetPrerequisites(): void {
    $this->setSetting('environment', 'local');

    $reasons = [];
    $logger = $this->createStub(LoggerInterface::class);
    $logger->method('notice')->willReturnCallback(function (string|\Stringable $message, array $context = []) use (&$reasons): void {
      if (isset($context['@reason'])) {
        $reasons[] = (string) $context['@reason'];
      }
    });
    $runner = new DeployStepRunner($this->container->get('plugin.manager.deploy_step'), $logger);

    $runner->run(DeployStepInterface::PHASE_POST);

    // On a bare site every example step skips: the migrate_tools and search_api
    // modules are absent, the environment is local, and no command is set.
    $this->assertContains('migrate_tools module is not enabled', $reasons);
    $this->assertContains('search_api module is not enabled', $reasons);
    $this->assertContains('local environment', $reasons);
  }

}
