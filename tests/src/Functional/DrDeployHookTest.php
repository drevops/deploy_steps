<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Functional;

use Drupal\Tests\BrowserTestBase;
use Drush\Doctor\Commands\deploy\DeployHookCommand;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Tests the deploy steps around a real `dr deploy:hook`.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
#[RunTestsInSeparateProcesses]
class DrDeployHookTest extends BrowserTestBase {

  /**
   * {@inheritdoc}
   */
  protected $defaultTheme = 'stark';

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['deploy_steps_test'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    if (!class_exists(DeployHookCommand::class)) {
      $this->markTestSkipped('The installed Drush does not add its commands to dr.');
    }

    parent::setUp();
  }

  /**
   * {@inheritdoc}
   */
  protected function prepareEnvironment(): void {
    // The parent removes the service provider that Drush registers in this
    // global. The container cached by the installer would then lack the Drush
    // commands.
    $providers = $GLOBALS['conf']['container_service_providers'];
    parent::prepareEnvironment();
    $GLOBALS['conf']['container_service_providers'] = $providers;
  }

  /**
   * {@inheritdoc}
   */
  protected function initMink(): void {
    // The test makes no requests, so it needs no browser or web server.
  }

  /**
   * Tests that both phases run in order and see a module the hook installed.
   */
  public function testSucceeded(): void {
    $process = $this->runDeployHook();
    $output = $process->getOutput() . $process->getErrorOutput();

    $this->assertSame(0, $process->getExitCode(), $output);
    $this->assertSame(1, substr_count($output, 'Running deploy step "Test pre"'), $output);
    $this->assertSame(1, substr_count($output, 'Running deploy step "Test post"'), $output);
    $this->assertStringContainsString('Redispatched in the pre phase.', $output);
    $this->assertStringContainsString('Redispatched in the post phase.', $output);

    // The log messages go to the error output, which keeps their order.
    $log = $process->getErrorOutput();
    $this->assertLessThan(strpos($log, 'Deploy hook completed: deploy_steps_test_deploy_install_example'), strpos($log, 'Running deploy step "Test pre"'), $log);
    $this->assertLessThan(strpos($log, 'Running deploy step "Test post"'), strpos($log, 'Deploy hook completed: deploy_steps_test_deploy_install_example'), $log);

    $this->assertStringContainsString('Skipped deploy step "Import migrations"', $log);
  }

  /**
   * Tests that both phases run on a deploy without pending deploy hooks.
   */
  public function testRunsOnEveryDeploy(): void {
    $this->assertSame(0, $this->runDeployHook()->getExitCode());

    $process = $this->runDeployHook();
    $output = $process->getOutput() . $process->getErrorOutput();

    $this->assertSame(0, $process->getExitCode(), $output);
    $this->assertStringContainsString('No pending deploy hooks.', $output);
    $this->assertSame(1, substr_count($output, 'Running deploy step "Test pre"'), $output);
    $this->assertSame(1, substr_count($output, 'Running deploy step "Test post"'), $output);
  }

  /**
   * Tests that a failed deploy hook skips the post phase.
   */
  public function testFailed(): void {
    $this->container->get('state')->set('deploy_steps_test.fail', TRUE);

    $process = $this->runDeployHook();
    $output = $process->getOutput() . $process->getErrorOutput();

    $this->assertNotSame(0, $process->getExitCode(), $output);
    $this->assertStringContainsString('The deploy hook failed.', $output);
    $this->assertStringContainsString('Running deploy step "Test pre"', $output);
    $this->assertStringNotContainsString('Running deploy step "Test post"', $output);
  }

  /**
   * Runs `dr deploy:hook` against the test site.
   *
   * @return \Symfony\Component\Process\Process
   *   The completed process.
   */
  protected function runDeployHook(): Process {
    $process = new Process([(new PhpExecutableFinder())->find(FALSE), $this->root . '/core/scripts/dr', 'deploy:hook', '--no-interaction'], $this->root, [
      'DRUPAL_DEV_SITE_PATH' => $this->siteDirectory,
      'HTTP_USER_AGENT' => drupal_generate_test_ua($this->databasePrefix),
    ]);
    $process->setTimeout(120);
    $process->run();

    return $process;
  }

}
