<?php

declare(strict_types=1);

$relativePath = 'app/src/main/java/com/nativephp/mobile/network/WebViewManager.kt';
$inspectorCall = 'val inspectorResponse = requestInspector.shouldInterceptRequest(view, request)';
$safeReplacement = 'val inspectorResponse: WebResourceResponse? = null // Disabled: the inspector logs raw request headers.';

$workingDirectory = getcwd() ?: __DIR__.'/..';
$targets = [
    $workingDirectory.'/vendor/nativephp/mobile/resources/androidstudio/'.$relativePath,
    $workingDirectory.'/nativephp/android/'.$relativePath,
    dirname($workingDirectory).'/'.$relativePath,
];

$patched = 0;
foreach (array_unique($targets) as $target) {
    if (! is_file($target)) {
        continue;
    }

    $contents = file_get_contents($target);
    if ($contents === false) {
        fwrite(STDERR, "Unable to read NativePHP WebViewManager: {$target}\n");
        exit(1);
    }

    if (str_contains($contents, $inspectorCall)) {
        $contents = str_replace($inspectorCall, $safeReplacement, $contents);
    }
    if (str_contains($contents, 'Disabled: the inspector logs raw request headers.')) {
        $contents = preg_replace('/^import com\\.acsbendi\\.requestinspectorwebview\\.RequestInspectorWebViewClient\\R/m', '', $contents);
        if (! is_string($contents)) {
            fwrite(STDERR, "Unable to patch NativePHP WebViewManager: {$target}\n");
            exit(1);
        }
        $contents = preg_replace('/^\s*private val requestInspector = RequestInspectorWebViewClient\(webView\)\R/m', "\n", $contents);
        if (! is_string($contents)) {
            fwrite(STDERR, "Unable to patch NativePHP WebViewManager: {$target}\n");
            exit(1);
        }
        if (file_put_contents($target, $contents) === false) {
            fwrite(STDERR, "Unable to patch NativePHP WebViewManager: {$target}\n");
            exit(1);
        }
        $patched++;

        continue;
    }

    fwrite(STDERR, "NativePHP WebViewManager changed; review request logging before building: {$target}\n");
    exit(1);
}

if ($patched > 0) {
    fwrite(STDOUT, "Disabled unredacted NativePHP request inspection in {$patched} Android source file(s).\n");
}
