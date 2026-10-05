<?php

declare(strict_types=1);

namespace Inventoros\Plugins\Teams\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Every language Inventoros ships has the plugin's browser and server
 * strings, with the same keys and placeholders as English, and no em dashes.
 */
final class TranslationsTest extends TestCase
{
    private const LOCALES = ['ar', 'de', 'en', 'es', 'fr', 'it', 'ja', 'ko', 'nl', 'pl', 'pt-BR', 'ru', 'tr', 'zh-CN'];

    /**
     * @param  array<string, mixed>  $tree
     * @return array<string, string>
     */
    private static function flatten(array $tree, string $prefix = ''): array
    {
        $out = [];
        foreach ($tree as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($value)) {
                $out += self::flatten($value, $path);
            } else {
                $out[$path] = (string) $value;
            }
        }

        return $out;
    }

    /**
     * @return array<int, string>
     */
    private static function placeholders(string $text): array
    {
        preg_match_all('/\{[a-z]+\}|:[a-z]+/', $text, $m);
        $found = array_values(array_unique($m[0]));
        sort($found);

        return $found;
    }

    public function test_every_locale_has_the_same_browser_strings_as_english(): void
    {
        $root = dirname(__DIR__, 2).'/ui/src/locales/';
        $english = self::flatten(json_decode((string) file_get_contents($root.'en.json'), true, 512, JSON_THROW_ON_ERROR));

        foreach (self::LOCALES as $locale) {
            $this->assertFileExists($root.$locale.'.json');
            $strings = self::flatten(json_decode((string) file_get_contents($root.$locale.'.json'), true, 512, JSON_THROW_ON_ERROR));

            $this->assertSame(array_keys($english), array_keys($strings), "{$locale}.json keys");
            foreach ($english as $key => $text) {
                $this->assertSame(self::placeholders($text), self::placeholders($strings[$key]), "{$locale}.json {$key} placeholders");
                $this->assertStringNotContainsString("\u{2014}", $strings[$key], "{$locale}.json {$key} has an em dash");
            }
        }
    }

    public function test_every_locale_has_the_same_server_strings_as_english(): void
    {
        $root = dirname(__DIR__, 2).'/lang/';
        $english = self::flatten(require $root.'en/messages.php');

        foreach (self::LOCALES as $locale) {
            $this->assertFileExists($root.$locale.'/messages.php');
            $strings = self::flatten(require $root.$locale.'/messages.php');

            $this->assertSame(array_keys($english), array_keys($strings), "{$locale}/messages.php keys");
            foreach ($english as $key => $text) {
                $this->assertSame(self::placeholders($text), self::placeholders($strings[$key]), "{$locale}/messages.php {$key} placeholders");
                $this->assertSame(substr_count($text, '|'), substr_count($strings[$key], '|'), "{$locale}/messages.php {$key} plural segments");
                $this->assertStringNotContainsString("\u{2014}", $strings[$key], "{$locale}/messages.php {$key} has an em dash");
            }
        }
    }
}
