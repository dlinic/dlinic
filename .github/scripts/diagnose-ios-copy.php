<?php
declare(strict_types=1);

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$source = realpath(__DIR__.'/../..');
$temporary = getenv('RUNNER_TEMP');
if ($source === false || ! is_string($temporary) || ! is_dir($temporary)) {
    throw new RuntimeException('Missing isolated runner directory.');
}
$destination = $temporary.'/ios-copy-check';
if (! mkdir($destination, 0700) && ! is_dir($destination)) {
    throw new RuntimeException('Could not create isolated copy directory.');
}
$command = ['rsync', '-av', '--copy-links'];
$patterns = Native\Mobile\Support\BundleFileManager::excludes(config('nativephp.cleanup_exclude_files', []), $source);
echo 'Chat link excluded: '.(in_array('/public/images/chat', $patterns, true) ? 'yes' : 'no').PHP_EOL;
foreach ($patterns as $pattern) {
    $command[] = '--exclude='.$pattern;
}
$command[] = $source.'/';
$command[] = $destination.'/';
$process = new Symfony\Component\Process\Process($command);
$process->setTimeout(600);
$process->run();
if (! $process->isSuccessful()) {
    fwrite(STDERR, 'Bundle copy failed with exit code '.$process->getExitCode().PHP_EOL);
    fwrite(STDERR, $process->getErrorOutput());
    $lines = preg_split('/\R/', $process->getOutput()) ?: [];
    $errors = array_values(array_filter($lines, static fn ($line) => preg_match('/rsync|error|failed|permission denied|no such file/i', $line) === 1));
    fwrite(STDERR, implode(PHP_EOL, array_slice($errors, -35)).PHP_EOL);
    $entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
    foreach ($entries as $entry) {
        $path = $entry->getPathname();
        if (is_link($path) && ! file_exists($path)) {
            fwrite(STDERR, 'Dangling link: '.substr($path, strlen($source) + 1).PHP_EOL);
        }
    }
    exit(1);
}
echo "Isolated bundle copy succeeded.\n";
