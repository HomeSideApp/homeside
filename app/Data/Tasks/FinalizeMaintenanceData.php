<?php

namespace App\Data\Tasks;

use App\Enums\Tasks\TaskDocumentKind;
use App\Enums\Tasks\TaskResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;

final readonly class FinalizeMaintenanceData
{
    /**
     * @param  array<string, mixed>|null  $measurements
     * @param  list<TaskConsumedMaterialData>  $materials
     * @param  list<TaskDocumentData>  $documents
     */
    public function __construct(
        public ?string $occurrenceId,
        public Carbon $completedAt,
        public ?string $completedByMemberId,
        public ?int $realDurationMinutes,
        public TaskResult $result,
        public ?string $finalEquipmentStatus,
        public ?array $measurements,
        public ?string $notes,
        public ?int $realCostMinor,
        public ?string $currency,
        public ?string $paidByMemberId,
        public ?TaskEconomyLinkData $economyLink,
        public array $materials,
        public array $documents,
        public bool $createFollowUp,
        public ?Carbon $followUpDueDate,
        public ?string $followUpTitle,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $materials = [];
        foreach ((array) ($data['materials'] ?? []) as $material) {
            if (is_array($material)) {
                $materials[] = TaskConsumedMaterialData::fromArray($material);
            }
        }

        $documents = [];
        $documentMeta = is_array($data['document_meta'] ?? null) ? $data['document_meta'] : [];
        foreach ((array) ($data['documents'] ?? []) as $index => $document) {
            if ($document instanceof UploadedFile) {
                $meta = is_array($documentMeta[$index] ?? null) ? $documentMeta[$index] : [];
                $documents[] = TaskDocumentData::upload(
                    $document,
                    isset($meta['kind']) && is_string($meta['kind']) && $meta['kind'] !== ''
                        ? TaskDocumentKind::from($meta['kind'])
                        : TaskDocumentKind::Other,
                    isset($meta['title']) ? (string) $meta['title'] : null,
                );
            } elseif (is_array($document)) {
                $parsed = TaskDocumentData::fromArray($document);
                if ($parsed !== null) {
                    $documents[] = $parsed;
                }
            }
        }
        foreach ((array) ($data['linked_documents'] ?? []) as $linked) {
            if (is_array($linked)) {
                $parsed = TaskDocumentData::fromArray($linked);
                if ($parsed !== null) {
                    $documents[] = $parsed;
                }
            }
        }

        $measurements = $data['measurements'] ?? null;
        $measurements = is_array($measurements) ? $measurements : null;

        $economyLink = TaskEconomyLinkData::fromArray([
            'economic_transaction_id' => $data['economic_transaction_id'] ?? null,
            'new_expense' => $data['new_expense'] ?? null,
        ]);

        return new self(
            occurrenceId: isset($data['occurrence_id']) ? (string) $data['occurrence_id'] : null,
            completedAt: isset($data['completed_at']) ? Carbon::parse((string) $data['completed_at']) : Carbon::now(),
            completedByMemberId: isset($data['completed_by_member_id']) ? (string) $data['completed_by_member_id'] : null,
            realDurationMinutes: isset($data['real_duration_minutes']) ? (int) $data['real_duration_minutes'] : null,
            result: isset($data['result']) && is_string($data['result']) && $data['result'] !== ''
                ? TaskResult::from($data['result'])
                : TaskResult::Correct,
            finalEquipmentStatus: isset($data['final_equipment_status']) ? (string) $data['final_equipment_status'] : null,
            measurements: $measurements,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
            realCostMinor: isset($data['real_cost_minor']) ? (int) $data['real_cost_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            paidByMemberId: isset($data['paid_by_member_id']) ? (string) $data['paid_by_member_id'] : null,
            economyLink: $economyLink,
            materials: $materials,
            documents: $documents,
            createFollowUp: (bool) ($data['create_follow_up'] ?? false),
            followUpDueDate: isset($data['follow_up_due_date']) ? Carbon::parse((string) $data['follow_up_due_date'])->startOfDay() : null,
            followUpTitle: isset($data['follow_up_title']) ? (string) $data['follow_up_title'] : null,
        );
    }
}
