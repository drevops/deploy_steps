<?php

declare(strict_types=1);

namespace Drupal\Tests\deploy_steps\Unit;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use Drupal\Tests\UnitTestCase;

/**
 * Tests the configuration of the dependency updates.
 *
 * @group DeployStep
 */
#[CoversNothing]
#[Group('DeployStep')]
class DeliveryConfigTest extends UnitTestCase {

  /**
   * Tests that the minimum release age applies to every dependency update.
   */
  public function testMinimumReleaseAgeAppliesToEveryUpdate(): void {
    // PHP resolves the symlinks of the build in __DIR__.
    $config = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/renovate.json'), TRUE, 512, JSON_THROW_ON_ERROR);

    $this->assertSame('3 days', $config['minimumReleaseAge']);

    foreach ([$config, ...$config['packageRules']] as $rule) {
      $this->assertNotSame('timestamp-optional', $rule['minimumReleaseAgeBehaviour'] ?? NULL);
      $this->assertSame('3 days', $rule['minimumReleaseAge'] ?? '3 days');
    }
  }

}
