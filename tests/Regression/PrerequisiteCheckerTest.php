<?php

namespace Tests\Regression;

use App\Services\PrerequisiteChecker;
use PHPUnit\Framework\TestCase;

class PrerequisiteCheckerTest extends TestCase
{
    public function test_TC_PR_01_khong_co_mon_tien_quyet(): void
    {
        $checker = new PrerequisiteChecker();

        // Không yêu cầu môn tiên quyết -> mảng thiếu rỗng và thỏa mãn (true)
        $missing = $checker->missingCourseIds([], [1, 2]);
        $satisfied = $checker->isSatisfied([], [1, 2]);

        $this->assertSame([], $missing);
        $this->assertTrue($satisfied);
    }

    public function test_TC_PR_02_da_dat_du_mon_tien_quyet(): void
    {
        $checker = new PrerequisiteChecker();

        // Yêu cầu [1, 2], sinh viên đã qua [1, 2, 3] -> đủ điều kiện
        $missing = $checker->missingCourseIds([1, 2], [1, 2, 3]);
        $satisfied = $checker->isSatisfied([1, 2], [1, 2, 3]);

        $this->assertSame([], $missing);
        $this->assertTrue($satisfied);
    }

    public function test_TC_PR_03_con_thieu_mon_tien_quyet(): void
    {
        $checker = new PrerequisiteChecker();

        // Yêu cầu [1, 2, 3], mới qua [1] -> thiếu đúng 2 môn là 2 và 3
        $missing = $checker->missingCourseIds([1, 2, 3], [1]);
        $satisfied = $checker->isSatisfied([1, 2, 3], [1]);

        $this->assertCount(2, $missing);
        $this->assertContains(2, $missing);
        $this->assertContains(3, $missing);
        $this->assertFalse($satisfied);
    }

    public function test_TC_PR_04_trung_ma_hoc_phan_chi_tinh_mot_lan(): void
    {
        $checker = new PrerequisiteChecker();

        // Mã môn bị lặp lại [1, 2, 2, 3, 3] nhưng kết quả thiếu chỉ được tính mỗi mã 1 lần (2 phần tử: 2 và 3)
        $missing = $checker->missingCourseIds([1, 2, 2, 3, 3], [1, 1]);
        $satisfied = $checker->isSatisfied([1, 2, 2, 3, 3], [1, 1]);

        $this->assertCount(2, $missing);
        $this->assertContains(2, $missing);
        $this->assertContains(3, $missing);
        $this->assertFalse($satisfied);
    }
}