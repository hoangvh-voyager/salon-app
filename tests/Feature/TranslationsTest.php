<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Every literal t('...') in the React pages and __('...') in PHP must have a
 * Vietnamese line, so a new screen can't ship half in English. Text built
 * from a variable, like t(item.title), can't be checked here: add those keys
 * to the JSON files by hand.
 */
class TranslationsTest extends TestCase
{
    public function test_every_literal_string_has_a_vietnamese_translation()
    {
        $dictionary = $this->vietnamese();
        $missing = [];

        foreach ($this->usedKeys() as $file => $keys) {
            foreach ($keys as $key) {
                if (! array_key_exists($key, $dictionary)) {
                    $missing[] = "{$file}: {$key}";
                }
            }
        }

        $this->assertSame([], $missing, "Add these keys to lang/vi.json or the module's lang/vi.json.");
    }

    public function test_module_navigation_titles_have_a_vietnamese_translation()
    {
        $dictionary = $this->vietnamese();

        foreach (File::glob(base_path('modules/*/module.json')) as $path) {
            $module = json_decode((string) File::get($path), true);

            foreach ($module['navigation'] ?? [] as $link) {
                $this->assertArrayHasKey($link['title'], $dictionary, $path);

                if (isset($link['group'])) {
                    $this->assertArrayHasKey($link['group'], $dictionary, $path);
                }
            }
        }
    }

    public function test_translation_files_are_valid_and_complete()
    {
        foreach ($this->dictionaryFiles() as $path) {
            $lines = json_decode((string) File::get($path), true);

            $this->assertIsArray($lines, "{$path} is not valid JSON.");

            foreach ($lines as $key => $text) {
                $this->assertIsString($text, "{$path}: {$key}");
                $this->assertNotSame('', trim($text), "{$path}: {$key} is empty.");
            }
        }
    }

    /**
     * @return array<string, string>
     */
    private function vietnamese(): array
    {
        $dictionary = [];

        foreach ($this->dictionaryFiles() as $path) {
            $dictionary += (array) json_decode((string) File::get($path), true);
        }

        return $dictionary;
    }

    /**
     * @return list<string>
     */
    private function dictionaryFiles(): array
    {
        return array_values(array_filter([
            base_path('lang/vi.json'),
            ...File::glob(base_path('modules/*/lang/vi.json')),
        ], 'is_file'));
    }

    /**
     * @return array<string, list<string>>
     */
    private function usedKeys(): array
    {
        $patterns = [
            'tsx' => '/(?<![\w.])t\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/',
            'php' => '/(?<![\w>])__\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/',
        ];

        $sources = [
            'tsx' => [resource_path('js'), base_path('modules')],
            'php' => [app_path(), base_path('routes'), base_path('modules')],
        ];

        $found = [];

        foreach ($sources as $type => $folders) {
            foreach ($folders as $folder) {
                foreach (File::allFiles($folder) as $file) {
                    $path = $file->getPathname();

                    if (! $this->shouldScan($path, $type)) {
                        continue;
                    }

                    preg_match_all($patterns[$type], $file->getContents(), $matches, PREG_SET_ORDER);

                    foreach ($matches as $match) {
                        $key = $match[2] ?? $match[1];
                        $found[$path][] = stripslashes($key);
                    }
                }
            }
        }

        return array_map(fn (array $keys) => array_values(array_unique($keys)), $found);
    }

    private function shouldScan(string $path, string $type): bool
    {
        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $wanted = $type === 'tsx' ? ['ts', 'tsx'] : ['php'];

        if (! in_array($extension, $wanted, true)) {
            return false;
        }

        // Generated code, shadcn/ui and tests hold no user-facing text.
        $skip = [
            resource_path('js/components/ui/'),
            resource_path('js/actions/'),
            resource_path('js/routes/'),
            resource_path('js/wayfinder/'),
            '/Tests/',
        ];

        foreach ($skip as $part) {
            if (str_contains($path, $part)) {
                return false;
            }
        }

        return true;
    }
}
