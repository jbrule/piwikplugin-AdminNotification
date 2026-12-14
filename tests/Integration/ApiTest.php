<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\AdminNotification\tests\Integration;

use Piwik\Notification;
use Piwik\Plugins\AdminNotification\API;
use Piwik\Plugins\AdminNotification\SystemSettings;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * @group AdminNotification
 * @group ApiTest
 * @group Plugins
 */
class ApiTest extends IntegrationTestCase
{
    private function saveSettings(array $values): void
    {
        $settings = new SystemSettings();
        foreach ($values as $name => $value) {
            $settings->$name->setValue($value);
        }
        $settings->save();
    }

    public function test_isEnabled_shouldBeFalse_byDefault(): void
    {
        $this->assertFalse(API::getInstance()->isEnabled());
    }

    public function test_isEnabled_shouldBeFalse_whenEnabledButMessageIsEmpty(): void
    {
        $this->saveSettings(['enabled' => true]);

        $this->assertFalse(API::getInstance()->isEnabled());
    }

    public function test_isEnabled_shouldBeFalse_whenMessageIsSetButNotEnabled(): void
    {
        $this->saveSettings(['enabled' => false, 'message' => 'Hello']);

        $this->assertFalse(API::getInstance()->isEnabled());
    }

    public function test_isEnabled_shouldBeTrue_whenEnabledAndMessageIsSet(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => 'Hello']);

        $this->assertTrue(API::getInstance()->isEnabled());
    }

    public function test_getters_shouldReturnTheSavedValues(): void
    {
        $this->saveSettings([
            'enabled' => true,
            'message' => 'Hello **team**',
            'context' => Notification::CONTEXT_ERROR,
            'type' => Notification::TYPE_TRANSIENT,
            'priority' => Notification::PRIORITY_MIN,
        ]);

        $api = API::getInstance();

        // The API exposes the RAW message, not the rendered markdown.
        $this->assertSame('Hello **team**', $api->getMessage());
        $this->assertSame(Notification::CONTEXT_ERROR, $api->getContext());
        $this->assertSame(Notification::TYPE_TRANSIENT, $api->getType());
        $this->assertEquals(Notification::PRIORITY_MIN, $api->getPriority());
    }

    public function test_getters_shouldReturnDefaults_whenNothingWasSaved(): void
    {
        $api = API::getInstance();

        $this->assertSame('', $api->getMessage());
        $this->assertSame(Notification::CONTEXT_INFO, $api->getContext());
        $this->assertSame(Notification::TYPE_PERSISTENT, $api->getType());
        $this->assertEquals(Notification::PRIORITY_MAX, $api->getPriority());
    }
}
