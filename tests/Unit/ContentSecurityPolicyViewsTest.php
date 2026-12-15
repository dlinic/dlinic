<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Pages run under a Content-Security-Policy without 'unsafe-inline': an inline onclick=""
 * or a <script> without the nonce would silently stop working. Views use data-on-click=""
 * (resources/js/csp-actions.js) and <script nonce="{{ $cspNonce ?? '' }}">.
 */
class ContentSecurityPolicyViewsTest extends TestCase
{
    /** @return iterable<string, string> */
    private function views(): iterable
    {
        $root = dirname(__DIR__, 2).'/resources/views';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            // Emails and PDFs are not opened in a browser page with the policy.
            if (! str_ends_with($path, '.blade.php') || preg_match('#/(emails|pdf)/#', $path)) {
                continue;
            }
            yield substr($path, strlen($root) + 1) => (string) file_get_contents($path);
        }
    }

    public function test_views_have_no_inline_event_handlers(): void
    {
        $found = [];
        foreach ($this->views() as $name => $source) {
            if (preg_match_all('/\son(click|change|submit|input|load|error|keydown|keyup|focus|blur|mouse\w+|touch\w+)\s*=\s*["\']/i', $source, $m)) {
                $found[] = $name.' ('.implode(', ', array_unique($m[0])).')';
            }
            if (str_contains($source, 'href="javascript:')) {
                $found[] = $name.' (javascript: link)';
            }
        }

        $this->assertSame([], $found, 'Use data-on-* instead of inline handlers: '.implode('; ', $found));
    }

    public function test_every_script_tag_carries_the_nonce(): void
    {
        $found = [];
        foreach ($this->views() as $name => $source) {
            if (preg_match_all('/<script(?=[\s>])[^>]*>/i', $source, $m)) {
                foreach ($m[0] as $tag) {
                    if (stripos($tag, 'nonce=') === false) {
                        $found[] = $name.': '.$tag;
                    }
                }
            }
        }

        $this->assertSame([], $found, 'Add nonce="{{ $cspNonce ?? \'\' }}": '.implode('; ', $found));
    }
}
