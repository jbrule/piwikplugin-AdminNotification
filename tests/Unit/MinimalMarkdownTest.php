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
 * Tests the (private, static) markdown converter. It receives input that has ALREADY been
 * HTML-escaped by Common::sanitizeInputValue(), which is why the security-relevant cases below
 * feed it escaped entities rather than raw markup.
 *
 * @group AdminNotification
 * @group MinimalMarkdownTest
 * @group Plugins
 */
class MinimalMarkdownTest extends TestCase
{
    private const LINK = '<a target="_blank" rel="noreferrer noopener" href="%s">%s</a>';

    private function render(string $escapedInput): string
    {
        $method = new ReflectionMethod(AdminNotification::class, 'minimal_markdown');

        return $method->invoke(null, $escapedInput);
    }

    /**
     * @dataProvider getSupportedSyntaxProvider
     */
    public function test_minimalMarkdown_shouldConvertSupportedSyntax(string $input, string $expected): void
    {
        $this->assertSame($expected, $this->render($input));
    }

    public static function getSupportedSyntaxProvider(): iterable
    {
        yield 'empty string' => ['', ''];
        yield 'plain text is left alone' => ['Hello world', 'Hello world'];
        yield 'bold' => ['This is **bold** text', 'This is <strong>bold</strong> text'];
        yield 'italic' => ['This is *italic* text', 'This is <em>italic</em> text'];
        yield 'bold and italic' => ['This is ***both*** text', 'This is <em><strong>both</strong></em> text'];
        yield 'heading 1' => ["# Title\nBody", "<h1>Title</h1>\nBody"];
        yield 'heading 2' => ["## Title\nBody", "<h2>Title</h2>\nBody"];
        yield 'heading 3' => ["### Title\nBody", "<h3>Title</h3>\nBody"];
        yield 'heading 4' => ["#### Title\nBody", "<h4>Title</h4>\nBody"];
        yield 'hash that is not at line start is not a heading' => ['text # not heading', 'text # not heading'];
        yield 'newline becomes br' => ["line1\nline2", "line1<br>\nline2"];
        yield 'blank line after heading keeps one br' => ["# T\n\nPara", "<h1>T</h1>\n<br>\nPara"];
        yield 'bold on consecutive lines' => ["**a**\n**b**", "<strong>a</strong><br>\n<strong>b</strong>"];
        yield 'already escaped entities pass through' => ['&lt;b&gt;x&lt;/b&gt;', '&lt;b&gt;x&lt;/b&gt;'];
        yield 'link' => [
            '[Link Name](https://github.com/jbrule)',
            sprintf(self::LINK, 'https://github.com/jbrule', 'Link Name'),
        ];
        yield 'link with www, path and query' => [
            '[Docs](https://www.example.com/a/b?x=1)',
            sprintf(self::LINK, 'https://www.example.com/a/b?x=1', 'Docs'),
        ];
        yield 'link label may contain punctuation' => [
            '[Read more, please](https://example.com/page)',
            sprintf(self::LINK, 'https://example.com/page', 'Read more, please'),
        ];
        yield 'two links on separate lines' => [
            "[a](http://example.com)\n[b](http://example.org)",
            sprintf(self::LINK, 'http://example.com', 'a') . "<br>\n" . sprintf(self::LINK, 'http://example.org', 'b'),
        ];
        yield 'documented example combining heading, bold and link' => [
            "# Maintenance\nSystem down **tonight** at 10pm. See [status](https://status.example.org/maint).",
            "<h1>Maintenance</h1>\nSystem down <strong>tonight</strong> at 10pm. See "
                . sprintf(self::LINK, 'https://status.example.org/maint', 'status') . '.',
        ];
    }

    /**
     * Messages are rendered with Notification::$raw = true, so a link must never be able to smuggle in a
     * dangerous scheme or break out of the href attribute.
     *
     * @dataProvider getUnsafeLinkProvider
     */
    public function test_minimalMarkdown_shouldNotCreateAnchor_forUnsafeLinkTargets(string $input): void
    {
        $this->assertStringNotContainsString('<a ', $this->render($input));
    }

    public static function getUnsafeLinkProvider(): iterable
    {
        yield 'javascript scheme' => ['[x](javascript:alert(1))'];
        yield 'javascript scheme with trailing tld-like text' => ['[x](javascript:alert(1);.com)'];
        yield 'escaped quote attempting to close the href attribute' => [
            '[x](https://example.com/&quot;onmouseover=&quot;alert(1))',
        ];
    }
}
