<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Identity the installed Android/iOS shell appends to its WebView user agent:
 *
 *   DlinicShell/<versionName>+<versionCode> DlinicPkg/<package> [DlinicClinic/<clinic slug>]
 *
 * The clinic token is present only in white-label builds. Values are client
 * supplied and only ever narrow the experience to one clinic's public pages,
 * so they are treated as hints, never as authentication.
 */
final class NativeShellIdentity
{
    private const ATTRIBUTE = '_native_shell_identity';

    private function __construct(
        public readonly string $package,
        public readonly string $version,
        public readonly ?int $build,
        public readonly ?string $clinicSlug,
    ) {}

    public static function fromRequest(Request $request): ?self
    {
        if ($request->attributes->has(self::ATTRIBUTE)) {
            return $request->attributes->get(self::ATTRIBUTE);
        }

        $identity = self::parse((string) $request->userAgent());
        $request->attributes->set(self::ATTRIBUTE, $identity);

        return $identity;
    }

    public static function parse(string $userAgent): ?self
    {
        if (strlen($userAgent) > 2048
            || preg_match('/(?:^|\s)DlinicShell\/(\d{1,4}\.\d{1,4}\.\d{1,4})(?:\+(\d{1,10}))?(?=\s|$)/', $userAgent, $shell) !== 1
            || preg_match('/(?:^|\s)DlinicPkg\/([a-z][a-z0-9_]*(?:\.[a-z][a-z0-9_]*)+)(?=\s|$)/', $userAgent, $package) !== 1
            || strlen($package[1]) > 255) {
            return null;
        }

        $clinicSlug = null;
        if (preg_match('/(?:^|\s)DlinicClinic\/([a-z0-9][a-z0-9-]{0,99})(?=\s|$)/i', $userAgent, $clinic) === 1) {
            $clinicSlug = $clinic[1];
        }

        $build = isset($shell[2]) && $shell[2] !== '' && (int) $shell[2] > 0 ? (int) $shell[2] : null;

        return new self($package[1], $shell[1], $build, $clinicSlug);
    }
}
