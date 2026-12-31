<?php

namespace Tests\Unit;

use App\Services\TuitionCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TuitionCalculatorTest extends TestCase
{
    public static function tuitionCases(): array
    {
        return [
            'ordinary tuition' => [4, 0, 1_800_000, 0, 1_800_000],
            'ordinary tuition with credit balance' => [4, 100_000, 1_800_000, 100_000, 1_700_000],
            'odd credit balance' => [3, 123_456, 1_350_000, 123_456, 1_226_544],
            'credit balance equals base tuition' => [4, 1_800_000, 1_800_000, 1_800_000, 0],
            'credit balance exceeds base tuition' => [2, 1_200_000, 900_000, 1_200_000, 0],
            'zero credits and zero balance' => [0, 0, 0, 0, 0],
            'zero credits with positive balance' => [0, 50_000, 0, 50_000, 0],
            'negative credits treated as zero' => [-5, 0, 0, 0, 0],
            'negative credit balance treated as zero' => [3, -200_000, 1_350_000, 0, 1_350_000],
            'both negative treated as zero' => [-2, -500_000, 0, 0, 0],
        ];
    }

    #[DataProvider('tuitionCases')]
    public function test_it_matches_sample_cases(
        int $credits,
        int $creditBalance,
        int $expectedBase,
        int $expectedBalance,
        int $expectedTotal,
    ): void {
        $result = (new TuitionCalculator)->calculate($credits, $creditBalance);

        $this->assertSame($expectedBase, $result['base']);
        $this->assertSame($expectedBalance, $result['creditBalance']);
        $this->assertSame($expectedTotal, $result['total']);
    }

    public function test_default_credit_balance_is_zero(): void
    {
        $result = (new TuitionCalculator)->calculate(2);

        $this->assertSame(900_000, $result['base']);
        $this->assertSame(0, $result['creditBalance']);
        $this->assertSame(900_000, $result['total']);
    }
}