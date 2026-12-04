<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

trait GeneratesUniqueSlug
{
    private bool $generatedSlug = false;

    protected function generateSlug(string $fallback): void
    {
        $attributes = $this->getAttributes();
        $base = Str::slug((string) ($attributes['name_en'] ?? ''))
            ?: Str::slug((string) ($attributes['name'] ?? ''))
            ?: $fallback;
        $this->slug = substr($base, 0, 170).'-'.strtolower(Str::random(16));
        $this->generatedSlug = true;
    }

    protected function performInsert(Builder $query)
    {
        for ($attempt = 0; ; $attempt++) {
            try {
                $result = parent::performInsert($query);
                $this->generatedSlug = false;
                return $result;
            } catch (UniqueConstraintViolationException $exception) {
                if (! $this->generatedSlug || $attempt >= 2 || ! static::where('slug', $this->slug)->exists()) {
                    $this->generatedSlug = false;
                    throw $exception;
                }
                $this->generateSlug($this->slugFallback());
            }
        }
    }

    protected function performUpdate(Builder $query)
    {
        for ($attempt = 0; ; $attempt++) {
            try {
                $result = parent::performUpdate($query);
                $this->generatedSlug = false;
                return $result;
            } catch (UniqueConstraintViolationException $exception) {
                if (! $this->generatedSlug || $attempt >= 2 || ! static::where('slug', $this->slug)->whereKeyNot($this->getKey())->exists()) {
                    $this->generatedSlug = false;
                    throw $exception;
                }
                $this->generateSlug($this->slugFallback());
            }
        }
    }

    abstract protected function slugFallback(): string;
}
