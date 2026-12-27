<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryDocumentKind;
use Illuminate\Http\UploadedFile;

final readonly class InventoryItemDetailsData
{
    /**
     * @param  list<InventoryWarrantyData>  $warranties
     * @param  list<InventoryMaintenanceTaskData>  $maintenanceTasks
     * @param  list<CreateInventoryRelationData>  $relations
     * @param  list<LinkInventoryDocumentData>  $linkedDocuments
     * @param  list<UploadedFile>  $photos
     * @param  list<array{file: UploadedFile, kind: InventoryDocumentKind, title: string|null}>  $documents
     */
    public function __construct(
        public array $warranties = [],
        public array $maintenanceTasks = [],
        public ?InventoryRestockRuleData $restockRule = null,
        public array $relations = [],
        public array $linkedDocuments = [],
        public array $photos = [],
        public array $documents = [],
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $warranties = [];
        foreach ((array) ($data['warranties'] ?? []) as $warranty) {
            if (is_array($warranty)) {
                $warranties[] = InventoryWarrantyData::fromArray($warranty);
            }
        }

        $maintenanceTasks = [];
        foreach ((array) ($data['maintenance_tasks'] ?? []) as $task) {
            if (is_array($task)) {
                $maintenanceTasks[] = InventoryMaintenanceTaskData::fromArray($task);
            }
        }

        $restockRule = null;
        if (isset($data['restock_rule'])
            && is_array($data['restock_rule'])
            && array_key_exists('min_quantity', $data['restock_rule'])
            && $data['restock_rule']['min_quantity'] !== null
            && $data['restock_rule']['min_quantity'] !== '') {
            $restockRule = InventoryRestockRuleData::fromArray($data['restock_rule']);
        }

        $relations = [];
        foreach ((array) ($data['relations'] ?? []) as $relation) {
            if (is_array($relation)) {
                $relations[] = CreateInventoryRelationData::fromArray($relation);
            }
        }

        $linkedDocuments = [];
        foreach ((array) ($data['linked_documents'] ?? []) as $linkedDocument) {
            if (is_array($linkedDocument)) {
                $linkedDocuments[] = LinkInventoryDocumentData::fromArray($linkedDocument);
            }
        }

        $photos = [];
        foreach ((array) ($data['photos'] ?? []) as $photo) {
            if ($photo instanceof UploadedFile) {
                $photos[] = $photo;
            }
        }

        $documents = [];
        $documentMeta = is_array($data['document_meta'] ?? null) ? $data['document_meta'] : [];
        foreach ((array) ($data['documents'] ?? []) as $index => $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }
            $meta = is_array($documentMeta[$index] ?? null) ? $documentMeta[$index] : [];
            $kindValue = $meta['kind'] ?? null;
            $kind = is_string($kindValue) && $kindValue !== ''
                ? InventoryDocumentKind::from($kindValue)
                : InventoryDocumentKind::Other;
            $titleValue = $meta['title'] ?? null;
            $title = is_string($titleValue) && trim($titleValue) !== '' ? trim($titleValue) : null;
            $documents[] = [
                'file' => $file,
                'kind' => $kind,
                'title' => $title,
            ];
        }

        return new self(
            warranties: $warranties,
            maintenanceTasks: $maintenanceTasks,
            restockRule: $restockRule,
            relations: $relations,
            linkedDocuments: $linkedDocuments,
            photos: $photos,
            documents: $documents,
        );
    }

    public function isEmpty(): bool
    {
        return $this->warranties === []
            && $this->maintenanceTasks === []
            && $this->restockRule === null
            && $this->relations === []
            && $this->linkedDocuments === []
            && $this->photos === []
            && $this->documents === [];
    }
}
