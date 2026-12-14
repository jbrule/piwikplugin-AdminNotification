<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\AdminNotification\tests\Unit;

use PHPUnit\Framework\TestCase;
use Piwik\Plugins\AdminNotification\AdminNotification;
use ReflectionClass;

/**
 * @group AdminNotification
 * @group AdminNotificationTest
 * @group Plugins
 */
class AdminNotificationTest extends TestCase
{
    /**
     * Built without the constructor so no plugin.json / cache access happens (keeps this a true unit test).
     */
    private function makePlugin(): AdminNotification
    {
        return (new ReflectionClass(AdminNotification::class))->newInstanceWithoutConstructor();
    }

    public function test_registerEvents_shouldSubscribeToLoginAndSettingsUpdate(): void
    {
        $this->assertSame(
            [
                'Login.authenticate.successful' => 'setNotificationV3',
                'SystemSettings.updated' => 'settingsChangedV3',
            ],
            $this->makePlugin()->registerEvents()
        );
    }

    public function test_registerEvents_shouldOnlyPointToExistingPublicMethods(): void
    {
        $plugin = $this->makePlugin();

        foreach ($plugin->registerEvents() as $event => $method) {
            $this->assertTrue(is_callable([$plugin, $method]), "Handler '$method' for event '$event' is not callable");
        }
    }
}
