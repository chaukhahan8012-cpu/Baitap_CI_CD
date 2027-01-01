<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\CourseSection;
use App\Models\Registration;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use DatabaseTransactions;

    // TC_RG01_01: Từ chối đăng ký lớp chưa công bố
    public function test_rg01_01_reject_unpublished_section(): void
    {
        // Kiểm tra đúng cơ sở dữ liệu lab
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Bước 1: Lấy tài khoản sinh viên kiểm thử
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Bước 2: Lấy lớp học phần HP101
        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        // Thiết lập học kỳ đang hoạt động và mở đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        // Chuyển lớp sang trạng thái chưa công bố
        $section->update([
            'status' => 'draft',
        ]);

        // Ghi nhận số đăng ký trước khi kiểm thử
        $beforeCount = Registration::where(
            'section_id', $section->id
        )->count();

        // Bước 3: Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Bước 4: Kiểm tra phản hồi
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_NOT_PUBLISHED: Lớp học phần chưa được công bố.'
        ]);

        // Kiểm tra số đăng ký sau khi thực hiện
        $afterCount = Registration::where(
            'section_id', $section->id
        )->count();

        $this->assertSame($beforeCount, $afterCount);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nTrạng thái lớp: " . $section->status;
        echo "\nSố đăng ký trước: " . $beforeCount;
        echo "\nSố đăng ký sau: " . $afterCount;
        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";
    }
        // TC_RG01_02: Từ chối đăng ký lớp thuộc học kỳ không hoạt động
    public function test_rg01_02_reject_inactive_term(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Bước 1: Lấy tài khoản sinh viên
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Bước 2: Lấy lớp HP101
        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        // Thiết lập lớp đã công bố
        $section->update([
            'status' => 'published',
        ]);

        // Thiết lập học kỳ không hoạt động
        $section->term->update([
            'is_active' => false,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        // Ghi nhận số đăng ký trước
        $beforeCount = Registration::where(
            'section_id', $section->id
        )->count();

        // Bước 3: Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Bước 4: Kiểm tra phản hồi
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_TERM_INACTIVE: Học kỳ này không phải học kỳ đăng ký hiện tại.'
        ]);

        // Kiểm tra số đăng ký sau
        $afterCount = Registration::where(
            'section_id', $section->id
        )->count();

        $this->assertSame($beforeCount, $afterCount);

        // In kết quả
        echo "\nMã lớp: " . $section->section_code;
        echo "\nTrạng thái lớp: " . $section->status;
        echo "\nHọc kỳ: Không hoạt động";
        echo "\nSố đăng ký trước: " . $beforeCount;
        echo "\nSố đăng ký sau: " . $afterCount;
        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";
    }
        // TC_RG01_03: Đăng ký trước thời điểm mở 1 giây
    public function test_rg01_03_before_registration_open(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Cố định thời gian kiểm thử
        $this->travelTo(
            \Illuminate\Support\Carbon::parse('2027-01-01 07:59:59')
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        // Thiết lập lớp đã công bố
        $section->update([
            'status' => 'published',
        ]);

        // Thiết lập thời gian đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => '2027-01-01 08:00:00',
            'close_at' => '2027-01-10 17:00:00',
        ]);

        $beforeCount = Registration::where(
            'section_id', $section->id
        )->count();

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra thông báo từ chối
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_TERM_CLOSED: Đợt đăng ký hiện không mở.'
        ]);

        $afterCount = Registration::where(
            'section_id', $section->id
        )->count();

        $this->assertSame($beforeCount, $afterCount);

        echo "\nMã lớp: " . $section->section_code;
        echo "\nThời điểm kiểm thử: " . now();
        echo "\nThời điểm mở: " . $section->term->open_at;
        echo "\nSố đăng ký trước: " . $beforeCount;
        echo "\nSố đăng ký sau: " . $afterCount;
        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";

        $this->travelBack();
    }
        // TC_RG01_04: Đăng ký đúng thời điểm mở
    public function test_rg01_04_at_registration_open(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Cố định thời gian đúng lúc mở đăng ký
        $this->travelTo(
            \Illuminate\Support\Carbon::parse('2027-01-01 08:00:00')
        );

        // Lấy tài khoản sinh viên
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Lấy lớp học phần HP101
        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        $section->update([
            'status' => 'published',
        ]);

        // Thiết lập thời gian đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => '2027-01-01 08:00:00',
            'close_at' => '2027-01-10 17:00:00',
        ]);

        // Kiểm tra sĩ số ban đầu
        $beforeCount = $section->activeRegistrations()->count();

        $this->assertSame(1, $beforeCount);

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra đăng ký thành công
        $response->assertRedirect('/sections');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đăng ký học phần thành công.'
        );

        // Kiểm tra bản ghi đăng ký trong database
        $this->assertDatabaseHas('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Kiểm tra sĩ số sau đăng ký
        $afterCount = $section->activeRegistrations()->count();

        $this->assertSame($beforeCount + 1, $afterCount);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nThời điểm kiểm thử: " . now();
        echo "\nThời điểm mở: " . $section->term->open_at;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nThông báo: " . session('success') . "\n";

        $this->travelBack();
    }
        // TC_RG01_05: Đăng ký trước thời điểm đóng 1 giây
    public function test_rg01_05_before_registration_close(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Cố định thời gian trước giờ đóng 1 giây
        $this->travelTo(
            \Illuminate\Support\Carbon::parse('2027-01-10 16:59:59')
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        $section->update([
            'status' => 'published',
        ]);

        // Thiết lập thời gian đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => '2027-01-01 08:00:00',
            'close_at' => '2027-01-10 17:00:00',
        ]);

        // Kiểm tra sĩ số trước đăng ký
        $beforeCount = $section->activeRegistrations()->count();

        $this->assertSame(1, $beforeCount);

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra phản hồi
        $response->assertRedirect('/sections');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đăng ký học phần thành công.'
        );

        // Kiểm tra đăng ký có hiệu lực
        $this->assertDatabaseHas('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Kiểm tra sĩ số sau đăng ký
        $afterCount = $section->activeRegistrations()->count();

        $this->assertSame($beforeCount + 1, $afterCount);

        // In kết quả
        echo "\nMã lớp: " . $section->section_code;
        echo "\nThời điểm kiểm thử: " . now();
        echo "\nThời điểm đóng: " . $section->term->close_at;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nThông báo: " . session('success') . "\n";

        $this->travelBack();
    }
        // TC_RG01_06: Đăng ký đúng thời điểm đóng
    public function test_rg01_06_at_registration_close(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Cố định thời gian đúng lúc đóng đăng ký
        $this->travelTo(
            \Illuminate\Support\Carbon::parse('2027-01-10 17:00:00')
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        $section->update([
            'status' => 'published',
        ]);

        // Thiết lập thời gian đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => '2027-01-01 08:00:00',
            'close_at' => '2027-01-10 17:00:00',
        ]);

        // Ghi nhận sĩ số ban đầu
        $beforeCount = $section->activeRegistrations()->count();

        $this->assertSame(1, $beforeCount);

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra hệ thống từ chối đăng ký
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_TERM_CLOSED: Đợt đăng ký hiện không mở.'
        ]);

        // Kiểm tra không tạo đăng ký có hiệu lực
        $this->assertDatabaseMissing('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Kiểm tra sĩ số không thay đổi
        $afterCount = $section->activeRegistrations()->count();

        $this->assertSame($beforeCount, $afterCount);

        // In kết quả
        echo "\nMã lớp: " . $section->section_code;
        echo "\nThời điểm kiểm thử: " . now();
        echo "\nThời điểm đóng: " . $section->term->close_at;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";

        $this->travelBack();
    }
        // TC_RG01_07: Đăng ký sau thời điểm đóng 1 giây
    public function test_rg01_07_after_registration_close(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Cố định thời gian sau giờ đóng 1 giây
        $this->travelTo(
            \Illuminate\Support\Carbon::parse('2027-01-10 17:00:01')
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        $section->update([
            'status' => 'published',
        ]);

        // Thiết lập thời gian đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => '2027-01-01 08:00:00',
            'close_at' => '2027-01-10 17:00:00',
        ]);

        // Kiểm tra sĩ số ban đầu
        $beforeCount = $section->activeRegistrations()->count();

        $this->assertSame(1, $beforeCount);

        // Ghi nhận tổng số bản ghi đăng ký
        $beforeTotal = $section->registrations()->count();

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra thông báo từ chối
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_TERM_CLOSED: Đợt đăng ký hiện không mở.'
        ]);

        // Kiểm tra không tạo đăng ký có hiệu lực
        $this->assertDatabaseMissing('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Kiểm tra sĩ số và tổng số bản ghi
        $afterCount = $section->activeRegistrations()->count();
        $afterTotal = $section->registrations()->count();

        $this->assertSame($beforeCount, $afterCount);
        $this->assertSame($beforeTotal, $afterTotal);

        // In kết quả
        echo "\nMã lớp: " . $section->section_code;
        echo "\nThời điểm kiểm thử: " . now();
        echo "\nThời điểm đóng: " . $section->term->close_at;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";

        $this->travelBack();
    }
        // TC_RG02_01: Đăng ký khi lớp còn đúng một chỗ
    public function test_rg02_01_register_last_available_slot(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy sinh viên và lớp học phần
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký hợp lệ
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
            'capacity' => 2,
        ]);

        // Kiểm tra lớp còn đúng một chỗ
        $capacity = (int) $section->capacity;
        $beforeCount = $section->activeRegistrations()->count();

        $this->assertSame($capacity - 1, $beforeCount);

        // Kiểm tra sinh viên chưa đăng ký lớp
        $this->assertDatabaseMissing('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra đăng ký thành công
        $response->assertRedirect('/sections');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đăng ký học phần thành công.'
        );

        // Kiểm tra sĩ số sau đăng ký
        $afterCount = $section->activeRegistrations()->count();

        $this->assertSame($beforeCount + 1, $afterCount);
        $this->assertSame($capacity, $afterCount);

        // Kiểm tra số đăng ký của sinh viên
        $studentCount = Registration::where(
            'student_id', $user->student->id
        )->where(
            'section_id', $section->id
        )->where('status', 'active')->count();

        $this->assertSame(1, $studentCount);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nSĩ số tối đa: " . $capacity;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nSố chỗ còn lại: " . ($capacity - $afterCount);
        echo "\nSố đăng ký của sinh viên: " . $studentCount;
        echo "\nThông báo: " . session('success') . "\n";
    }
        // TC_RG02_02: Từ chối đăng ký khi lớp đã đầy
    public function test_rg02_02_reject_full_section(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP102'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký hợp lệ
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Kiểm tra lớp đã đầy
        $capacity = (int) $section->capacity;
        $beforeCount = $section->activeRegistrations()->count();
        $beforeTotal = $section->registrations()->count();

        $this->assertSame(2, $capacity);
        $this->assertSame($capacity, $beforeCount);

        // Sinh viên chưa đăng ký lớp này
        $this->assertDatabaseMissing('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Gửi yêu cầu đăng ký đến máy chủ
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra thông báo từ chối
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_CAPACITY_FULL: Lớp học phần đã đủ sĩ số.'
        ]);

        // Kiểm tra sĩ số và tổng số bản ghi
        $afterCount = $section->activeRegistrations()->count();
        $afterTotal = $section->registrations()->count();

        $this->assertSame($beforeCount, $afterCount);
        $this->assertSame($beforeTotal, $afterTotal);

        // Kiểm tra không có đăng ký mới có hiệu lực
        $this->assertDatabaseMissing('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // In kết quả
        echo "\nMã lớp: " . $section->section_code;
        echo "\nSĩ số tối đa: " . $capacity;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nTổng bản ghi trước: " . $beforeTotal;
        echo "\nTổng bản ghi sau: " . $afterTotal;
        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";
    }
        // TC_RG02_03: Hóa đơn không thay đổi khi lớp đã đầy
    public function test_rg02_03_invoice_unchanged_full_section(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP102'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Kiểm tra lớp đã đầy
        $capacity = (int) $section->capacity;
        $beforeCount = $section->activeRegistrations()->count();

        $this->assertSame(2, $capacity);
        $this->assertSame($capacity, $beforeCount);

        // Lấy hóa đơn trước khi đăng ký
        $invoiceQuery = DB::table('invoices')
            ->where('student_id', $user->student->id)
            ->where('term_id', $section->term_id);

        $this->assertSame(1, $invoiceQuery->count());

        $beforeInvoice = $invoiceQuery->first();

        $this->assertNotNull($beforeInvoice);

        // Gửi yêu cầu đăng ký lớp đã đầy
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra thông báo từ chối
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_CAPACITY_FULL: Lớp học phần đã đủ sĩ số.'
        ]);

        // Lấy hóa đơn sau khi đăng ký
        $this->assertSame(1, $invoiceQuery->count());

        $afterInvoice = $invoiceQuery->first();

        $this->assertNotNull($afterInvoice);

        // Kiểm tra toàn bộ dữ liệu hóa đơn không thay đổi
        $this->assertSame(
            (array) $beforeInvoice,
            (array) $afterInvoice
        );

        // Kiểm tra sĩ số không thay đổi
        $afterCount = $section->activeRegistrations()->count();

        $this->assertSame($beforeCount, $afterCount);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nSĩ số: " . $afterCount . "/" . $capacity;
        echo "\nMã hóa đơn: " . $beforeInvoice->invoice_code;

        echo "\nHọc phí trước: " .
            $beforeInvoice->total_amount . " VND";

        echo "\nHọc phí sau: " .
            $afterInvoice->total_amount . " VND";

        echo "\nTrạng thái trước: " .
            $beforeInvoice->status;

        echo "\nTrạng thái sau: " .
            $afterInvoice->status;

        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";
    }
        // TC_RG03_01: Từ chối đăng ký trùng
    public function test_rg03_01_reject_duplicate_registration(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy sinh viên và lớp đã đăng ký
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'BG101-01'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký hợp lệ
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Kiểm tra sinh viên đã đăng ký lớp
        $studentRegistrations = Registration::where(
            'student_id', $user->student->id
        )->where(
            'section_id', $section->id
        )->where('status', 'active');

        $beforeStudentCount = $studentRegistrations->count();

        $this->assertSame(1, $beforeStudentCount);

        // Ghi nhận sĩ số và tổng bản ghi
        $beforeCount = $section->activeRegistrations()->count();
        $beforeTotal = $section->registrations()->count();

        // Đảm bảo lớp vẫn còn chỗ
        $this->assertLessThan(
            (int) $section->capacity,
            $beforeCount
        );

        // Gửi yêu cầu đăng ký trùng
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra thông báo từ chối
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_DUPLICATE: Bạn đã đăng ký lớp học phần này.'
        ]);

        // Kiểm tra dữ liệu sau đăng ký
        $afterStudentCount = $studentRegistrations->count();
        $afterCount = $section->activeRegistrations()->count();
        $afterTotal = $section->registrations()->count();

        $this->assertSame(1, $afterStudentCount);
        $this->assertSame($beforeCount, $afterCount);
        $this->assertSame($beforeTotal, $afterTotal);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nSĩ số tối đa: " . $section->capacity;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;

        echo "\nSố đăng ký sinh viên trước: " .
            $beforeStudentCount;

        echo "\nSố đăng ký sinh viên sau: " .
            $afterStudentCount;

        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";
    }
        // TC_RG03_02: Hóa đơn không thay đổi khi đăng ký trùng
    public function test_rg03_02_invoice_unchanged_duplicate(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'BG101-01'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Kiểm tra sinh viên đã đăng ký lớp
        $this->assertDatabaseHas('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Kiểm tra lớp vẫn còn chỗ
        $this->assertLessThan(
            (int) $section->capacity,
            $section->activeRegistrations()->count()
        );

        // Lấy hóa đơn trước khi đăng ký trùng
        $invoiceQuery = DB::table('invoices')
            ->where('student_id', $user->student->id)
            ->where('term_id', $section->term_id);

        $this->assertSame(1, $invoiceQuery->count());

        $beforeInvoice = $invoiceQuery->first();

        $this->assertNotNull($beforeInvoice);

        // Gửi yêu cầu đăng ký trùng
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra thông báo từ chối
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_DUPLICATE: Bạn đã đăng ký lớp học phần này.'
        ]);

        // Lấy hóa đơn sau khi đăng ký trùng
        $this->assertSame(1, $invoiceQuery->count());

        $afterInvoice = $invoiceQuery->first();

        $this->assertNotNull($afterInvoice);

        // Đối chiếu toàn bộ dữ liệu hóa đơn
        $this->assertSame(
            (array) $beforeInvoice,
            (array) $afterInvoice
        );

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nMã hóa đơn: " . $beforeInvoice->invoice_code;

        echo "\nHọc phí trước: " .
            $beforeInvoice->total_amount . " VND";

        echo "\nHọc phí sau: " .
            $afterInvoice->total_amount . " VND";

        echo "\nTrạng thái trước: " .
            $beforeInvoice->status;

        echo "\nTrạng thái sau: " .
            $afterInvoice->status;

        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";
    }
        // TC_RG04_01: Đăng ký học phần thành công
    public function test_rg04_01_successful_registration(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy sinh viên và lớp học phần
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký hợp lệ
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Kiểm tra sinh viên chưa đăng ký lớp
        $studentQuery = Registration::where(
            'student_id', $user->student->id
        )->where('section_id', $section->id);

        $this->assertSame(0, $studentQuery->count());

        // Ghi nhận dữ liệu trước đăng ký
        $beforeCount = $section->activeRegistrations()->count();
        $beforeTotal = $section->registrations()->count();

        $this->assertLessThan(
            (int) $section->capacity,
            $beforeCount
        );

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra phản hồi thành công
        $response->assertRedirect('/sections');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đăng ký học phần thành công.'
        );

        // Kiểm tra chỉ tạo đúng một đăng ký
        $this->assertSame(1, $studentQuery->count());

        $registration = $studentQuery->firstOrFail();

        // Kiểm tra trạng thái đăng ký
        $this->assertSame('active', $registration->status);

        // Kiểm tra sĩ số và tổng số bản ghi
        $afterCount = $section->activeRegistrations()->count();
        $afterTotal = $section->registrations()->count();

        $this->assertSame($beforeCount + 1, $afterCount);
        $this->assertSame($beforeTotal + 1, $afterTotal);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nMã đăng ký: " . $registration->id;
        echo "\nTrạng thái: " . $registration->status;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nTổng bản ghi trước: " . $beforeTotal;
        echo "\nTổng bản ghi sau: " . $afterTotal;
        echo "\nThông báo: " . session('success') . "\n";
    }
        // TC_RG04_02: Cập nhật hóa đơn sau đăng ký thành công
    public function test_rg04_02_update_invoice_after_registration(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký hợp lệ
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Lấy hóa đơn trước đăng ký
        $invoiceQuery = DB::table('invoices')
            ->where('student_id', $user->student->id)
            ->where('term_id', $section->term_id);

        $this->assertSame(1, $invoiceQuery->count());

        $beforeInvoice = $invoiceQuery->first();

        $this->assertNotNull($beforeInvoice);

        // Kiểm tra dữ liệu ban đầu
        $credits = (int) $section->course->credits;
        $pricePerCredit = 450000;

        $this->assertSame(3, $credits);
        $this->assertSame(0, (int) $user->student->credit_balance);
        $this->assertSame(6750000, (int) $beforeInvoice->total_amount);

        // Tính học phí mong đợi
        $additionalFee = $credits * $pricePerCredit;

        $expectedAmount =
            (int) $beforeInvoice->total_amount + $additionalFee;

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        $response->assertRedirect('/sections');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đăng ký học phần thành công.'
        );

        // Lấy hóa đơn sau đăng ký
        $this->assertSame(1, $invoiceQuery->count());

        $afterInvoice = $invoiceQuery->first();

        $this->assertNotNull($afterInvoice);

        // Kiểm tra cập nhật đúng hóa đơn
        $this->assertSame(
            $beforeInvoice->id,
            $afterInvoice->id
        );

        // Kiểm tra tổng học phí
        $this->assertSame(
            $expectedAmount,
            (int) $afterInvoice->total_amount
        );

        // Kiểm tra trạng thái hóa đơn
        $this->assertSame('unpaid', $afterInvoice->status);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nMã hóa đơn: " . $afterInvoice->invoice_code;
        echo "\nSố tín chỉ: " . $credits;
        echo "\nĐơn giá: " . $pricePerCredit . " VND";

        echo "\nHọc phí trước: " .
            $beforeInvoice->total_amount . " VND";

        echo "\nHọc phí tăng thêm: " .
            $additionalFee . " VND";

        echo "\nHọc phí mong đợi: " .
            $expectedAmount . " VND";

        echo "\nHọc phí thực tế: " .
            $afterInvoice->total_amount . " VND";

        echo "\nTrạng thái: " . $afterInvoice->status . "\n";
    }
        // TC_RG04_03: Kiểm tra dữ liệu sau khi tải lại trang
    public function test_rg04_03_registration_persistence(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP101'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký hợp lệ
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Bước 1: Kiểm tra danh sách trước đăng ký
        $before = $this->actingAs($user)
            ->get('/registrations');

        $before->assertOk();
        $before->assertDontSeeText('HP101');

        // Bước 2: Thực hiện đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        $response->assertRedirect('/sections');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đăng ký học phần thành công.'
        );

        // Bước 3: Kiểm tra danh sách sau đăng ký
        $firstLoad = $this->get('/registrations');

        $firstLoad->assertOk();
        $firstLoad->assertSeeText('HP101');
        $firstLoad->assertSeeText('Kiểm thử phần mềm');

        $firstList = $firstLoad->viewData('registrations');

        $firstCount = $firstList
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->count();

        $this->assertSame(1, $firstCount);

        // Bước 4: Mô phỏng tải lại trang
        $reload = $this->get('/registrations');

        $reload->assertOk();
        $reload->assertSeeText('HP101');
        $reload->assertSeeText('Kiểm thử phần mềm');

        $reloadList = $reload->viewData('registrations');

        $reloadCount = $reloadList
            ->where('section_id', $section->id)
            ->where('status', 'active')
            ->count();

        // Kiểm tra dữ liệu vẫn tồn tại
        $this->assertSame(1, $reloadCount);
        $this->assertSame($firstCount, $reloadCount);

        // Kiểm tra dữ liệu trong database
        $this->assertDatabaseHas('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nTên môn: " . $section->course->name;

        echo "\nSố đăng ký HP101 sau đăng ký: " .
            $firstCount;

        echo "\nSố đăng ký HP101 sau tải lại: " .
            $reloadCount;

        echo "\nDanh sách lớp sau khi tải lại:\n";

        foreach ($reloadList as $registration) {
            echo $registration->section->section_code .
                " - " . $registration->status . "\n";
        }
    }
        // TC_RG05_02: Hiển thị đăng ký thuộc học kỳ hiện tại
    public function test_rg05_02_display_current_term_registrations(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy sinh viên kiểm thử
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Lấy học kỳ đang hoạt động
        $term = DB::table('terms')
            ->where('is_active', true)
            ->orderByDesc('id')
            ->first();

        $this->assertNotNull($term);

        // Danh sách lớp mong đợi
        $expectedCodes = [
            'BG101-01',
            'BG102-01',
            'BG103-01',
        ];

        // Truy cập trang môn học đăng ký
        $response = $this->actingAs($user)
            ->get('/registrations');

        $response->assertOk();

        // Lấy danh sách đăng ký thực tế
        $registrations = $response->viewData('registrations');

        $this->assertNotNull($registrations);

        $actualCodes = [];

        // Kiểm tra từng đăng ký
        foreach ($registrations as $registration) {
            $this->assertSame(
                (int) $term->id,
                (int) $registration->section->term_id
            );

            $this->assertSame(
                (int) $user->student->id,
                (int) $registration->student_id
            );

            $actualCodes[] =
                $registration->section->section_code;
        }

        // Đối chiếu số lượng và danh sách lớp
        $this->assertCount(3, $actualCodes);

        $this->assertEqualsCanonicalizing(
            $expectedCodes,
            $actualCodes
        );

        // Kiểm tra nội dung hiển thị trên trang
        foreach ($expectedCodes as $code) {
            $response->assertSeeText($code);
        }

        // In kết quả kiểm thử
        echo "\nHọc kỳ hiện tại: " . $term->name;

        echo "\nDanh sách mong đợi: " .
            implode(', ', $expectedCodes);

        echo "\nDanh sách thực tế: " .
            implode(', ', $actualCodes);

        echo "\nSố lớp mong đợi: " . count($expectedCodes);
        echo "\nSố lớp thực tế: " . count($actualCodes) . "\n";
    }
        // TC_RG05_03: Không hiển thị đăng ký thuộc học kỳ khác
    public function test_rg05_03_hide_other_term_registrations(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy sinh viên kiểm thử
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        // Lấy lớp đã đăng ký
        $section = CourseSection::where(
            'section_code', 'BG103-01'
        )->firstOrFail();

        $currentTerm = $section->term;

        $this->assertTrue((bool) $currentTerm->is_active);

        // Kiểm tra lớp có hiển thị trước khi thay đổi
        $before = $this->actingAs($user)
            ->get('/registrations');

        $before->assertOk();
        $before->assertSeeText('BG103-01');

        // Tạo học kỳ thử nghiệm không hoạt động
        $otherTerm = $currentTerm->replicate();

        $otherTerm->code = 'RG0503';
        $otherTerm->name = 'Học kỳ thử nghiệm RG05';
        $otherTerm->is_active = false;

        $otherTerm->save();

        // Chuyển lớp sang học kỳ khác
        $section->update([
            'term_id' => $otherTerm->id,
        ]);

        // Kiểm tra đăng ký vẫn tồn tại trong database
        $this->assertDatabaseHas('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Truy cập lại danh sách môn học
        $response = $this->actingAs($user)
            ->get('/registrations');

        $response->assertOk();

        // Kiểm tra lớp thuộc học kỳ khác không hiển thị
        $response->assertDontSeeText('BG103-01');

        // Lấy danh sách thực tế
        $registrations = $response->viewData('registrations');

        $actualCodes = [];

        foreach ($registrations as $registration) {
            $actualCodes[] =
                $registration->section->section_code;

            $this->assertSame(
                (int) $currentTerm->id,
                (int) $registration->section->term_id
            );
        }

        // Danh sách mong đợi
        $expectedCodes = [
            'BG101-01',
            'BG102-01',
        ];

        $this->assertCount(2, $actualCodes);

        $this->assertEqualsCanonicalizing(
            $expectedCodes,
            $actualCodes
        );

        // In kết quả kiểm thử
        echo "\nHọc kỳ hiện tại: " . $currentTerm->name;

        echo "\nHọc kỳ thử nghiệm: " . $otherTerm->name;

        echo "\nLớp chuyển học kỳ: " .
            $section->section_code;

        echo "\nDanh sách mong đợi: " .
            implode(', ', $expectedCodes);

        echo "\nDanh sách thực tế: " .
            implode(', ', $actualCodes);

        echo "\nSố lớp hiển thị: " .
            count($actualCodes) . "\n";
    }
        // TC_RG06_01: Hủy đăng ký thành công
    public function test_rg06_01_cancel_registration_successfully(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy sinh viên và lớp học phần
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'BG101-01'
        )->firstOrFail();

        // Thiết lập thời hạn hủy hợp lệ
        $section->term->update([
            'is_active' => true,
            'cancel_deadline' => now()->addDay(),
        ]);

        // Lấy đăng ký đang có hiệu lực
        $registration = Registration::where(
            'student_id', $user->student->id
        )->where(
            'section_id', $section->id
        )->where('status', 'active')
            ->firstOrFail();

        // Ghi nhận dữ liệu trước khi hủy
        $beforeStatus = $registration->status;
        $beforeCount = $section->activeRegistrations()->count();
        $beforeTotal = $section->registrations()->count();

        $this->assertSame('active', $beforeStatus);
        $this->assertNull($registration->cancelled_at);
        $this->assertSame(4, $beforeCount);

        // Gửi yêu cầu hủy đăng ký
        $response = $this->actingAs($user)
            ->from('/registrations')
            ->delete(
                route('registrations.destroy', $registration)
            );

        // Kiểm tra phản hồi
        $response->assertRedirect('/registrations');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đã hủy đăng ký và cập nhật học phí.'
        );

        // Tải lại dữ liệu từ database
        $registration->refresh();

        // Kiểm tra trạng thái sau khi hủy
        $this->assertSame(
            'cancelled',
            $registration->status
        );

        $this->assertNotNull($registration->cancelled_at);

        // Kiểm tra sĩ số sau khi hủy
        $afterCount = $section->activeRegistrations()->count();
        $afterTotal = $section->registrations()->count();

        $this->assertSame($beforeCount - 1, $afterCount);

        // Bản ghi vẫn được lưu để theo dõi lịch sử
        $this->assertSame($beforeTotal, $afterTotal);

        // Kiểm tra không còn đăng ký hiệu lực
        $this->assertDatabaseMissing('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nTrạng thái trước: " . $beforeStatus;
        echo "\nTrạng thái sau: " . $registration->status;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;
        echo "\nThời gian hủy: " . $registration->cancelled_at;
        echo "\nThông báo: " . session('success') . "\n";
    }
        // TC_RG06_02: Cập nhật hóa đơn sau khi hủy đăng ký
    public function test_rg06_02_update_invoice_after_cancel(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'BG101-01'
        )->firstOrFail();

        // Thiết lập thời hạn hủy hợp lệ
        $section->term->update([
            'is_active' => true,
            'cancel_deadline' => now()->addDay(),
        ]);

        // Lấy đăng ký có hiệu lực
        $registration = Registration::where(
            'student_id', $user->student->id
        )->where(
            'section_id', $section->id
        )->where('status', 'active')
            ->firstOrFail();

        // Lấy hóa đơn trước khi hủy
        $invoiceQuery = DB::table('invoices')
            ->where('student_id', $user->student->id)
            ->where('term_id', $section->term_id);

        $this->assertSame(1, $invoiceQuery->count());

        $beforeInvoice = $invoiceQuery->first();

        $this->assertNotNull($beforeInvoice);

        // Kiểm tra dữ liệu ban đầu
        $credits = (int) $section->course->credits;
        $pricePerCredit = 450000;

        $this->assertSame(6, $credits);
        $this->assertSame(0, (int) $user->student->credit_balance);
        $this->assertSame(6750000, (int) $beforeInvoice->total_amount);

        // Tính học phí mong đợi sau khi hủy
        $reducedFee = $credits * $pricePerCredit;

        $expectedAmount =
            (int) $beforeInvoice->total_amount - $reducedFee;

        // Gửi yêu cầu hủy đăng ký
        $response = $this->actingAs($user)
            ->from('/registrations')
            ->delete(
                route('registrations.destroy', $registration)
            );

        // Kiểm tra phản hồi
        $response->assertRedirect('/registrations');
        $response->assertSessionHasNoErrors();

        $response->assertSessionHas(
            'success',
            'Đã hủy đăng ký và cập nhật học phí.'
        );

        // Lấy hóa đơn sau khi hủy
        $this->assertSame(1, $invoiceQuery->count());

        $afterInvoice = $invoiceQuery->first();

        $this->assertNotNull($afterInvoice);

        // Kiểm tra đúng hóa đơn được cập nhật
        $this->assertSame(
            $beforeInvoice->id,
            $afterInvoice->id
        );

        // Đối chiếu học phí
        $this->assertSame(
            $expectedAmount,
            (int) $afterInvoice->total_amount
        );

        $this->assertSame('unpaid', $afterInvoice->status);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nMã hóa đơn: " . $afterInvoice->invoice_code;
        echo "\nSố tín chỉ hủy: " . $credits;
        echo "\nĐơn giá: " . $pricePerCredit . " VND";

        echo "\nHọc phí trước: " .
            $beforeInvoice->total_amount . " VND";

        echo "\nHọc phí giảm: " .
            $reducedFee . " VND";

        echo "\nHọc phí mong đợi: " .
            $expectedAmount . " VND";

        echo "\nHọc phí thực tế: " .
            $afterInvoice->total_amount . " VND";

        echo "\nTrạng thái: " . $afterInvoice->status . "\n";
    }
        // TC_RG06_03: Từ chối hủy đăng ký lần thứ hai
    public function test_rg06_03_reject_double_cancel(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'BG101-01'
        )->firstOrFail();

        // Thiết lập thời hạn hủy hợp lệ
        $section->term->update([
            'is_active' => true,
            'cancel_deadline' => now()->addDay(),
        ]);

        // Lấy đăng ký đang có hiệu lực
        $registration = Registration::where(
            'student_id', $user->student->id
        )->where(
            'section_id', $section->id
        )->where('status', 'active')
            ->firstOrFail();

        $beforeCount = $section->activeRegistrations()->count();

        // Bước 1: Hủy đăng ký lần đầu
        $firstResponse = $this->actingAs($user)
            ->from('/registrations')
            ->delete(
                route('registrations.destroy', $registration)
            );

        $firstResponse->assertRedirect('/registrations');
        $firstResponse->assertSessionHasNoErrors();

        $firstResponse->assertSessionHas(
            'success',
            'Đã hủy đăng ký và cập nhật học phí.'
        );

        $registration->refresh();

        $this->assertSame('cancelled', $registration->status);

        // Ghi nhận sĩ số sau lần hủy đầu tiên
        $firstCount = $section->activeRegistrations()->count();

        $this->assertSame($beforeCount - 1, $firstCount);

        // Ghi nhận hóa đơn sau lần hủy đầu tiên
        $invoiceQuery = DB::table('invoices')
            ->where('student_id', $user->student->id)
            ->where('term_id', $section->term_id);

        $firstInvoice = $invoiceQuery->first();

        $this->assertNotNull($firstInvoice);

        // Bước 2: Hủy lại cùng một đăng ký
        $secondResponse = $this->actingAs($user)
            ->from('/registrations')
            ->delete(
                route('registrations.destroy', $registration)
            );

        // Kiểm tra hệ thống từ chối
        $secondResponse->assertRedirect('/registrations');

        $secondResponse->assertSessionHasErrors([
            'registration' =>
                'REG_ALREADY_CANCELLED: Đăng ký đã được hủy trước đó.'
        ]);

        // Kiểm tra trạng thái không thay đổi
        $registration->refresh();

        $this->assertSame('cancelled', $registration->status);

        // Kiểm tra sĩ số không giảm thêm
        $secondCount = $section->activeRegistrations()->count();

        $this->assertSame($firstCount, $secondCount);

        // Kiểm tra hóa đơn không thay đổi
        $secondInvoice = $invoiceQuery->first();

        $this->assertNotNull($secondInvoice);

        $this->assertSame(
            (array) $firstInvoice,
            (array) $secondInvoice
        );

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nSĩ số ban đầu: " . $beforeCount;
        echo "\nSĩ số sau hủy lần 1: " . $firstCount;
        echo "\nSĩ số sau hủy lần 2: " . $secondCount;

        echo "\nHọc phí sau hủy lần 1: " .
            $firstInvoice->total_amount . " VND";

        echo "\nHọc phí sau hủy lần 2: " .
            $secondInvoice->total_amount . " VND";

        echo "\nTrạng thái cuối: " . $registration->status;

        echo "\nThông báo: " .
            session('errors')->first('registration') . "\n";
    }
        // TC_RG07_01: Thông báo khi đăng ký lớp đã đầy
    public function test_rg07_01_full_section_error_message(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Lấy sinh viên và lớp học phần
        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'HP102'
        )->firstOrFail();

        // Thiết lập điều kiện đăng ký
        $section->term->update([
            'is_active' => true,
            'open_at' => now()->subDay(),
            'close_at' => now()->addDay(),
        ]);

        $section->update([
            'status' => 'published',
        ]);

        // Kiểm tra lớp đã đầy
        $currentCount = $section->activeRegistrations()->count();

        $this->assertSame(
            (int) $section->capacity,
            $currentCount
        );

        // Kiểm tra sinh viên chưa đăng ký lớp này
        $this->assertDatabaseMissing('registrations', [
            'student_id' => $user->student->id,
            'section_id' => $section->id,
            'status' => 'active',
        ]);

        // Xác định thông báo mong đợi
        $expectedMessage = 'Lớp học phần đã đủ sĩ số.';

        // Gửi yêu cầu đăng ký
        $response = $this->actingAs($user)
            ->from('/sections')
            ->post(route('registrations.store', $section));

        // Kiểm tra chuyển hướng và thông báo lỗi
        $response->assertRedirect('/sections');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_CAPACITY_FULL: ' . $expectedMessage
        ]);

        // Lấy thông báo thực tế
        $actualMessage = session('errors')
            ->first('registration');

        // Truy cập trang sau khi chuyển hướng
        $sessionId = session()->getId();

        $page = $this->withCookie(
          config('session.cookie'),
           $sessionId
        )->get('/sections');

        echo "\nThông báo trong session: " . $actualMessage;

        echo "\nCó thông báo trên HTML: " .
        (str_contains($page->getContent(), $expectedMessage)
           ? 'Có' : 'Không') . "\n";

        $page->assertOk();

        // Kiểm tra thông báo xuất hiện trên trang
        $page->assertSeeText($expectedMessage);

        // Kiểm tra không xuất hiện thông báo thành công
        $page->assertDontSeeText(
            'Đăng ký học phần thành công.'
        );

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;

        echo "\nSĩ số: " . $currentCount .
            "/" . $section->capacity;

        echo "\nThông báo mong đợi: " .
            $expectedMessage;

        echo "\nThông báo thực tế trong session: " .
            $actualMessage;

        echo "\nThông báo xuất hiện trên trang: Có\n";
    }
        // TC_RG07_02: Thông báo khi hủy đăng ký quá hạn
    public function test_rg07_02_cancel_deadline_message(): void
    {
        $this->assertSame(
            'software_testing_lab_bai3',
            DB::connection()->getDatabaseName()
        );

        // Giả lập thời gian quá hạn hủy 1 giây
        $this->travelTo(
            \Illuminate\Support\Carbon::parse('2027-01-15 17:00:01')
        );

        $user = User::where('email', 'sv001@stl.test')
            ->firstOrFail();

        $section = CourseSection::where(
            'section_code', 'BG101-01'
        )->firstOrFail();

        // Thiết lập thời hạn hủy
        $section->term->update([
            'is_active' => true,
            'cancel_deadline' => '2027-01-15 17:00:00',
        ]);

        // Lấy đăng ký đang có hiệu lực
        $registration = Registration::where(
            'student_id', $user->student->id
        )->where(
            'section_id', $section->id
        )->where('status', 'active')
            ->firstOrFail();

        $beforeCount = $section->activeRegistrations()->count();

        // Xác định thông báo mong đợi
        $expectedMessage = 'Đã quá hạn hủy học phần.';

        // Gửi yêu cầu hủy đăng ký
        $response = $this->actingAs($user)
            ->from('/registrations')
            ->delete(
                route('registrations.destroy', $registration)
            );

        // Kiểm tra phản hồi
        $response->assertRedirect('/registrations');

        $response->assertSessionHasErrors([
            'registration' =>
                'REG_CANCEL_CLOSED: ' . $expectedMessage
        ]);

        $actualMessage = session('errors')
            ->first('registration');

        // Duy trì session khi chuyển hướng
        $sessionId = session()->getId();

        $page = $this->withCookie(
            config('session.cookie'),
            $sessionId
        )->get('/registrations');

        // Kiểm tra thông báo trên HTML
        $page->assertOk();
        $page->assertSeeText($expectedMessage);

        $page->assertDontSeeText(
            'Đã hủy đăng ký và cập nhật học phí.'
        );

        // Kiểm tra đăng ký vẫn còn hiệu lực
        $registration->refresh();

        $this->assertSame('active', $registration->status);
        $this->assertNull($registration->cancelled_at);

        // Kiểm tra sĩ số không thay đổi
        $afterCount = $section->activeRegistrations()->count();

        $this->assertSame($beforeCount, $afterCount);

        // In kết quả kiểm thử
        echo "\nMã lớp: " . $section->section_code;
        echo "\nThời điểm kiểm thử: " . now();

        echo "\nThời hạn hủy: " .
            $section->term->cancel_deadline;

        echo "\nTrạng thái: " . $registration->status;
        echo "\nSĩ số trước: " . $beforeCount;
        echo "\nSĩ số sau: " . $afterCount;

        echo "\nThông báo mong đợi: " .
            $expectedMessage;

        echo "\nThông báo thực tế: " .
            $actualMessage;

        echo "\nThông báo xuất hiện trên trang: Có\n";

        $this->travelBack();
    }
}