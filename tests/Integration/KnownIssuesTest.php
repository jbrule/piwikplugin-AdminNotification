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
use Piwik\Plugins\AdminNotification\API;
use Piwik\Plugins\AdminNotification\SystemSettings;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * Asserts INTENDED behaviour for defects found while reading the source. These are expected to FAIL against the
 * current code (exclude with --exclude-group KnownIssues for a green run).
 *
 *  - API::getTitle() reads $settings->title, but the property is called $messageTitle ('title' is only the
 *    storage name), so the call dereferences null and throws.
 *  - AdminNotification::setNotificationV3() protects newlines with the literal token "!nl". A message that
 *    legitimately contains the text "!nl" gets a line break injected.
 *
 * @group AdminNotification
 * @group KnownIssues
 * @group Plugins
 */
class KnownIssuesTest extends IntegrationTestCase
{
    public function test_apiGetTitle_shouldReturnTheConfiguredTitle(): void
    {
        $settings = new SystemSettings();
        $settings->messageTitle->setValue('Planned downtime');
        $settings->save();

        $this->assertSame('Planned downtime', API::getInstance()->getTitle());
    }

    public function test_apiGetTitle_shouldReturnTheDefaultTitle_whenNothingWasSaved(): void
    {
        $this->assertSame('Message from Matomo Administrator', API::getInstance()->getTitle());
    }

    public function test_message_shouldKeepALiteralNewlineTokenInUserText(): void
    {
        $posted = null;
        Piwik::addAction('AdminNotification.notice', function (&$notification) use (&$posted) {
            $posted = $notification;
        });

        $settings = new SystemSettings();
        $settings->enabled->setValue(true);
        $settings->message->setValue('Please run the !nl command');
        $settings->save();

        $this->assertInstanceOf(Notification::class, $posted);
        $this->assertSame('Please run the !nl command', $posted->message);
    }
}
