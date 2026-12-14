<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\AdminNotification\tests\Integration;

use Piwik\Plugins\AdminNotification\AdminNotification;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * Guards the "is this plugin loadable on Matomo 6" contract and the translation files.
 *
 * @group AdminNotification
 * @group PluginMetadataTest
 * @group Plugins
 */
class PluginMetadataTest extends IntegrationTestCase
{
    private function getPluginDir(): string
    {
        // tests/Integration -> tests -> plugin root
        return dirname(__DIR__, 2);
    }

    private function readJson(string $relativePath): array
    {
        $content = file_get_contents($this->getPluginDir() . '/' . $relativePath);
        $decoded = json_decode((string) $content, true);
        $this->assertIsArray($decoded, "$relativePath is not valid JSON");

        return $decoded;
    }

    public function test_pluginDirectory_shouldBeNamedLikeThePlugin(): void
    {
        // A git clone is often called "piwikplugin-AdminNotification"; Matomo only loads plugins/AdminNotification.
        $this->assertSame('AdminNotification', basename($this->getPluginDir()));
    }

    public function test_pluginJson_shouldDeclareNameMatchingTheDirectory(): void
    {
        $this->assertSame('AdminNotification', $this->readJson('plugin.json')['name']);
    }

    public function test_pluginJson_shouldRequireMatomo6Only(): void
    {
        $require = $this->readJson('plugin.json')['require']['matomo'] ?? '';

        // Matomo 6 plugins must use a "-b1" lower bound and must not span two major versions.
        $this->assertMatchesRegularExpression('/^>=6\.\d+\.\d+-b\d+,<7\.0\.0-b1$/', $require);
    }

    public function test_plugin_shouldHaveNoMissingDependenciesOnTheRunningMatomo(): void
    {
        $plugin = new AdminNotification();

        $this->assertFalse($plugin->hasMissingDependencies(), (string) $plugin->getMissingDependenciesAsString());
    }

    public function test_settingsTranslationTokens_shouldAllExistInEnglishLanguageFile(): void
    {
        $source = file_get_contents($this->getPluginDir() . '/SystemSettings.php');
        preg_match_all('/\$this->t\(\'([A-Za-z]+)\'\)/', (string) $source, $matches);
        $usedTokens = array_unique($matches[1]);

        $this->assertNotEmpty($usedTokens);

        $english = $this->readJson('lang/en.json')['AdminNotification'];
        $this->assertSame([], array_values(array_diff($usedTokens, array_keys($english))));
    }

    public function test_japaneseTranslation_shouldHaveTheSameKeysAsEnglish(): void
    {
        $english = array_keys($this->readJson('lang/en.json')['AdminNotification']);
        $japanese = array_keys($this->readJson('lang/ja.json')['AdminNotification']);

        $this->assertEqualsCanonicalizing($english, $japanese);
    }
}
