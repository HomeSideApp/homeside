<?php

namespace App\Http\Requests\Inventory\Concerns;

trait NormalizesLocationTags
{
    protected function prepareForValidation(): void
    {
        $tags = $this->input('tags');
        if (! is_array($tags)) {
            return;
        }

        $normalized = [];
        foreach ($tags as $tag) {
            if ($tag === null) {
                continue;
            }
            if (is_string($tag)) {
                $trimmed = trim($tag);
                if ($trimmed !== '' && ! in_array($trimmed, $normalized, true)) {
                    $normalized[] = $trimmed;
                }

                continue;
            }

            $normalized[] = $tag;
        }

        $this->merge(['tags' => $normalized]);
    }
}
