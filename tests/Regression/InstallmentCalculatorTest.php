<?php

namespace Tests\Unit;

use App\Services\InstallmentCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InstallmentCalculatorTest extends TestCase
{
    public static function installmentCases(): array
    {
        return [
            'single installment' => [1_800_000, 1, [1_800_000]],
            'even division' => [1_200_000, 3, [400_000, 400_000, 400_000]],
            'remainder of 1 goes to first installment' => [1_000_000, 3, [333_334, 333_333, 333_333]],
            'remainder of 2 goes to first two installments' => [1_000_001, 3, [333_334, 333_334, 333_333]],
            'zero total single installment' => [0, 1, [0]],
            'zero total multiple installments' => [0, 4, [0, 0, 0, 0]],
            'max 12 installments with remainder' => [14, 12, [2, 2, 1, 1, 1, 1, 1, 1, 1, 1, 1, 1]],
        ];
    }

    #[DataProvider('installmentCases')]
    public function test_it_splits_the_total_exactly(int $total, int $parts, array $expected): void
    {
        $result = (new InstallmentCalculator)->split($total, $parts);

        $this->assertCount($parts, $result);
        $this->assertSame($expected, $result);
        $this->assertSame($total, array_sum($result));
    }

    public static function invalidInstallmentCases(): array
    {
        return [
            'negative total amount' => [-1, 3],
            'zero installments' => [1_000_000, 0],
            'negative installments' => [1_000_000, -2],
            'more than 12 installments' => [1_000_000, 13],
        ];
    }

    #[DataProvider('invalidInstallmentCases')]
    public function test_it_rejects_invalid_inputs(int $total, int $parts): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new InstallmentCalculator)->split($total, $parts);
    }
}