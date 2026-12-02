<?php

declare(strict_types=1);

namespace App\Support;

use Symfony\Component\Console\Input\InputInterface;

final class NativeAndroidCommandGuard
{
    public static function targetsAndroid(InputInterface $input): bool
    {
        // NativePHP package flags take precedence over its platform argument.
        if ($input->hasParameterOption('--ios')) {
            return false;
        }
        if ($input->hasParameterOption('--android')) {
            return true;
        }
        foreach (['os', 'platform'] as $argument) {
            if (! $input->hasArgument($argument)) {
                continue;
            }
            $platform = strtolower((string) $input->getArgument($argument));
            if (in_array($platform, ['ios', 'i'], true)) {
                return false;
            }
            if (in_array($platform, ['android', 'a', 'both'], true)) {
                return true;
            }
        }

        // On macOS NativePHP automatically selects an iOS-only installation.
        // If Android is installed or could be selected, verify it before building.
        return PHP_OS_FAMILY !== 'Darwin'
            || ! is_dir(base_path('nativephp/ios'))
            || is_dir(base_path('nativephp/android'));
    }
}
