<?php

namespace Tests\Regression;

use App\Services\InstallmentCalculator;
use App\Services\InvoiceQuotationService;
use App\Services\TuitionCalculator;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InvoiceQuotationServiceTest extends TestCase
{
    private function makeService(): InvoiceQuotationService
    {
        return new InvoiceQuotationService(
            new TuitionCalculator(),
            new InstallmentCalculator(),
        );
    }

    public static function quotationCases(): array
    {
        return [
            'mac dinh 1 dot khong so du' => [
                4, 0, 1,
                1800000, 0, 1800000, [1800000],
            ],
            'co so du va chia het 3 dot' => [
                6, 300000, 3,
                2700000, 300000, 2400000, [800000, 800000, 800000],
            ],
            'so du le chia du 1 dong' => [
                3, 123455, 3,
                1350000, 123455, 1226545, [408849, 408848, 408848],
            ],
            'so du le chia du 2 dong' => [
                1, 4, 3,
                450000, 4, 449996, [149999, 149999, 149998],
            ],
            'so du lon hon hoc phi tong bang 0' => [
                2, 1000000, 2,
                900000, 1000000, 0, [0, 0],
            ],
            'tin chi va so du am quy ve 0' => [
                -3, -50000, 2,
                0, 0, 0, [0, 0],
            ],
            'chia toi da 12 dot' => [
                1, 0, 12,
                450000, 0, 450000,
                [37500, 37500, 37500, 37500, 37500, 37500, 37500, 37500, 37500, 37500, 37500, 37500],
            ],
        ];
    }

    #[DataProvider('quotationCases')]
    public function test_bao_gia_hoc_phi_tich_hop(
        int $credits,
        int $creditBalance,
        int $installments,
        int $expectedBase,
        int $expectedBalance,
        int $expectedTotal,
        array $expectedInstallments,
    ): void {
        $result = $this->makeService()->quote($credits, $creditBalance, $installments);

        $this->assertSame($expectedBase, $result['base']);
        $this->assertSame($expectedBalance, $result['creditBalance']);
        $this->assertSame($expectedTotal, $result['total']);
        $this->assertSame($expectedInstallments, $result['installments']);
        $this->assertSame($result['total'], array_sum($result['installments']));
    }

    public function test_tham_so_mac_dinh(): void
    {
        $result = $this->makeService()->quote(4);

        $this->assertSame(1800000, $result['base']);
        $this->assertSame(0, $result['creditBalance']);
        $this->assertSame(1800000, $result['total']);
        $this->assertSame([1800000], $result['installments']);
    }

    public function test_so_dot_bang_0_nem_ngoai_le(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeService()->quote(5, 0, 0);
    }

    public function test_so_dot_khong_hop_le_nem_ngoai_le(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->makeService()->quote(5, 0, 13);
    }
}