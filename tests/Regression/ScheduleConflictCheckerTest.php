<?php

namespace Tests\Regression;

use App\Services\ScheduleConflictChecker;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ScheduleConflictCheckerTest extends TestCase
{
    public function test_TC_SC_01_danh_sach_rong_khong_trung(): void
    {
        $checker = new ScheduleConflictChecker();
        $candidate = ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'];

        // Chưa đăng ký môn nào -> chắc chắn không trùng (false)
        $result = $checker->hasConflict([], $candidate);
        $this->assertFalse($result);
    }

    public function test_TC_SC_02_khac_ngay_khong_trung(): void
    {
        $checker = new ScheduleConflictChecker();
        // Mảng 2 chiều chứa danh sách các lịch đã đăng ký (Thứ 2)
        $registered = [
            ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'],
        ];
        // Môn muốn đăng ký thêm ở Thứ 3 -> không trùng (false)
        $candidate = ['weekday' => 3, 'start_time' => '08:00', 'end_time' => '10:00'];

        $result = $checker->hasConflict($registered, $candidate);
        $this->assertFalse($result);
    }

    public function test_TC_SC_03_hai_lop_tiep_giap_khong_trung(): void
    {
        $checker = new ScheduleConflictChecker();
        $registered = [
            ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'],
        ];
        // Lớp trước kết thúc 10:00, lớp sau bắt đầu 10:00 -> tiếp giáp, không trùng (false)
        $candidate = ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '12:00'];

        $result = $checker->hasConflict($registered, $candidate);
        $this->assertFalse($result);
    }

    public function test_TC_SC_04_giao_mot_phan_bi_trung(): void
    {
        $checker = new ScheduleConflictChecker();
        $registered = [
            ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '10:00'],
        ];
        // Trùng từ 09:30 đến 10:00 -> bị trùng lịch (true)
        $candidate = ['weekday' => 2, 'start_time' => '09:30', 'end_time' => '11:30'];

        $result = $checker->hasConflict($registered, $candidate);
        $this->assertTrue($result);
    }

    public function test_TC_SC_05_nam_gon_ben_trong_bi_trung(): void
    {
        $checker = new ScheduleConflictChecker();
        $registered = [
            ['weekday' => 2, 'start_time' => '08:00', 'end_time' => '12:00'],
        ];
        // 09:00-11:00 nằm gọn trong 08:00-12:00 -> bị trùng lịch (true)
        $candidate = ['weekday' => 2, 'start_time' => '09:00', 'end_time' => '11:00'];

        $result = $checker->hasConflict($registered, $candidate);
        $this->assertTrue($result);
    }

    public function test_TC_SC_06_gio_ket_thuc_truoc_gio_bat_dau(): void
    {
        $checker = new ScheduleConflictChecker();
        $candidate = ['weekday' => 2, 'start_time' => '10:00', 'end_time' => '09:00'];

        // Kỳ vọng hệ thống báo lỗi InvalidArgumentException do giờ kết thúc <= giờ bắt đầu
        $this->expectException(InvalidArgumentException::class);
        $checker->hasConflict([], $candidate);
    }

    public function test_TC_SC_07_sai_dinh_dang_thoi_gian(): void
    {
        $checker = new ScheduleConflictChecker();
        $candidate = ['weekday' => 2, 'start_time' => '25:00', 'end_time' => '26:00'];

        // Kỳ vọng hệ thống báo lỗi InvalidArgumentException do giờ 25:00 không hợp lệ
        $this->expectException(InvalidArgumentException::class);
        $checker->hasConflict([], $candidate);
    }
}