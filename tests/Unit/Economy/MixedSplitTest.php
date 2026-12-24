<?php

namespace Tests\Unit\Economy;

use App\Actions\Economy\CalculateTransactionShares;
use App\Data\Economy\EconomicTransactionParticipantData;
use App\Enums\SplitType;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Verifies the mixed (fixed + variable remainder) participant split.
 */
final class MixedSplitTest extends TestCase
{
    private CalculateTransactionShares $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->action = new CalculateTransactionShares;
    }

    /**
     * Build a mixed-split participant row.
     */
    private function participant(?string $memberId, int $amountMinor = 0, bool $variable = false, int $shareCount = 1, ?string $displayName = null): EconomicTransactionParticipantData
    {
        return new EconomicTransactionParticipantData(
            household_member_id: $memberId,
            split_type: SplitType::Mixed,
            amount_minor: $amountMinor,
            percentage: null,
            display_name: $displayName,
            share_count: $shareCount,
            is_variable: $variable,
        );
    }

    public function test_mixed_split_keeps_fixed_rows_and_splits_the_remainder(): void
    {
        $result = $this->action->execute(10000, [
            $this->participant('m1', 3000, false),
            $this->participant('m2', 0, true),
            $this->participant('m3', 0, true),
        ]);

        $this->assertSame([3000, 3500, 3500], array_column($result, 'amount_minor'));
        $this->assertSame([false, true, true], array_column($result, 'is_variable'));
        $this->assertSame(10000, array_sum(array_column($result, 'amount_minor')));
    }

    public function test_mixed_split_distributes_remainder_cents_and_honours_share_count(): void
    {
        $result = $this->action->execute(10001, [
            $this->participant('m1', 1000, false),
            $this->participant('m2', 0, true, 1),
            $this->participant(null, 0, true, 2, 'Ana'),
        ]);

        // Remainder is 9001 over 3 heads: 3000 base + 1 cent for the first head.
        $this->assertSame([1000, 3001, 6000], array_column($result, 'amount_minor'));
        $this->assertSame(10001, array_sum(array_column($result, 'amount_minor')));
        $this->assertSame(SplitType::Mixed, $result[2]['split_type']);
    }

    public function test_mixed_split_requires_at_least_one_variable_participant(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('app.validation.mixed_requires_variable'));

        $this->action->execute(1000, [
            $this->participant('m1', 400, false),
            $this->participant('m2', 600, false),
        ]);
    }

    public function test_mixed_split_rejects_fixed_amounts_over_the_total(): void
    {
        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage(__('app.validation.mixed_fixed_exceeds_total'));

        $this->action->execute(1000, [
            $this->participant('m1', 600, false),
            $this->participant('m2', 600, false),
            $this->participant('m3', 0, true),
        ]);
    }

    public function test_mixed_split_allows_a_variable_participant_to_take_the_full_amount(): void
    {
        $result = $this->action->execute(500, [
            $this->participant('m1', 0, false),
            $this->participant('m2', 0, true),
        ]);

        $this->assertSame([0, 500], array_column($result, 'amount_minor'));
    }
}
