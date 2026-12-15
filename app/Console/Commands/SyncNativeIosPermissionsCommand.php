<?php

declare(strict_types=1);

namespace App\Console\Commands;

use DOMDocument;
use DOMElement;
use Illuminate\Console\Command;

/**
 * Writes the iOS permission reasons (config nativephp.ios.usage_descriptions) into the
 * NativePHP Xcode project's Info.plist files. iOS closes an app that opens the camera,
 * microphone or photos without them, and App Review rejects it.
 *
 * Runs on its own after native:install and before native:run / native:build / native:package
 * (AppServiceProvider), for the Dlinic app and white-label clinic apps alike.
 */
class SyncNativeIosPermissionsCommand extends Command
{
    protected $signature = 'native:sync-ios-permissions {--check : Only report whether every Info.plist has the texts}';

    protected $description = 'Write the iOS camera, microphone and photo permission reasons into the NativePHP iOS Info.plist files.';

    public function handle(): int
    {
        $descriptions = array_filter(
            (array) config('nativephp.ios.usage_descriptions', []),
            fn ($text, $key) => is_string($key) && is_string($text) && trim($text) !== '',
            ARRAY_FILTER_USE_BOTH
        );
        if ($descriptions === []) {
            $this->error('No iOS permission texts in config nativephp.ios.usage_descriptions.');

            return self::FAILURE;
        }

        $files = array_values(array_filter(self::plistPaths(), 'is_file'));
        if ($files === []) {
            $this->info('No NativePHP iOS project yet (nativephp/ios): nothing to update.');

            return self::SUCCESS;
        }

        $ok = true;
        foreach ($files as $file) {
            $ok = ($this->option('check') ? $this->check($file, $descriptions) : $this->write($file, $descriptions)) && $ok;
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    /** @return list<string> */
    public static function plistPaths(): array
    {
        return [
            base_path('nativephp/ios/NativePHP/Info.plist'),
            base_path('nativephp/ios/NativePHP-simulator-Info.plist'),
        ];
    }

    /** @param  array<string, string>  $descriptions */
    private function write(string $file, array $descriptions): bool
    {
        [$dom, $root] = $this->load($file);
        if (! $root) {
            return false;
        }

        $values = $this->stringValues($root);
        $changed = false;
        foreach ($descriptions as $key => $text) {
            if (isset($values[$key])) {
                if ($values[$key]->textContent !== $text) {
                    $values[$key]->textContent = $text;
                    $changed = true;
                }

                continue;
            }
            $root->appendChild($dom->createElement('key', $key));
            $value = $dom->createElement('string');
            $value->appendChild($dom->createTextNode($text));
            $root->appendChild($value);
            $changed = true;
        }

        if ($changed && $dom->save($file) === false) {
            $this->error('Could not save '.$this->relative($file));

            return false;
        }
        $this->line(($changed ? 'Updated ' : 'Already up to date: ').$this->relative($file));

        return true;
    }

    /** @param  array<string, string>  $descriptions */
    private function check(string $file, array $descriptions): bool
    {
        [, $root] = $this->load($file);
        if (! $root) {
            return false;
        }
        $values = $this->stringValues($root);
        $missing = array_keys(array_filter($descriptions, fn ($text, $key) => ($values[$key] ?? null)?->textContent !== $text, ARRAY_FILTER_USE_BOTH));
        if ($missing !== []) {
            $this->error($this->relative($file).' is missing: '.implode(', ', $missing));

            return false;
        }
        $this->line('In sync: '.$this->relative($file));

        return true;
    }

    /** @return array{0: DOMDocument, 1: ?DOMElement} */
    private function load(string $file): array
    {
        $dom = new DOMDocument;
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = true;
        $root = null;
        if (@$dom->load($file, LIBXML_NONET)) {
            foreach ($dom->documentElement?->childNodes ?? [] as $node) {
                if ($node instanceof DOMElement && $node->tagName === 'dict') {
                    $root = $node;
                    break;
                }
            }
        }
        if (! $root) {
            $this->error('Not a readable Info.plist: '.$this->relative($file));
        }

        return [$dom, $root];
    }

    /**
     * The top-level <key> → <string> pairs.
     *
     * @return array<string, DOMElement>
     */
    private function stringValues(DOMElement $root): array
    {
        $values = [];
        $key = null;
        foreach ($root->childNodes as $node) {
            if (! $node instanceof DOMElement) {
                continue;
            }
            if ($node->tagName === 'key') {
                $key = $node->textContent;

                continue;
            }
            if ($key !== null && $node->tagName === 'string') {
                $values[$key] = $node;
            }
            $key = null;
        }

        return $values;
    }

    private function relative(string $file): string
    {
        return ltrim(str_replace(base_path(), '', $file), '\\/');
    }
}
