<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps_example\Unit;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\deploy_steps_example\Plugin\DeployStep\ImportMigrationsDeployStep;

/**
 * Tests the ImportMigrationsDeployStep example deploy step.
 *
 * 2 patterns to copy: mock drush() to assert the redispatched command without
 * running real Drush, and drive a step's behaviour from environment variables
 * with putenv() (the way a deploy pipeline configures it).
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
class ImportMigrationsDeployStepTest extends DeployStepUnitTestBase {

  /**
   * Tests that environment variables shape the migrate:import options.
   *
   * @dataProvider dataProviderRun
   */
  #[DataProvider('dataProviderRun')]
  public function testRun(array $environment, array $expected_options): void {
    // Isolate from any ambient DRUPAL_MIGRATION_* values so the 'defaults'
    // dataset reads the step's defaults, not the host environment.
    putenv('DRUPAL_MIGRATION_IMPORT_LIMIT');
    putenv('DRUPAL_MIGRATION_UPDATE');

    foreach ($environment as $name => $value) {
      putenv($name . '=' . $value);
    }

    $step = $this->getMockBuilder(ImportMigrationsDeployStep::class)
      ->setConstructorArgs([[], 'import_migrations', []])
      ->onlyMethods(['drush'])
      ->getMock();
    $step->expects($this->once())
      ->method('drush')
      ->with('migrate:import', [], $expected_options);

    $step->run();
  }

  /**
   * Data provider for testRun().
   */
  public static function dataProviderRun(): \Iterator {
    yield 'defaults' => [[], ['all' => TRUE, 'limit' => 50]];
    yield 'custom limit and update' => [
      ['DRUPAL_MIGRATION_IMPORT_LIMIT' => '10', 'DRUPAL_MIGRATION_UPDATE' => '1'],
      ['all' => TRUE, 'limit' => 10, 'update' => TRUE],
    ];
    yield 'unlimited' => [['DRUPAL_MIGRATION_IMPORT_LIMIT' => '0'], ['all' => TRUE]];
    yield 'empty limit' => [['DRUPAL_MIGRATION_IMPORT_LIMIT' => ''], ['all' => TRUE, 'limit' => 50]];
  }

  /**
   * Tests that an invalid limit stops the step before it imports anything.
   *
   * @dataProvider dataProviderRunInvalidLimit
   */
  #[DataProvider('dataProviderRunInvalidLimit')]
  public function testRunInvalidLimit(string $limit): void {
    putenv('DRUPAL_MIGRATION_IMPORT_LIMIT=' . $limit);

    $step = $this->getMockBuilder(ImportMigrationsDeployStep::class)
      ->setConstructorArgs([[], 'import_migrations', []])
      ->onlyMethods(['drush'])
      ->getMock();
    $step->expects($this->never())->method('drush');

    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessage('DRUPAL_MIGRATION_IMPORT_LIMIT must be a whole number');

    $step->run();
  }

  /**
   * Data provider for testRunInvalidLimit().
   */
  public static function dataProviderRunInvalidLimit(): \Iterator {
    yield 'text' => ['abc'];
    yield 'negative' => ['-5'];
    yield 'decimal' => ['1.5'];
  }

  /**
   * Tests the skip reason for the migration-skip env var and module state.
   *
   * @dataProvider dataProviderSkip
   */
  #[DataProvider('dataProviderSkip')]
  public function testSkip(string $migration_skip, bool $module_enabled, ?string $expected): void {
    putenv('DRUPAL_MIGRATION_SKIP=' . $migration_skip);

    $module_handler = $this->createStub(ModuleHandlerInterface::class);
    $module_handler->method('moduleExists')->willReturnMap([['migrate_tools', $module_enabled]]);

    $step = ImportMigrationsDeployStep::create($this->container(['module_handler' => $module_handler]), [], 'import_migrations', []);

    $this->assertSame($expected, $step->skip());
  }

  /**
   * Data provider for testSkip().
   */
  public static function dataProviderSkip(): \Iterator {
    yield 'skipped via env' => ['1', TRUE, 'DRUPAL_MIGRATION_SKIP is set'];
    yield 'module not enabled' => ['0', FALSE, 'migrate_tools module is not enabled'];
    yield 'enabled' => ['0', TRUE, NULL];
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    // Clear the environment variables so they do not leak between tests.
    putenv('DRUPAL_MIGRATION_SKIP');
    putenv('DRUPAL_MIGRATION_IMPORT_LIMIT');
    putenv('DRUPAL_MIGRATION_UPDATE');

    parent::tearDown();
  }

}
