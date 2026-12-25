<?php

namespace App\Data\Inventory;

use App\Enums\Inventory\InventoryAcquisitionMethod;
use App\Enums\Inventory\InventoryConditionAtAcquisition;
use App\Enums\Inventory\InventoryItemCondition;
use App\Enums\Inventory\InventoryOwnerType;
use App\Enums\Inventory\InventoryUnit;
use Illuminate\Support\Carbon;

final readonly class InventoryItemData
{
    /**
     * @param  list<string>  $tags
     * @param  list<array{label: string, value: string|null}>  $specs
     */
    public function __construct(
        public ?string $categoryId,
        public string $name,
        public ?string $description,
        public ?string $barcode,
        public ?float $quantity,
        public InventoryUnit $unit,
        public InventoryItemCondition $condition,
        public InventoryOwnerType $ownerType,
        public ?string $ownerMemberId,
        public array $tags,
        public ?string $manufacturer,
        public ?string $model,
        public ?string $serialNumber,
        public ?string $manufacturerRef,
        public ?Carbon $manufacturedAt,
        public ?string $manufacturerUrl,
        public array $specs,
        public ?Carbon $acquiredAt,
        public ?int $purchasePriceMinor,
        public ?string $currency,
        public ?string $supplier,
        public ?InventoryAcquisitionMethod $acquisitionMethod,
        public ?InventoryConditionAtAcquisition $conditionAtAcquisition,
        public ?string $economicTransactionId,
        public ?Carbon $installedAt,
        public ?Carbon $commissionedAt,
        public ?string $installerName,
        public ?int $installationCostMinor,
        public ?string $installationEconomicTransactionId,
        public ?string $notes,
        public ?Carbon $lastReviewedAt,
        public ?string $locationId,
        public ?InventoryEconomyLinkData $acquisitionLink,
        public ?InventoryEconomyLinkData $installationLink,
        public bool $clearAcquisitionLink = false,
        public bool $clearInstallationLink = false,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        $tags = [];
        foreach ($data['tags'] ?? [] as $tag) {
            if (is_string($tag) && trim($tag) !== '') {
                $tags[] = trim($tag);
            }
        }

        $specs = [];
        foreach ($data['specs'] ?? [] as $key => $spec) {
            if (is_array($spec)) {
                $label = $spec['label'] ?? null;
                if ($label === null || trim((string) $label) === '') {
                    continue;
                }
                $value = $spec['value'] ?? null;
                $specs[] = [
                    'label' => trim((string) $label),
                    'value' => $value === null ? null : (string) $value,
                ];
            } elseif (is_string($key)) {
                $specs[] = ['label' => $key, 'value' => (string) $spec];
            }
        }

        $quantityProvided = array_key_exists('quantity', $data) && $data['quantity'] !== null && $data['quantity'] !== '';

        $acquisitionLink = InventoryEconomyLinkData::fromArray([
            'economic_transaction_id' => $data['economic_transaction_id'] ?? null,
            'new_expense' => $data['new_expense'] ?? null,
        ]);
        $installationLink = InventoryEconomyLinkData::fromArray([
            'economic_transaction_id' => $data['installation_economic_transaction_id'] ?? null,
            'new_expense' => $data['installation_new_expense'] ?? null,
        ]);

        return new self(
            categoryId: isset($data['category_id']) ? (string) $data['category_id'] : null,
            name: trim((string) $data['name']),
            description: isset($data['description']) ? (string) $data['description'] : null,
            barcode: isset($data['barcode']) ? (string) $data['barcode'] : null,
            quantity: $quantityProvided ? (float) $data['quantity'] : null,
            unit: isset($data['unit']) ? InventoryUnit::from((string) $data['unit']) : InventoryUnit::Unit,
            condition: isset($data['condition']) ? InventoryItemCondition::from((string) $data['condition']) : InventoryItemCondition::Good,
            ownerType: isset($data['owner_type']) ? InventoryOwnerType::from((string) $data['owner_type']) : InventoryOwnerType::Household,
            ownerMemberId: isset($data['owner_member_id']) ? (string) $data['owner_member_id'] : null,
            tags: array_values(array_unique($tags)),
            manufacturer: isset($data['manufacturer']) ? (string) $data['manufacturer'] : null,
            model: isset($data['model']) ? (string) $data['model'] : null,
            serialNumber: isset($data['serial_number']) ? (string) $data['serial_number'] : null,
            manufacturerRef: isset($data['manufacturer_ref']) ? (string) $data['manufacturer_ref'] : null,
            manufacturedAt: isset($data['manufactured_at']) ? Carbon::parse($data['manufactured_at']) : null,
            manufacturerUrl: isset($data['manufacturer_url']) ? (string) $data['manufacturer_url'] : null,
            specs: $specs,
            acquiredAt: isset($data['acquired_at']) ? Carbon::parse($data['acquired_at']) : null,
            purchasePriceMinor: isset($data['purchase_price_minor']) ? (int) $data['purchase_price_minor'] : null,
            currency: isset($data['currency']) ? strtoupper((string) $data['currency']) : null,
            supplier: isset($data['supplier']) ? (string) $data['supplier'] : null,
            acquisitionMethod: isset($data['acquisition_method']) ? InventoryAcquisitionMethod::from((string) $data['acquisition_method']) : null,
            conditionAtAcquisition: isset($data['condition_at_acquisition']) ? InventoryConditionAtAcquisition::from((string) $data['condition_at_acquisition']) : null,
            economicTransactionId: isset($data['economic_transaction_id']) ? (string) $data['economic_transaction_id'] : null,
            installedAt: isset($data['installed_at']) ? Carbon::parse($data['installed_at']) : null,
            commissionedAt: isset($data['commissioned_at']) ? Carbon::parse($data['commissioned_at']) : null,
            installerName: isset($data['installer_name']) ? (string) $data['installer_name'] : null,
            installationCostMinor: isset($data['installation_cost_minor']) ? (int) $data['installation_cost_minor'] : null,
            installationEconomicTransactionId: isset($data['installation_economic_transaction_id']) ? (string) $data['installation_economic_transaction_id'] : null,
            notes: isset($data['notes']) ? (string) $data['notes'] : null,
            lastReviewedAt: isset($data['last_reviewed_at']) ? Carbon::parse($data['last_reviewed_at']) : null,
            locationId: isset($data['location_id']) ? (string) $data['location_id'] : null,
            acquisitionLink: $acquisitionLink,
            installationLink: $installationLink,
            clearAcquisitionLink: array_key_exists('economic_transaction_id', $data)
                && blank($data['economic_transaction_id'])
                && blank($data['new_expense'] ?? null),
            clearInstallationLink: array_key_exists('installation_economic_transaction_id', $data)
                && blank($data['installation_economic_transaction_id'])
                && blank($data['installation_new_expense'] ?? null),
        );
    }
}
