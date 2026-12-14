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
use ReflectionMethod;

/**
 * Each test here asserts the INTENDED behaviour of a defect found while reading the source, and is therefore
 * expected to FAIL against the current code. They are grouped so they can be excluded from a green run
 * (phpunit --exclude-group KnownIssues) and turned into regression tests once the plugin is fixed.
 *
 * Root causes (all in AdminNotification::minimal_markdown()):
 *  - the bold/italic patterns only allow [\w\s] inside the markers, so any punctuation or non-ASCII text
 *    makes the **bold** rule not match; the *italic* rule then matches the empty text between the two
 *    asterisks and emits stray <em></em> pairs while swallowing the asterisks.
 *  - the link pattern starts with a greedy \[(.*)\], so two links on one line collapse into a single anchor.
 *
 * @group AdminNotification
 * @group KnownIssues
 * @group Plugins
 */
class MinimalMarkdownKnownIssuesTest extends TestCase
{
    private const LINK = '<a target="_blank" rel="noreferrer noopener" href="%s">%s</a>';

    private function render(string $escapedInput): string
    {
        $method = new ReflectionMethod(AdminNotification::class, 'minimal_markdown');

        return $method->invoke(null, $escapedInput);
    }

    /**
     * @dataProvider getBoldProvider
     */
    public function test_minimalMarkdown_shouldRenderBold_whenTextContainsPunctuationOrNonAscii(string $input, string $expected): void
    {
        $this->assertSame($expected, $this->render($input));
    }

    public static function getBoldProvider(): iterable
    {
        yield 'trailing colon inside bold' => [
            '**Note:** maintenance tonight',
            '<strong>Note:</strong> maintenance tonight',
        ];
        yield 'comma inside bold' => ['**Hello, world**', '<strong>Hello, world</strong>'];
        yield 'non-ascii text inside bold' => [
            '**メンテナンス**',
            '<strong>メンテナンス</strong>',
        ];
    }

    public function test_minimalMarkdown_shouldRenderTwoLinksOnTheSameLine(): void
    {
        $this->assertSame(
            sprintf(self::LINK, 'http://example.com', 'a') . ' and ' . sprintf(self::LINK, 'http://example.org', 'b'),
            $this->render('[a](http://example.com) and [b](http://example.org)')
        );
    }
}
