<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Drupal\Component\Serialization\Yaml;
use Drupal\Tests\UnitTestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Process\Process;

/**
 * Tests the configuration of the deployment and of the dependency updates.
 *
 * @group DeployStep
 */
#[CoversNothing]
#[Group('DeployStep')]
class DeliveryConfigTest extends UnitTestCase {

  /**
   * The absolute path of the repository that a test creates.
   */
  protected string $repository;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->repository = $this->projectRoot() . '/.artifacts/tmp/delivery-config-' . getmypid();
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    (new Filesystem())->remove($this->repository);

    parent::tearDown();
  }

  /**
   * Tests that the tooling constraint names a single release.
   */
  public function testToolingVersionIsExact(): void {
    $version = file_get_contents($this->projectRoot() . '/scripts/.eddy-tooling-version');

    $this->assertMatchesRegularExpression('/^\d+\.\d+\.\d+\n$/', (string) $version, 'Record an exact release, without a "~", in scripts/.eddy-tooling-version.');
  }

  /**
   * Tests that the minimum release age applies to every dependency update.
   */
  public function testMinimumReleaseAgeAppliesToEveryUpdate(): void {
    $config = json_decode((string) file_get_contents($this->projectRoot() . '/renovate.json'), TRUE, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('3 days', $config['minimumReleaseAge']);

    foreach ([$config, ...$config['packageRules']] as $rule) {
      $this->assertNotSame('timestamp-optional', $rule['minimumReleaseAgeBehaviour'] ?? NULL);
      $this->assertSame('3 days', $rule['minimumReleaseAge'] ?? '3 days');
    }
  }

  /**
   * Tests that the deployment steps wait for the check of the tested ref.
   */
  public function testDeploymentStepsWaitForRefCheck(): void {
    $steps = $this->deploySteps();
    $names = array_keys($steps);
    $check = array_search('Check the tested ref', $names, TRUE);

    foreach (['Install the tooling', 'Install SSH key', 'Deploy to Remote'] as $name) {
      $this->assertGreaterThan($check, array_search($name, $names, TRUE));
      $this->assertSame("\${{ steps.tested-ref.outputs.deploy == '1' }}", $steps[$name]['if']);
    }
  }

  /**
   * Tests which tested refs deploy.
   *
   * @dataProvider dataProviderTestedRef
   */
  #[DataProvider('dataProviderTestedRef')]
  public function testTestedRef(string $ref, string $revision, bool $expected): void {
    $this->createRepository();

    $output_file = $this->repository . '/output';
    $env = ['HEAD_SHA' => $this->git('rev-parse', $revision), 'DEPLOY_REF' => $ref, 'GITHUB_OUTPUT' => $output_file];
    $process = new Process(['bash', '-e', '-c', $this->deploySteps()['Check the tested ref']['run']], $this->repository, $env);
    $process->mustRun();

    $this->assertSame($expected, is_file($output_file) && file_get_contents($output_file) === "deploy=1\n");
    $this->assertSame(!$expected, str_contains($process->getOutput(), '::notice::Skip deployment'));
  }

  /**
   * Data provider for testTestedRef().
   */
  public static function dataProviderTestedRef(): \Iterator {
    yield 'branch at its tip' => ['1.x', 'HEAD', TRUE];
    yield 'branch behind its tip' => ['1.x', 'HEAD~1', FALSE];
    yield 'branch that origin lacks' => ['2.x', 'HEAD', FALSE];
    yield 'tag on the commit' => ['1.0.0', 'HEAD~1', TRUE];
    yield 'tag on another commit' => ['1.0.0', 'HEAD', FALSE];
  }

  /**
   * Creates a repository with 2 commits, a tag and a remote-tracking branch.
   *
   * The tag '1.0.0' is on the first commit, and 'origin/1.x' is on the second.
   */
  protected function createRepository(): void {
    (new Filesystem())->mkdir($this->repository);

    $this->git('init', '--quiet');

    foreach (['First', 'Second'] as $message) {
      $this->git('-c', 'user.name=Test', '-c', 'user.email=test@example.com', 'commit', '--quiet', '--allow-empty', '--no-verify', '--message', $message);
    }

    $this->git('tag', '1.0.0', 'HEAD~1');
    $this->git('update-ref', 'refs/remotes/origin/1.x', 'HEAD');
  }

  /**
   * Runs a git command in the created repository.
   *
   * @param string ...$arguments
   *   The command arguments.
   *
   * @return string
   *   The trimmed output.
   */
  protected function git(string ...$arguments): string {
    // The user's git configuration can sign commits or run hooks.
    $env = ['GIT_CONFIG_GLOBAL' => '/dev/null', 'GIT_CONFIG_SYSTEM' => '/dev/null'];
    $process = new Process(['git', ...$arguments], $this->repository, $env);

    return trim($process->mustRun()->getOutput());
  }

  /**
   * Reads the steps of the deploy job.
   *
   * @return array<string, array<string, mixed>>
   *   The steps, keyed by name.
   */
  protected function deploySteps(): array {
    $workflow = Yaml::decode((string) file_get_contents($this->projectRoot() . '/.github/workflows/deploy.yml'));

    return array_column($workflow['jobs']['deploy']['steps'], NULL, 'name');
  }

  /**
   * Returns the absolute path of the project root.
   *
   * @return string
   *   The path.
   */
  protected function projectRoot(): string {
    // PHP resolves the symlinks of the build in __DIR__.
    return dirname(__DIR__, 3);
  }

}
