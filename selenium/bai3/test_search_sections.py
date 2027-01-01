from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

# TC_CS02_01: Tìm kiếm theo mã lớp hợp lệ
def test_cs02_01_search_by_section_code(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Nhập mã lớp
    search_box = driver.find_element(By.NAME, "q")
    search_box.clear()
    search_box.send_keys("BG101-01")

    # Bước 3: Nhấn nút tìm kiếm
    driver.find_element(
        By.XPATH, "//button[normalize-space()='Tìm kiếm']"
    ).click()

    # Chụp màn hình kết quả
    driver.save_screenshot("TC_CS02_01.png")

    # In thông tin kiểm tra
    print("URL hiện tại:", driver.current_url)
    print("Tiêu đề trang:", driver.title)

    # Bước 4: Lấy danh sách mã lớp
    elements = driver.find_elements(
        By.CSS_SELECTOR, "tbody .course-code"
    )

    actual_codes = [element.text.strip() for element in elements]

    print("Kết quả thực tế:", actual_codes)

    # Bước 5: Đối chiếu kết quả
    assert actual_codes == ["BG101-01"]

 # TC_CS02_02: Tìm kiếm theo mã môn học
def test_cs02_02_search_by_course_code(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Nhập mã môn học
    search_box = driver.find_element(By.NAME, "q")
    search_box.clear()
    search_box.send_keys("BG101")

    # Bước 3: Nhấn nút tìm kiếm
    driver.find_element(
        By.XPATH, "//button[normalize-space()='Tìm kiếm']"
    ).click()

    # Chụp màn hình minh chứng
    driver.save_screenshot("TC_CS02_02.png")

    # Bước 4: Lấy danh sách kết quả
    elements = driver.find_elements(
        By.CSS_SELECTOR, "tbody .course-code"
    )

    actual_codes = [element.text.strip() for element in elements]

    print("Kết quả thực tế:", actual_codes)

    # Bước 5: Đối chiếu kết quả
    assert actual_codes == ["BG101-01"]   


# TC_CS02_03: Tìm kiếm theo tên môn học đầy đủ
def test_cs02_03_search_by_course_name(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Nhập tên môn học
    search_box = driver.find_element(By.NAME, "q")
    search_box.clear()
    search_box.send_keys("Kiểm thử phần mềm")

    # Bước 3: Nhấn nút tìm kiếm
    driver.find_element(
        By.XPATH, "//button[normalize-space()='Tìm kiếm']"
    ).click()

    # Chụp màn hình minh chứng
    driver.save_screenshot("TC_CS02_03.png")

    # Bước 4: Lấy kết quả tìm kiếm
    codes = driver.find_elements(
        By.CSS_SELECTOR, "tbody .course-code"
    )

    names = driver.find_elements(
        By.CSS_SELECTOR, "tbody td:first-child strong"
    )

    actual_codes = [e.text.strip() for e in codes]
    actual_names = [e.text.strip() for e in names]

    print("Mã lớp:", actual_codes)
    print("Tên môn:", actual_names)

    # Bước 5: Đối chiếu kết quả
    assert actual_codes == ["HP101"]
    assert actual_names == ["Kiểm thử phần mềm"]


# TC_CS02_04: Tìm kiếm theo một phần tên môn học
def test_cs02_04_search_by_partial_name(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Nhập từ khóa tìm kiếm
    search_box = driver.find_element(By.NAME, "q")
    search_box.clear()
    search_box.send_keys("Kiểm thử")

    # Bước 3: Nhấn nút tìm kiếm
    driver.find_element(
        By.XPATH, "//button[normalize-space()='Tìm kiếm']"
    ).click()

    # Chụp màn hình minh chứng
    driver.save_screenshot("TC_CS02_04.png")

    # Bước 4: Lấy danh sách kết quả
    codes = driver.find_elements(
        By.CSS_SELECTOR, "tbody .course-code"
    )

    names = driver.find_elements(
        By.CSS_SELECTOR, "tbody td:first-child strong"
    )

    actual_codes = [e.text.strip() for e in codes]
    actual_names = [e.text.strip() for e in names]

    print("Mã lớp:", actual_codes)
    print("Tên môn:", actual_names)
    print("Số lượng kết quả:", len(actual_codes))

    # Bước 5: Đối chiếu kết quả
    expected_codes = ["HP101", "HP201", "HP301"]

    assert sorted(actual_codes) == sorted(expected_codes)
    assert len(actual_names) == 3
    assert all("Kiểm thử" in name for name in actual_names)


# TC_CS02_05: Tìm kiếm với từ khóa không tồn tại
def test_cs02_05_search_no_result(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Nhập từ khóa không tồn tại
    search_box = driver.find_element(By.NAME, "q")
    search_box.clear()
    search_box.send_keys("XYZ999")

    # Bước 3: Nhấn nút tìm kiếm
    driver.find_element(
        By.XPATH, "//button[normalize-space()='Tìm kiếm']"
    ).click()

    # Chụp màn hình minh chứng
    driver.save_screenshot("TC_CS02_05.png")

    # Bước 4: Lấy kết quả tìm kiếm
    elements = driver.find_elements(
        By.CSS_SELECTOR, "tbody .course-code"
    )

    messages = driver.find_elements(
        By.CSS_SELECTOR, "tbody .empty"
    )

    actual_codes = [e.text.strip() for e in elements]
    actual_messages = [e.text.strip() for e in messages]

    print("Danh sách mã lớp:", actual_codes)
    print("Số lượng kết quả:", len(actual_codes))
    print("Thông báo:", actual_messages)

    # Bước 5: Đối chiếu kết quả
    assert len(actual_codes) == 0
    assert actual_messages == ["Không tìm thấy lớp phù hợp."]


# TC_CS02_06: Kiểm tra chức năng xóa bộ lọc
# TC_CS02_06: Kiểm tra chức năng xóa bộ lọc
def test_cs02_06_clear_filter(login):
    driver = login
    wait = WebDriverWait(driver, 10)

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Ghi nhận danh sách ban đầu
    elements = wait.until(
        EC.presence_of_all_elements_located(
            (By.CSS_SELECTOR, "tbody .course-code")
        )
    )

    initial_codes = [e.text.strip() for e in elements]

    print("Danh sách ban đầu:", initial_codes)

    assert len(initial_codes) > 1

    # Lưu phần tử của bảng cũ
    old_table = driver.find_element(By.TAG_NAME, "tbody")

    # Bước 3: Thực hiện tìm kiếm
    search_box = driver.find_element(By.NAME, "q")
    search_box.clear()
    search_box.send_keys("BG101-01")

    driver.find_element(
        By.XPATH, "//button[normalize-space()='Tìm kiếm']"
    ).click()

    # Chờ bảng cũ được thay thế
    wait.until(EC.staleness_of(old_table))

    # Lấy danh sách sau khi lọc
    elements = wait.until(
        EC.presence_of_all_elements_located(
            (By.CSS_SELECTOR, "tbody .course-code")
        )
    )

    filtered_codes = [e.text.strip() for e in elements]

    print("Danh sách sau khi lọc:", filtered_codes)

    assert filtered_codes == ["BG101-01"]

    driver.save_screenshot("TC_CS02_06_before.png")

    # Lưu bảng trước khi xóa lọc
    old_table = driver.find_element(By.TAG_NAME, "tbody")

    # Bước 4: Nhấn Xóa lọc
    wait.until(
        EC.element_to_be_clickable(
            (By.LINK_TEXT, "Xóa lọc")
        )
    ).click()

    # Chờ bảng kết quả tìm kiếm được thay thế
    wait.until(EC.staleness_of(old_table))

    # Bước 5: Lấy danh sách sau khi xóa lọc
    elements = wait.until(
        EC.presence_of_all_elements_located(
            (By.CSS_SELECTOR, "tbody .course-code")
        )
    )

    final_codes = [e.text.strip() for e in elements]

    search_value = driver.find_element(
        By.NAME, "q"
    ).get_attribute("value")

    print("Danh sách sau khi xóa lọc:", final_codes)
    print("Giá trị ô tìm kiếm:", search_value)

    driver.save_screenshot("TC_CS02_06_after.png")

    # Bước 6: Đối chiếu kết quả
    assert final_codes == initial_codes
    assert search_value == ""


    # ==========================================
# CS01 - HIỂN THỊ DANH SÁCH LỚP HỌC PHẦN
# ==========================================

# TC_CS01_01: Kiểm tra tên học kỳ tại tiêu đề
def test_cs01_01_display_semester(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Lấy tiêu đề trang
    headings = driver.find_elements(By.TAG_NAME, "h1")

    actual_heading = " ".join(
        element.text.strip() for element in headings
    )

    # Tên học kỳ mong đợi
    expected_semester = "Học kỳ 1 năm học 2026–2027"

    # Bước 3: Đếm số lần xuất hiện
    occurrence = actual_heading.count(expected_semester)

    print("Tiêu đề thực tế:", actual_heading)
    print("Học kỳ mong đợi:", expected_semester)
    print("Số lần xuất hiện:", occurrence)

    # Chụp ảnh minh chứng
    driver.save_screenshot("TC_CS01_01.png")

    # Bước 4: Đối chiếu kết quả
    assert occurrence == 1, (
        f"Tên học kỳ xuất hiện {occurrence} lần"
    )


    # TC_CS01_02: Kiểm tra đầy đủ thông tin lớp học phần
def test_cs01_02_display_section_information(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Lấy danh sách các dòng dữ liệu
    rows = driver.find_elements(
        By.CSS_SELECTOR, "tbody tr"
    )

    # Chụp ảnh minh chứng
    driver.save_screenshot("TC_CS01_02.png")

    # Kiểm tra danh sách có dữ liệu
    assert len(rows) > 0

    print("Tổng số dòng:", len(rows))

    # Bước 3: Kiểm tra thông tin từng lớp
    for row in rows:
        columns = row.find_elements(By.TAG_NAME, "td")

        assert len(columns) >= 5

        # Lấy mã lớp
        section_code = columns[0].find_element(
            By.CSS_SELECTOR, ".course-code"
        ).text.strip()

        # Lấy tên môn
        course_name = columns[0].find_element(
            By.TAG_NAME, "strong"
        ).text.strip()

        # Lấy mã môn
        course_info = columns[0].find_element(
            By.TAG_NAME, "small"
        ).text.strip()

        course_code = course_info.split("·")[0].strip()

        # Lấy các thông tin còn lại
        schedule = columns[1].text.strip()
        credits = columns[2].text.strip()
        capacity = columns[3].text.strip()
        status = columns[4].text.strip()

        # In kết quả kiểm tra
        print("----------------------------")
        print("Mã lớp:", section_code)
        print("Mã môn:", course_code)
        print("Tên môn:", course_name)
        print("Lịch học:", schedule)
        print("Tín chỉ:", credits)
        print("Sĩ số:", capacity)
        print("Trạng thái:", status)

        # Bước 4: Đối chiếu yêu cầu SRS
        assert section_code != "", "Thiếu mã lớp"
        assert course_code != "", "Thiếu mã môn"
        assert course_name != "", "Thiếu tên môn"
        assert schedule != "", "Thiếu lịch học"
        assert credits.isdigit(), "Tín chỉ không hợp lệ"

        assert len(capacity.split("/")) == 2
        assert all(
            value.strip().isdigit()
            for value in capacity.split("/")
        ), "Sĩ số không đúng định dạng"

        assert status in ["Còn chỗ", "Đã đầy"], (
            "Trạng thái không hợp lệ"
        )


        # TC_CS01_03: Kiểm tra trạng thái lớp theo sĩ số
def test_cs01_03_section_status(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Lấy danh sách lớp
    rows = driver.find_elements(
        By.CSS_SELECTOR, "tbody tr"
    )

    # Chụp ảnh minh chứng
    driver.save_screenshot("TC_CS01_03.png")

    assert len(rows) > 0

    # Khởi tạo biến đếm
    available_count = 0
    full_count = 0
    has_one_seat_left = False

    # Bước 3: Kiểm tra từng lớp
    for row in rows:
        columns = row.find_elements(By.TAG_NAME, "td")

        section_code = columns[0].find_element(
            By.CSS_SELECTOR, ".course-code"
        ).text.strip()

        capacity = columns[3].text.strip()
        actual_status = columns[4].text.strip()

        # Tách sĩ số hiện tại và tối đa
        current, maximum = map(int, capacity.split("/"))

        # Kiểm tra giới hạn sĩ số
        assert 0 <= current <= maximum, (
            f"Lớp {section_code} có sĩ số không hợp lệ"
        )

        # Xác định trạng thái mong đợi
        if current < maximum:
            expected_status = "Còn chỗ"
            available_count += 1
        else:
            expected_status = "Đã đầy"
            full_count += 1

        if current == maximum - 1:
            has_one_seat_left = True

        # In kết quả đối chiếu
        print(
            f"{section_code} | {capacity} | "
            f"Mong đợi: {expected_status} | "
            f"Thực tế: {actual_status}"
        )

        # Bước 4: So sánh kết quả
        assert actual_status == expected_status, (
            f"Lớp {section_code} hiển thị sai trạng thái"
        )

    # Kiểm tra dữ liệu có đủ hai giá trị biên
    assert has_one_seat_left, "Thiếu lớp còn đúng một chỗ"
    assert full_count > 0, "Thiếu lớp đã đầy"

    print("Tổng số lớp:", len(rows))
    print("Số lớp còn chỗ:", available_count)
    print("Số lớp đã đầy:", full_count)


    # ==========================================
# CS03 - KIỂM TRA TRẠNG THÁI NÚT ĐĂNG KÝ
# ==========================================

# TC_CS03_01: Kiểm tra lớp còn một chỗ
def test_cs03_01_available_registration_button(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Xác định dòng chứa lớp HP101
    row = driver.find_element(
        By.XPATH,
        "//tbody/tr[.//span[normalize-space()='HP101']]"
    )

    columns = row.find_elements(By.TAG_NAME, "td")

    # Bước 3: Lấy sĩ số và trạng thái
    capacity = columns[3].text.strip()
    status = columns[4].text.strip()

    # Bước 4: Xác định nút Đăng ký
    button = row.find_element(
        By.XPATH,
        ".//button[normalize-space()='Đăng ký']"
    )

    # Kiểm tra trạng thái nút
    is_enabled = button.is_enabled()

    # In kết quả kiểm thử
    print("Mã lớp: HP101")
    print("Sĩ số:", capacity)
    print("Trạng thái:", status)
    print("Nút đăng ký được kích hoạt:", is_enabled)

    # Chụp ảnh minh chứng
    driver.save_screenshot("TC_CS03_01.png")

    # Đối chiếu kết quả mong đợi
    assert capacity == "1/2", "Sĩ số không đúng dữ liệu ban đầu"

    assert status == "Còn chỗ", "Sai trạng thái lớp"

    assert is_enabled, (
        "Nút Đăng ký bị vô hiệu hóa khi lớp còn chỗ"
    )


    # TC_CS03_02: Kiểm tra nút Đăng ký khi lớp đã đầy
def test_cs03_02_full_registration_button(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Xác định dòng chứa lớp HP102
    row = driver.find_element(
        By.XPATH,
        "//tbody/tr[.//span[normalize-space()='HP102']]"
    )

    columns = row.find_elements(By.TAG_NAME, "td")

    # Bước 3: Lấy sĩ số và trạng thái lớp
    capacity = columns[3].text.strip()
    status = columns[4].text.strip()

    # Bước 4: Xác định nút Đăng ký
    button = row.find_element(
        By.XPATH,
        ".//button[normalize-space()='Đăng ký']"
    )

    # Kiểm tra trạng thái nút
    is_enabled = button.is_enabled()

    # In kết quả kiểm thử
    print("Mã lớp: HP102")
    print("Sĩ số:", capacity)
    print("Trạng thái:", status)
    print("Nút đăng ký được kích hoạt:", is_enabled)

    # Chụp ảnh minh chứng
    driver.save_screenshot("TC_CS03_02.png")

    # Đối chiếu kết quả mong đợi
    assert capacity == "2/2", "Sĩ số không đúng dữ liệu ban đầu"

    assert status == "Đã đầy", "Sai trạng thái lớp"

    assert not is_enabled, (
        "Nút Đăng ký vẫn được kích hoạt khi lớp đã đầy"
    )


    # TC_CS03_03: Kiểm tra lớp đầy sau khi tìm kiếm
def test_cs03_03_full_section_after_search(login):
    driver = login

    # Bước 1: Mở trang tìm lớp học phần
    driver.get("http://127.0.0.1:8000/sections")

    # Bước 2: Nhập mã lớp đã đầy
    search_box = driver.find_element(By.NAME, "q")
    search_box.clear()
    search_box.send_keys("HP102")

    # Bước 3: Nhấn nút tìm kiếm
    driver.find_element(
        By.XPATH, "//button[normalize-space()='Tìm kiếm']"
    ).click()

    # Chụp ảnh minh chứng
    driver.save_screenshot("TC_CS03_03.png")

    # Kiểm tra số lượng kết quả
    rows = driver.find_elements(
        By.CSS_SELECTOR, "tbody tr"
    )

    assert len(rows) == 1, "Số lượng kết quả không chính xác"

    # Bước 4: Lấy thông tin lớp học phần
    row = rows[0]
    columns = row.find_elements(By.TAG_NAME, "td")

    section_code = row.find_element(
        By.CSS_SELECTOR, ".course-code"
    ).text.strip()

    capacity = columns[3].text.strip()
    status = columns[4].text.strip()

    # Kiểm tra nút Đăng ký
    button = row.find_element(
        By.XPATH,
        ".//button[normalize-space()='Đăng ký']"
    )

    is_enabled = button.is_enabled()

    # In kết quả kiểm thử
    print("Số lượng kết quả:", len(rows))
    print("Mã lớp:", section_code)
    print("Sĩ số:", capacity)
    print("Trạng thái:", status)
    print("Nút đăng ký được kích hoạt:", is_enabled)

    # Đối chiếu kết quả mong đợi
    assert section_code == "HP102", "Sai mã lớp"
    assert capacity == "2/2", "Sai sĩ số"
    assert status == "Đã đầy", "Sai trạng thái lớp"

    assert not is_enabled, (
        "Nút Đăng ký vẫn được kích hoạt sau khi tìm kiếm lớp đầy"
    )