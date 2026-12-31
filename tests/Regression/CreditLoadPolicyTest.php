<?php

namespace Tests\Regression;

use App\Services\CreditLoadPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CreditLoadPolicyTest extends TestCase
{
    // Danh sách các bộ dữ liệu test (dùng DataProvider để chạy lặp lại cho gọn)
    // Thứ tự mỗi dòng: [tín chỉ hiện tại, tín chỉ muốn thêm, được phép?, mã lỗi, tổng tín chỉ]
    public static function creditCases(): array
    {
        return [
            'TC_CL_01 hop le duoi bien'    => [12, 3, true, null, 15],
            'TC_CL_02 hop le dung bien 30' => [25, 5, true, null, 30],
            'TC_CL_03 current bang 0'      => [0, 3, true, null, 3],
            'TC_CL_04 vuot bien 31'        => [28, 3, false, 'REG_CREDIT_LIMIT', 31],
            'TC_CL_05 current am'          => [-1, 3, false, 'REG_CREDIT_INPUT', 2],
            'TC_CL_06 requested bang 0'    => [10, 0, false, 'REG_CREDIT_INPUT', 10],
            'TC_CL_07 requested am'        => [10, -2, false, 'REG_CREDIT_INPUT', 8],
        ];
    }

    #[DataProvider('creditCases')]
    public function test_kiem_tra_gioi_han_tin_chi(
        int $current,
        int $requested,
        bool $expectedAllowed,
        ?string $expectedCode,
        int $expectedTotal
    ): void {
        // Bước 1: Khởi tạo class cần kiểm thử
        $policy = new CreditLoadPolicy();

        // Bước 2: Gọi hàm evaluate với dữ liệu từ creditCases()
        $result = $policy->evaluate($current, $requested);

        // Bước 3: So sánh kết quả thực tế với kết quả mong đợi (đúng cả giá trị và kiểu dữ liệu)
        $this->assertSame($expectedAllowed, $result['allowed']);
        $this->assertSame($expectedCode, $result['code']);
        $this->assertSame($expectedTotal, $result['total_credits']);
    }
}