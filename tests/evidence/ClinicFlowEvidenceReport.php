<?php

namespace Tests\Evidence;

use Illuminate\Support\Str;

final class ClinicFlowEvidenceReport
{
    /** @var array<int, array<string, mixed>> */
    private array $entries = [];

    public function add(array $entry): void
    {
        $entry['run_id'] ??= (string) Str::uuid();
        $entry['recorded_at'] ??= now()->toIso8601String();
        $entry['input'] = $this->redact($entry['input'] ?? []);
        $this->entries[] = $entry;
    }

    public function toArray(): array
    {
        return ['schema' => 'clinic-flow-evidence/v1', 'entries' => $this->entries];
    }

    public function write(string $path): void
    {
        file_put_contents($path, json_encode($this->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function redact(mixed $value): mixed
    {
        if (! is_array($value)) return $value;
        $result = [];
        foreach ($value as $key => $item) {
            $name = strtolower((string) $key);
            $result[$key] = Str::contains($name, ['password', 'otp', 'token', 'authorization', 'qr']) ? '[REDACTED]' : $this->redact($item);
        }
        return $result;
    }
}
