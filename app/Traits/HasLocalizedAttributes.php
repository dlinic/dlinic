<?php

declare(strict_types=1);

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * Resolves nullable English sibling columns with a graceful Arabic fallback.
 *
 * Models opt in by declaring a `$localizable` array of base attribute names
 * and adding the generated `*_en` columns to their `$fillable` list.
 */
trait HasLocalizedAttributes
{
    /**
     * Base attributes that have a nullable `*_en` sibling column.
     *
     * @return array<int, string>
     */
    public function localizableAttributes(): array
    {
        $attributes = $this->localizable ?? [];

        return array_values(array_filter(
            is_array($attributes) ? $attributes : [],
            static fn ($attribute): bool => is_string($attribute) && $attribute !== ''
        ));
    }

    /**
     * Resolve a localizable attribute for the requested locale.
     */
    public function localized(string $attribute, ?string $locale = null, mixed $fallback = null): mixed
    {
        $locale = $this->normalizeLocale($locale);
        $baseValue = $this->getAttribute($attribute);

        if ($locale !== 'en') {
            return $this->normalizeFallback($baseValue, $fallback);
        }

        $englishValue = $this->getAttribute("{$attribute}_en");

        if (is_string($englishValue)) {
            $trimmed = trim($englishValue);
            if ($trimmed !== '') {
                return $trimmed;
            }
        } elseif (is_array($englishValue) && $englishValue !== []) {
            return $englishValue;
        } elseif ($englishValue !== null && ! is_string($englishValue) && ! is_array($englishValue)) {
            return $englishValue;
        }

        return $this->normalizeFallback($baseValue, $fallback);
    }

    /**
     * Return both language variants for management/edit forms.
     *
     * @return array{ar: mixed, en: mixed}
     */
    public function localizeForEdit(string $attribute): array
    {
        return [
            'ar' => $this->getAttribute($attribute),
            'en' => $this->getAttribute("{$attribute}_en"),
        ];
    }

    /**
     * Expand an explicit select column list with the matching `*_en` columns.
     *
     * @param  array<int, string>  $columns
     * @return array<int, string>
     */
    public function localizedColumns(array $columns): array
    {
        $localizable = array_fill_keys($this->localizableAttributes(), true);
        $expanded = [];

        foreach ($columns as $column) {
            if (! is_string($column) || $column === '') {
                continue;
            }

            $expanded[$column] = true;

            if ($column === '*' || $localizable === []) {
                continue;
            }

            [$prefix, $base] = $this->splitColumnName($column);

            if (isset($localizable[$base])) {
                $expanded[$prefix.$base.'_en'] = true;
            }
        }

        return array_keys($expanded);
    }

    /**
     * Select an explicit column list while preserving `*_en` localization data.
     *
     * @param  array<int, string>  $columns
     */
    public function scopeSelectLocalized(Builder $query, array $columns = []): Builder
    {
        if ($columns === []) {
            return $query;
        }

        return $query->select($this->localizedColumns($columns));
    }

    /**
     * Search Arabic and English columns in a single case-insensitive filter.
     *
     * @param  array<int, string>  $columns
     */
    public function scopeSearchLocalized(Builder $query, string $term, array $columns = []): Builder
    {
        $term = trim($term);

        if ($term === '') {
            return $query;
        }

        $columns = $columns === [] ? $this->localizableAttributes() : $columns;
        $columns = array_values(array_filter($columns, static fn ($column): bool => is_string($column) && $column !== ''));

        if ($columns === []) {
            return $query;
        }

        $pattern = "%{$term}%";

        return $query->where(function (Builder $nested) use ($columns, $pattern): void {
            foreach ($columns as $index => $column) {
                [$prefix, $base] = $this->splitColumnName($column);
                $englishColumn = $prefix.$base.'_en';

                if ($index === 0) {
                    $nested->where($column, 'like', $pattern)
                        ->orWhere($englishColumn, 'like', $pattern);

                    continue;
                }

                $nested->orWhere($column, 'like', $pattern)
                    ->orWhere($englishColumn, 'like', $pattern);
            }
        });
    }

    /**
     * @return array{0: string, 1: string} Prefix (including dot) and bare column name.
     */
    private function splitColumnName(string $column): array
    {
        if (! str_contains($column, '.')) {
            return ['', $column];
        }

        [$prefix, $base] = explode('.', $column, 2);

        return [$prefix.'.', $base];
    }

    private function normalizeLocale(?string $locale): string
    {
        $locale = $locale ?? app()->getLocale();
        $locale = strtolower(str_replace('_', '-', trim((string) $locale)));

        return explode('-', $locale)[0] ?: 'ar';
    }

    private function normalizeFallback(mixed $baseValue, mixed $fallback): mixed
    {
        if (is_string($baseValue)) {
            $trimmed = trim($baseValue);

            return $trimmed === '' ? $fallback : $baseValue;
        }

        return $baseValue ?? $fallback;
    }
}
