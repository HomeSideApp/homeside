<?php

namespace App\Actions\Economy;

use App\Models\Category;
use App\Models\EconomicImport;
use Illuminate\Support\Str;

/**
 * Suggests a category for an economic import by matching its extracted text.
 */
final class SuggestCategoryForImport
{
    /**
     * Match the extracted place and item names against category names and slugs.
     *
     * @param  EconomicImport  $import  The import whose extracted payload is inspected.
     * @return string|null The best matching category identifier, or null when nothing matches.
     */
    public function execute(EconomicImport $import): ?string
    {
        $payload = $import->extracted_payload ?? [];

        if (is_array($import->review_payload)) {
            $payload = array_merge($payload, array_filter($import->review_payload));
        }

        $parts = [];

        if (is_string($payload['place'] ?? null)) {
            $parts[] = $payload['place'];
        }

        foreach (is_array($payload['items'] ?? null) ? $payload['items'] : [] as $item) {
            if (is_array($item) && is_string($item['name'] ?? null)) {
                $parts[] = $item['name'];
            }
        }

        $haystack = $this->normalize(implode(' ', $parts));

        if ($haystack === '') {
            return null;
        }

        $bestId = null;
        $bestLength = 0;

        foreach (Category::query()->orderBy('sort_order')->orderBy('name')->get() as $category) {
            $candidates = [
                $category->localized('name'),
                $category->name,
                $category->slug,
                str_replace(['-', '_'], ' ', $category->slug),
            ];

            foreach ($candidates as $candidate) {
                $needle = $this->normalize((string) $candidate);

                if (mb_strlen($needle) < 2) {
                    continue;
                }

                if (str_contains($haystack, $needle) && mb_strlen($needle) > $bestLength) {
                    $bestId = $category->id;
                    $bestLength = mb_strlen($needle);
                }
            }
        }

        return $bestId;
    }

    /**
     * Normalize text for case- and accent-insensitive substring matching.
     *
     * @param  string  $value  The raw text to normalize.
     * @return string The lowercase ASCII text with collapsed whitespace.
     */
    private function normalize(string $value): string
    {
        $ascii = Str::lower(Str::ascii($value));

        return trim((string) preg_replace('/\s+/', ' ', $ascii));
    }
}
