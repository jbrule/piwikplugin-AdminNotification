<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\AdminNotification\tests\Integration;

use Piwik\Notification;
use Piwik\Piwik;
use Piwik\Plugins\AdminNotification\AdminNotification;
use Piwik\Plugins\AdminNotification\SystemSettings;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * End-to-end tests for the plugin's actual job: turning saved settings into a dashboard notification.
 *
 * The payload is captured through the plugin's own 'AdminNotification.notice' event (stable, public extension
 * point). Whether a notification is queued/cancelled is checked through Notification\Manager.
 *
 * @group AdminNotification
 * @group NotificationFlowTest
 * @group Plugins
 */
class NotificationFlowTest extends IntegrationTestCase
{
    private const NOTIFICATION_ID = 'AdminNotification_notice';

    /** @var Notification|null */
    private $posted;

    public function setUp(): void
    {
        parent::setUp();

        $this->posted = null;
        Piwik::addAction('AdminNotification.notice', function (&$notification) {
            $this->posted = $notification;
        });
    }

    private function saveSettings(array $values): void
    {
        $settings = new SystemSettings();
        foreach ($values as $name => $value) {
            $settings->$name->setValue($value);
        }
        // save() fires 'SystemSettings.updated', which the plugin listens to.
        $settings->save();
    }

    private function isNotificationQueued(): bool
    {
        return array_key_exists(self::NOTIFICATION_ID, Notification\Manager::getAllNotificationsToDisplay());
    }

    public function test_save_shouldPostNotificationWithConfiguredValues_whenEnabled(): void
    {
        $this->saveSettings([
            'enabled' => true,
            'messageTitle' => 'Maintenance',
            'message' => 'Down **tonight**',
            'context' => Notification::CONTEXT_WARNING,
            'type' => Notification::TYPE_TOAST,
            'priority' => Notification::PRIORITY_HIGH,
        ]);

        $this->assertInstanceOf(Notification::class, $this->posted);
        $this->assertSame('Maintenance', $this->posted->title);
        $this->assertSame('Down <strong>tonight</strong>', $this->posted->message);
        $this->assertSame(Notification::CONTEXT_WARNING, $this->posted->context);
        $this->assertSame(Notification::TYPE_TOAST, $this->posted->type);
        $this->assertEquals(Notification::PRIORITY_HIGH, $this->posted->priority);
        $this->assertTrue($this->posted->raw, 'Markdown output is HTML, so the notification must be raw');
    }

    public function test_save_shouldUseDocumentedDefaults_whenOnlyEnabledAndMessageAreSet(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => 'Hello']);

        $this->assertSame('Message from Matomo Administrator', $this->posted->title);
        $this->assertSame(Notification::CONTEXT_INFO, $this->posted->context);
        $this->assertSame(Notification::TYPE_PERSISTENT, $this->posted->type);
        $this->assertEquals(Notification::PRIORITY_MAX, $this->posted->priority);
    }

    public function test_save_shouldQueueNotification_whenEnabled(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => 'Hello']);

        $this->assertTrue($this->isNotificationQueued());
    }

    public function test_save_shouldCancelNotificationAndPostNothing_whenDisabled(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => 'Hello']);
        $this->assertTrue($this->isNotificationQueued());

        $this->posted = null;
        $this->saveSettings(['enabled' => false]);

        $this->assertNull($this->posted);
        $this->assertFalse($this->isNotificationQueued());
    }

    public function test_save_shouldReplaceTheQueuedNotification_whenMessageChanges(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => 'First']);
        $this->saveSettings(['message' => 'Second']);

        $this->assertSame('Second', $this->posted->message);
        $notifications = Notification\Manager::getAllNotificationsToDisplay();
        $this->assertSame('Second', $notifications[self::NOTIFICATION_ID]->message);
    }

    public function test_message_shouldBeHtmlEscapedBeforeMarkdownIsApplied(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => '<script>alert(1)</script> **ok**']);

        $this->assertStringNotContainsString('<script', $this->posted->message);
        $this->assertStringContainsString('&lt;script&gt;', $this->posted->message);
        $this->assertStringContainsString('<strong>ok</strong>', $this->posted->message);
    }

    public function test_message_shouldNotAllowAttributeInjectionThroughLinks(): void
    {
        $this->saveSettings([
            'enabled' => true,
            'message' => '[x](https://example.com/" onmouseover="alert(1))',
        ]);

        $this->assertStringNotContainsString('<a ', $this->posted->message);
        $this->assertStringNotContainsString('onmouseover="', $this->posted->message);
    }

    public function test_message_shouldConvertAnyNewlineStyleToASingleBr(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => "line1\r\nline2\rline3\nline4"]);

        $this->assertSame("line1<br>\nline2<br>\nline3<br>\nline4", $this->posted->message);
    }

    public function test_message_shouldRenderMarkdownThroughTheWholePipeline(): void
    {
        $this->saveSettings([
            'enabled' => true,
            'message' => "# Maintenance\nSystem down **tonight**. See [status](https://status.example.org/maint).",
        ]);

        $this->assertSame(
            "<h1>Maintenance</h1>\nSystem down <strong>tonight</strong>. See "
                . '<a target="_blank" rel="noreferrer noopener" href="https://status.example.org/maint">status</a>.',
            $this->posted->message
        );
    }

    public function test_loginEvent_shouldRepostTheNotification(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => 'Hello']);

        // Simulate a new session: the notification is gone and nothing has been posted yet.
        Notification\Manager::cancel(self::NOTIFICATION_ID);
        $this->posted = null;
        $this->assertFalse($this->isNotificationQueued());

        Piwik::postEvent('Login.authenticate.successful', ['someuser']);

        $this->assertInstanceOf(Notification::class, $this->posted);
        $this->assertTrue($this->isNotificationQueued());
    }

    public function test_loginEvent_shouldNotPostAnything_whenDisabled(): void
    {
        $this->saveSettings(['enabled' => false, 'message' => 'Hello']);
        $this->posted = null;

        Piwik::postEvent('Login.authenticate.successful', ['someuser']);

        $this->assertNull($this->posted);
        $this->assertFalse($this->isNotificationQueued());
    }

    public function test_deactivate_shouldCancelTheQueuedNotification(): void
    {
        $this->saveSettings(['enabled' => true, 'message' => 'Hello']);
        $this->assertTrue($this->isNotificationQueued());

        (new AdminNotification())->deactivate();

        $this->assertFalse($this->isNotificationQueued());
    }
}
