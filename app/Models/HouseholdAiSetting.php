<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Per-household AI configuration policy.
 *
 * Missing rows mean "inherit the installation": AI providers/prompts are not
 * household-scoped (use_own_ai = false) and cloud ticket analysis is allowed
 * (allow_cloud_tickets = true).
 *
 * @property string $id
 * @property string $household_id
 * @property bool $use_own_ai
 * @property bool $allow_cloud_tickets
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class HouseholdAiSetting extends Model
{
    use HasUuids;

    protected $fillable = [
        'household_id',
        'use_own_ai',
        'allow_cloud_tickets',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'use_own_ai' => 'boolean',
            'allow_cloud_tickets' => 'boolean',
        ];
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }
}
