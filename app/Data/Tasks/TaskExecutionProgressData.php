<?php

namespace App\Data\Tasks;

final readonly class TaskExecutionProgressData
{
    /**
     * @param  array<string, string>|null  $measurements
     */
    public function __construct(
        public ?string $occurrenceId,
        public bool $hasMeasurements,
        public ?array $measurements,
        public bool $hasNotes,
        public ?string $notes,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $hasMeasurements = array_key_exists('measurements', $data);
        $measurements = null;
        if ($hasMeasurements) {
            $measurements = self::normalizeMeasurements(
                is_array($data['measurements']) ? $data['measurements'] : []
            );
        }

        $hasNotes = array_key_exists('notes', $data);
        $notes = null;
        if ($hasNotes && $data['notes'] !== null) {
            $notes = (string) $data['notes'];
            if (trim($notes) === '') {
                $notes = null;
            }
        }

        $occurrenceId = $data['occurrence_id'] ?? null;

        return new self(
            occurrenceId: is_string($occurrenceId) && $occurrenceId !== '' ? $occurrenceId : null,
            hasMeasurements: $hasMeasurements,
            measurements: $measurements,
            hasNotes: $hasNotes,
            notes: $notes,
        );
    }

    /**
     * @param  array<int|string, mixed>  $measurements
     * @return array<string, string>
     */
    private static function normalizeMeasurements(array $measurements): array
    {
        $normalized = [];

        if (array_is_list($measurements)) {
            foreach ($measurements as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $label = trim((string) ($row['label'] ?? ''));
                $value = trim((string) ($row['value'] ?? ''));
                if ($label !== '' && $value !== '') {
                    $normalized[$label] = $value;
                }
            }

            return $normalized;
        }

        foreach ($measurements as $label => $value) {
            $key = trim((string) $label);
            if ($key === '' || $value === null) {
                continue;
            }
            $text = trim((string) $value);
            if ($text !== '') {
                $normalized[$key] = $text;
            }
        }

        return $normalized;
    }
}
