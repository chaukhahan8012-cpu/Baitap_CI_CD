<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\CourseSection;
use App\Models\Registration;
use App\Models\Term;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SectionDisplayTest extends TestCase
{
    use DatabaseTransactions;

    // TC_CS01_04: Kiểm tra sĩ số chỉ tính đăng ký có hiệu lực
    public function test_cs01_04_count_active_registrations(): void
    {
        // Bước 1: Kiểm tra database đang sử dụng
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName(),
            'Chưa kết nối đúng database Bài 3'
        );

        // Bước 2: Lấy tài khoản sinh viên mẫu
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Bước 3: Lấy lớp học phần HP102
        $section = CourseSection::where('section_code', 'HP102')
            ->where('status', 'published')
            ->whereHas('term', function ($query) {
                $query->where('is_active', true);
            })
            ->firstOrFail();

        // Bước 4: Kiểm tra dữ liệu ban đầu
        $registrations = Registration::where(
            'section_id', $section->id
        )->where('status', 'active')->get();

        $this->assertCount(
            2,
            $registrations,
            'Dữ liệu ban đầu không có đúng 2 đăng ký active'
        );

        // Bước 5: Tạm thời hủy một đăng ký
        $registrations->first()->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
        ]);

        // Bước 6: Đếm số đăng ký có hiệu lực
        $expectedCount = Registration::where(
            'section_id', $section->id
        )->where('status', 'active')->count();

        $this->assertSame(1, $expectedCount);

        // Bước 7: Truy cập chức năng tìm lớp học phần
        $response = $this->actingAs($user)
            ->get('/sections?q=HP102');

        $response->assertOk();

        // Bước 8: Lấy sĩ số do hệ thống trả về
        $sections = $response->viewData('sections');

        $actualSection = $sections->getCollection()
            ->firstWhere('id', $section->id);

        $this->assertNotNull(
            $actualSection,
            'Không tìm thấy lớp HP102'
        );

        $actualCount = (int) $actualSection
            ->active_registrations_count;

        // Bước 9: In kết quả kiểm thử
        echo "\nMã lớp: HP102";
        echo "\nSĩ số mong đợi: " . $expectedCount;
        echo "\nSĩ số thực tế: " . $actualCount;
        echo "\nSĩ số tối đa: " . $section->capacity . "\n";

        // Bước 10: Đối chiếu kết quả
        $this->assertSame(
            $expectedCount,
            $actualCount,
            'Sĩ số lớp không đúng số đăng ký có hiệu lực'
        );

        // Kiểm tra nội dung trả về trên giao diện
        $response->assertSeeText(
            $expectedCount . '/' . $section->capacity
        );
    }
        // TC_CS01_05: Không hiển thị lớp chưa công bố
    public function test_cs01_05_hide_unpublished_section(): void
    {
        // Bước 1: Kiểm tra database
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Bước 2: Lấy tài khoản sinh viên
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Bước 3: Lấy lớp HP101 đang được công bố
        $section = CourseSection::where('section_code', 'HP101')
            ->where('status', 'published')
            ->whereHas('term', function ($query) {
                $query->where('is_active', true);
            })
            ->firstOrFail();

        // Kiểm tra lớp có hiển thị trước khi thay đổi
        $before = $this->actingAs($user)
            ->get('/sections');

        $before->assertOk();
        $before->assertSeeText('HP101');

        // Bước 4: Tạm thời chuyển sang chưa công bố
        $section->update([
            'status' => 'draft',
        ]);

        $this->assertSame('draft', $section->fresh()->status);

        // Bước 5: Truy cập lại danh sách lớp
        $response = $this->actingAs($user)
            ->get('/sections');

        $response->assertOk();

        $sections = $response->viewData('sections');

        $actualCodes = $sections->getCollection()
            ->pluck('section_code')
            ->toArray();

        // In kết quả kiểm thử
        echo "\nMã lớp: HP101";
        echo "\nTrạng thái: draft";
        echo "\nDanh sách lớp sau khi thay đổi:\n";
        echo implode(', ', $actualCodes) . "\n";

        // Bước 6: Kiểm tra lớp không còn hiển thị
        $this->assertNotContains(
            'HP101',
            $actualCodes,
            'Lớp chưa công bố vẫn xuất hiện trong danh sách'
        );

        $response->assertDontSeeText('HP101');

        // Kiểm tra khi tìm kiếm trực tiếp mã lớp
        $search = $this->actingAs($user)
            ->get('/sections?q=HP101');

        $search->assertOk();

        $searchResults = $search->viewData('sections');

        $this->assertFalse(
            $searchResults->getCollection()
                ->contains('id', $section->id),
            'Lớp chưa công bố vẫn xuất hiện khi tìm kiếm'
        );
    }
        // TC_CS01_06: Không hiển thị lớp thuộc học kỳ không hoạt động
    public function test_cs01_06_hide_inactive_term_section(): void
    {
        // Bước 1: Kiểm tra database
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Bước 2: Lấy tài khoản sinh viên
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Bước 3: Lấy học kỳ đang hoạt động
        $activeTerm = Term::where('is_active', true)
            ->orderByDesc('id')
            ->firstOrFail();

        // Lấy lớp HP101 thuộc học kỳ hiện tại
        $section = CourseSection::where('section_code', 'HP101')
            ->where('term_id', $activeTerm->id)
            ->where('status', 'published')
            ->firstOrFail();

        // Kiểm tra lớp ban đầu có hiển thị
        $before = $this->actingAs($user)
            ->get('/sections');

        $before->assertOk();
        $before->assertSeeText('HP101');

        // Bước 4: Tạo học kỳ thử nghiệm không hoạt động
        $inactiveTerm = $activeTerm->replicate();

        $inactiveTerm->code = 'TEST-CS01-06';
        $inactiveTerm->name = 'Học kỳ thử nghiệm CS01';
        $inactiveTerm->is_active = false;

        $inactiveTerm->save();

        // Bước 5: Chuyển HP101 sang học kỳ không hoạt động
        $section->update([
            'term_id' => $inactiveTerm->id,
        ]);

        $this->assertSame(
            $inactiveTerm->id,
            $section->fresh()->term_id
        );

        // Bước 6: Truy cập danh sách lớp học phần
        $response = $this->actingAs($user)
            ->get('/sections');

        $response->assertOk();

        $sections = $response->viewData('sections');

        $actualCodes = $sections->getCollection()
            ->pluck('section_code')
            ->toArray();

        // In kết quả kiểm thử
        echo "\nMã lớp: HP101";
        echo "\nHọc kỳ hiện tại: " . $activeTerm->name;
        echo "\nHọc kỳ thử nghiệm: " . $inactiveTerm->name;
        echo "\nTrạng thái học kỳ thử nghiệm: Không hoạt động";
        echo "\nDanh sách lớp sau khi thay đổi:\n";
        echo implode(', ', $actualCodes) . "\n";

        // Bước 7: Kiểm tra kết quả
        $this->assertNotContains(
            'HP101',
            $actualCodes,
            'Lớp thuộc học kỳ không hoạt động vẫn hiển thị'
        );

        $response->assertDontSeeText('HP101');

        // Đảm bảo lớp khác thuộc học kỳ hiện tại vẫn hiển thị
        $this->assertContains('HP102', $actualCodes);

        // Bước 8: Kiểm tra tìm kiếm trực tiếp
        $search = $this->actingAs($user)
            ->get('/sections?q=HP101');

        $search->assertOk();

        $searchResults = $search->viewData('sections');

        $this->assertFalse(
            $searchResults->getCollection()
                ->contains('id', $section->id),
            'Lớp thuộc học kỳ khác vẫn xuất hiện khi tìm kiếm'
        );
    }
        // TC_CS01_07: Lớp chưa công bố thuộc học kỳ không hoạt động
    public function test_cs01_07_hide_draft_inactive_section(): void
    {
        // Kiểm tra database thử nghiệm
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy tài khoản sinh viên
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Lấy học kỳ hiện tại
        $activeTerm = Term::where('is_active', true)
            ->orderByDesc('id')
            ->firstOrFail();

        // Lấy lớp HP101
        $section = CourseSection::where('section_code', 'HP101')
            ->where('term_id', $activeTerm->id)
            ->where('status', 'published')
            ->firstOrFail();

        // Kiểm tra lớp ban đầu có hiển thị
        $before = $this->actingAs($user)
            ->get('/sections');

        $before->assertOk();
        $before->assertSeeText('HP101');

        // Tạo học kỳ không hoạt động
        $inactiveTerm = $activeTerm->replicate();

        $inactiveTerm->code = 'TEST-CS01-07';
        $inactiveTerm->name = 'Học kỳ thử nghiệm CS01-07';
        $inactiveTerm->is_active = false;

        $inactiveTerm->save();

        // Chuyển lớp sang trạng thái chưa công bố
        // và thuộc học kỳ không hoạt động
        $section->update([
            'status' => 'draft',
            'term_id' => $inactiveTerm->id,
        ]);

        $section->refresh();

        $this->assertSame('draft', $section->status);
        $this->assertSame($inactiveTerm->id, $section->term_id);
        $this->assertFalse((bool) $inactiveTerm->fresh()->is_active);

        // Truy cập danh sách lớp
        $response = $this->actingAs($user)
            ->get('/sections');

        $response->assertOk();

        $sections = $response->viewData('sections');

        $actualCodes = $sections->getCollection()
            ->pluck('section_code')
            ->toArray();

        // In kết quả kiểm thử
        echo "\nMã lớp: HP101";
        echo "\nTrạng thái lớp: draft";
        echo "\nHọc kỳ: Không hoạt động";
        echo "\nDanh sách lớp hiển thị:\n";
        echo implode(', ', $actualCodes) . "\n";

        // Kiểm tra lớp không xuất hiện
        $this->assertNotContains('HP101', $actualCodes);

        $response->assertDontSeeText('HP101');

        // Kiểm tra lớp hợp lệ vẫn hiển thị
        $this->assertContains('HP102', $actualCodes);

        // Kiểm tra khi tìm kiếm trực tiếp
        $search = $this->actingAs($user)
            ->get('/sections?q=HP101');

        $search->assertOk();

        $searchResults = $search->viewData('sections');

        $this->assertSame(0, $searchResults->total());
    }
        // TC_CS02_07: Tìm kiếm độc lập theo mã môn học
    public function test_cs02_07_search_independent_course_code(): void
    {
        // Kiểm tra database thử nghiệm
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy tài khoản sinh viên
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Lấy lớp BG101-01
        $section = CourseSection::where(
            'section_code', 'BG101-01'
        )
            ->where('status', 'published')
            ->whereHas('term', function ($query) {
                $query->where('is_active', true);
            })
            ->firstOrFail();

        // Lấy thông tin môn học
        $course = $section->course;

        $this->assertNotNull($course);

        // Kiểm tra mã thử nghiệm chưa tồn tại
        $this->assertDatabaseMissing('courses', [
            'code' => 'MH900',
        ]);

        // Tạm thời thay đổi mã môn
        $course->code = 'MH900';
        $course->save();

        // Kiểm tra dữ liệu đã thay đổi
        $this->assertSame('MH900', $course->fresh()->code);

        // Đảm bảo mã môn không nằm trong mã lớp và tên môn
        $this->assertStringNotContainsString(
            'MH900',
            $section->section_code
        );

        $this->assertStringNotContainsString(
            'MH900',
            $course->name
        );

        // Thực hiện tìm kiếm theo mã môn mới
        $response = $this->actingAs($user)
            ->get('/sections?q=MH900');

        $response->assertOk();

        // Lấy kết quả tìm kiếm
        $sections = $response->viewData('sections');

        $actualCodes = $sections->getCollection()
            ->pluck('section_code')
            ->toArray();

        // In kết quả kiểm thử
        echo "\nMã môn thử nghiệm: MH900";
        echo "\nMã lớp: BG101-01";
        echo "\nTên môn: " . $course->name;
        echo "\nTừ khóa tìm kiếm: MH900";
        echo "\nKết quả thực tế: ";
        echo implode(', ', $actualCodes) . "\n";

        // Đối chiếu kết quả mong đợi
        $this->assertSame(1, $sections->total());

        $this->assertSame(
            ['BG101-01'],
            $actualCodes,
            'Tìm kiếm độc lập theo mã môn không chính xác'
        );

        $response->assertSeeText('BG101-01');
    }
}
