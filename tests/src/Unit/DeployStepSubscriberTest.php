<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Unit;

use Drupal\Core\DrupalKernelInterface;
use Drupal\deploy_steps\DeployStepInterface;
use Drupal\deploy_steps\DeployStepRunner;
use Drupal\deploy_steps\EventSubscriber\DeployStepSubscriber;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Event\ConsoleCommandEvent;
use Symfony\Component\Console\Event\ConsoleTerminateEvent;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Tests the DeployStepSubscriber Console event subscriber.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
class DeployStepSubscriberTest extends UnitTestCase {

  /**
   * Tests that each phase uses the runner of the kernel's current container.
   */
  public function testUsesCurrentContainer(): void {
    $kernel = $this->createMock(DrupalKernelInterface::class);
    $kernel->expects($this->exactly(2))->method('getContainer')->willReturnOnConsecutiveCalls(
      $this->containerExpectingPhase(DeployStepInterface::PHASE_PRE),
      $this->containerExpectingPhase(DeployStepInterface::PHASE_POST),
    );

    $this->dispatch(new DeployStepSubscriber($kernel), new Command('deploy:hook'));
  }

  /**
   * Tests that other commands do not load the runner.
   *
   * A command that uninstalls the module ends with a container that has no
   * runner.
   */
  public function testIgnoresOtherCommands(): void {
    $kernel = $this->createMock(DrupalKernelInterface::class);
    $kernel->expects($this->never())->method('getContainer');

    $this->dispatch(new DeployStepSubscriber($kernel), new Command('ex:uninstall'));
  }

  /**
   * Passes the events of a successful command to the subscriber.
   */
  protected function dispatch(DeployStepSubscriber $subscriber, Command $command): void {
    $subscriber->runPreDeploySteps(new ConsoleCommandEvent($command, new ArrayInput([]), new NullOutput()));
    $subscriber->runPostDeploySteps(new ConsoleTerminateEvent($command, new ArrayInput([]), new NullOutput(), Command::SUCCESS));
  }

  /**
   * Creates a container with a runner that expects 1 run of a phase.
   */
  protected function containerExpectingPhase(string $phase): ContainerBuilder {
    $runner = $this->createMock(DeployStepRunner::class);
    $runner->expects($this->once())->method('run')->with($phase);

    $container = new ContainerBuilder();
    $container->set(DeployStepRunner::class, $runner);

    return $container;
  }

}
