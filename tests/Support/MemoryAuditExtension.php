<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;

/** Optional diagnostics: phpunit --extension Tests\Support\MemoryAuditExtension */
final class MemoryAuditExtension implements Extension
{
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        $path = dirname(__DIR__, 2).'/storage/logs/phpunit-memory-'.getmypid().'.jsonl';
        file_put_contents($path, '');
        putenv('PHPUNIT_MEMORY_AUDIT_LOG='.$path);
        fwrite(STDERR, 'Memory audit: '.$path.PHP_EOL);
        $facade->registerSubscriber(new class($path) implements FinishedSubscriber
        {
            public function __construct(private string $path) {}

            public function notify(Finished $event): void
            {
                $record = ['test' => $event->test()->id(), 'memory_bytes' => memory_get_usage(true), 'peak_bytes' => memory_get_peak_usage(true)];
                if (class_exists(\Laravel\Telescope\Telescope::class, false)) {
                    $record['hidden_request_parameters'] = count(\Laravel\Telescope\Telescope::$hiddenRequestParameters);
                    $record['hidden_response_parameters'] = count(\Laravel\Telescope\Telescope::$hiddenResponseParameters);
                    $record['queued_telescope_entries'] = count(\Laravel\Telescope\Telescope::$entriesQueue);
                }
                file_put_contents($this->path, json_encode($record, JSON_THROW_ON_ERROR).PHP_EOL, FILE_APPEND | LOCK_EX);
            }
        });
    }
}
