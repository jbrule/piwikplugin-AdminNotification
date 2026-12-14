<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\AdminNotification\tests\Integration;

use Piwik\Notification;
use Piwik\Plugins\AdminNotification\SystemSettings;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * @group AdminNotification
 * @group SystemSettingsTest
 * @group Plugins
 */
class SystemSettingsTest extends IntegrationTestCase
{
    public function test_defaults_shouldMatchDocumentedBehaviour(): void
    {
        $settings = new SystemSettings();

        $this->assertEmpty($settings->enabled->getValue());
        $this->assertSame('Message from Matomo Administrator', $settings->messageTitle->getValue());
        $this->assertSame('', $settings->message->getValue());
        $this->assertSame(Notification::CONTEXT_INFO, $settings->context->getValue());
        $this->assertSame(Notification::TYPE_PERSISTENT, $settings->type->getValue());
        $this->assertEquals(Notification::PRIORITY_MAX, $settings->priority->getValue());
    }

    public function test_values_shouldBePersistedAndReadBackByANewInstance(): void
    {
        $settings = new SystemSettings();
        $settings->enabled->setValue(true);
        $settings->messageTitle->setValue('Planned downtime');
        $settings->message->setValue("Line one\nLine two");
        $settings->context->setValue(Notification::CONTEXT_WARNING);
        $settings->type->setValue(Notification::TYPE_TRANSIENT);
        $settings->priority->setValue(Notification::PRIORITY_LOW);
        $settings->save();

        $reloaded = new SystemSettings();

        $this->assertTrue((bool) $reloaded->enabled->getValue());
        $this->assertSame('Planned downtime', $reloaded->messageTitle->getValue());
        $this->assertSame("Line one\nLine two", $reloaded->message->getValue());
        $this->assertSame(Notification::CONTEXT_WARNING, $reloaded->context->getValue());
        $this->assertSame(Notification::TYPE_TRANSIENT, $reloaded->type->getValue());
        $this->assertEquals(Notification::PRIORITY_LOW, $reloaded->priority->getValue());
    }

    /**
     * @dataProvider getBlankValueProvider
     */
    public function test_title_shouldRejectBlankValues(string $blank): void
    {
        $settings = new SystemSettings();

        $this->expectException(\Exception::class);
        // Translations are not loaded in integration tests, so the raw token may be what is thrown.
        $this->expectExceptionMessageMatches('/TitleMissing|You must provide a title/');

        $settings->messageTitle->setValue($blank);
    }

    /**
     * @dataProvider getBlankValueProvider
     */
    public function test_message_shouldRejectBlankValues(string $blank): void
    {
        $settings = new SystemSettings();

        $this->expectException(\Exception::class);
        $this->expectExceptionMessageMatches('/MessageMissing|You must provide a message/');

        $settings->message->setValue($blank);
    }

    public static function getBlankValueProvider(): iterable
    {
        yield 'empty string' => [''];
        yield 'spaces only' => ['   '];
        yield 'tabs and newlines only' => ["\t\n"];
    }

    public function test_selectSettings_shouldOfferExactlyTheNotificationConstants(): void
    {
        $settings = new SystemSettings();

        $this->assertEqualsCanonicalizing(
            [Notification::CONTEXT_INFO, Notification::CONTEXT_ERROR, Notification::CONTEXT_SUCCESS, Notification::CONTEXT_WARNING],
            array_keys($settings->context->configureField()->availableValues)
        );
        $this->assertEqualsCanonicalizing(
            [Notification::TYPE_PERSISTENT, Notification::TYPE_TRANSIENT, Notification::TYPE_TOAST],
            array_keys($settings->type->configureField()->availableValues)
        );
        $this->assertEqualsCanonicalizing(
            [Notification::PRIORITY_MIN, Notification::PRIORITY_LOW, Notification::PRIORITY_HIGH, Notification::PRIORITY_MAX],
            array_keys($settings->priority->configureField()->availableValues)
        );
    }
}
