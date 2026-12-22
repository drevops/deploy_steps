<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps_example\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Core\Site\Settings;
use Drupal\deploy_steps_example\Plugin\DeployStep\RunExternalCommandDeployStep;
use Drupal\Tests\UnitTestCase;

/**
 * Tests the RunExternalCommandDeployStep example deploy step.
 *
 * The pattern to copy for a step that shells out: mock exec() so the real
 * process never runs, then assert the command the step would execute.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
class RunExternalCommandDeployStepTest extends UnitTestCase {

  /**
   * Tests that run() shells out to the configured command.
   *
   * @dataProvider dataProviderRun
   */
  #[DataProvider('dataProviderRun')]
  public function testRun(string $command, string $expected): void {
    new Settings(['deploy_steps_example_command' => $command]);

    $step = $this->getMockBuilder(RunExternalCommandDeployStep::class)
      ->setConstructorArgs([[], 'run_external_command', []])
      ->onlyMethods(['exec'])
      ->getMock();
    $step->expects($this->once())
      ->method('exec')
      ->with($expected);

    $step->run();
  }

  /**
   * Data provider for testRun().
   */
  public static function dataProviderRun(): \Iterator {
    yield 'absolute path' => ['/opt/deploy/post-deploy.sh', '/opt/deploy/post-deploy.sh'];
    yield 'relative path' => ['scripts/post-deploy.sh', 'scripts/post-deploy.sh'];
    // A bare name must not resolve to another program in PATH.
    yield 'bare file name' => ['post-deploy.sh', './post-deploy.sh'];
  }

  /**
   * Tests the skip reason for each environment and command-setting state.
   *
   * @dataProvider dataProviderSkip
   */
  #[DataProvider('dataProviderSkip')]
  public function testSkip(string $environment, string $command, ?string $expected): void {
    new Settings(['environment' => $environment, 'deploy_steps_example_command' => $command]);
    $step = new RunExternalCommandDeployStep([], 'run_external_command', []);

    $this->assertSame($expected, $step->skip());
  }

  /**
   * Data provider for testSkip().
   */
  public static function dataProviderSkip(): \Iterator {
    // The local environment skips even with a valid command.
    yield 'local environment' => ['local', __FILE__, 'local environment'];
    yield 'unset command' => ['prod', '', 'no external deploy command configured'];
    yield 'missing file' => ['prod', '/does/not/exist.sh', 'external deploy command not found: /does/not/exist.sh'];
    // An existing file (this test file) in a non-local environment runs.
    yield 'present file' => ['prod', __FILE__, NULL];
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    // Reset the Settings singleton so command state does not leak between
    // tests.
    new Settings([]);

    parent::tearDown();
  }

}
