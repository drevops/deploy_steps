<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Unit;

use Drupal\deploy_steps\DrushTrait;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the command line that DrushTrait builds for `dr`.
 *
 * @group DeployStep
 */
#[Group('DeployStep')]
class DrushTraitTest extends UnitTestCase {

  /**
   * Tests that drCommandLine() converts arguments and options.
   *
   * @dataProvider dataProviderDrCommandLine
   */
  #[DataProvider('dataProviderDrCommandLine')]
  public function testDrCommandLine(array $args, array $options, array $expected): void {
    $step = new class() {
      use DrushTrait {
        drCommandLine as public;
      }

    };

    $command_line = $step->drCommandLine('/app/web', 'migrate:import', $args, $options);

    $this->assertNotSame('', array_shift($command_line));
    $this->assertSame(['/app/web/core/scripts/dr', 'migrate:import', '--no-interaction', ...$expected], $command_line);
  }

  /**
   * Data provider for testDrCommandLine().
   */
  public static function dataProviderDrCommandLine(): \Iterator {
    yield 'no arguments or options' => [[], [], []];
    yield 'arguments' => [['articles', 7], [], ['--', 'articles', '7']];
    yield 'argument that looks like an option' => [['--all'], [], ['--', '--all']];
    yield 'keyed arguments' => [['id' => 'articles'], [], ['--', 'articles']];
    yield 'option with a value' => [[], ['limit' => 50], ['--limit=50']];
    yield 'option with a zero value' => [[], ['limit' => 0], ['--limit=0']];
    yield 'option with shell characters' => [[], ['tag' => 'a; b $(c)'], ['--tag=a; b $(c)']];
    yield 'flag' => [[], ['all' => TRUE], ['--all']];
    yield 'omitted options' => [[], ['all' => FALSE, 'limit' => NULL], []];
    yield 'repeated option' => [[], ['tag' => ['a', 'b']], ['--tag=a', '--tag=b']];
    yield 'uri becomes url' => [[], ['uri' => 'https://example.com'], ['--url=https://example.com']];
    yield 'uri replaces the default url' => [[], ['uri' => 'https://example.com', 'url' => 'http://localhost/'], ['--url=https://example.com']];
    yield 'empty uri' => [[], ['uri' => NULL, 'url' => 'http://localhost/'], ['--url=http://localhost/']];
    yield 'disabled uri' => [[], ['uri' => FALSE, 'url' => 'http://localhost/'], ['--url=http://localhost/']];
    yield 'options before arguments' => [['articles'], ['update' => TRUE], ['--update', '--', 'articles']];
  }

}
