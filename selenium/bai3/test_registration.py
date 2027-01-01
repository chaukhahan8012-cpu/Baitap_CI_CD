from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC


# TC_RG05_01: Kiểm tra tên học kỳ trên tiêu đề
def test_rg05_01_display_current_semester(login):
    driver = login

    # Bước 1: Mở trang môn học đăng ký
    driver.get("http://127.0.0.1:8000/registrations")

    wait = WebDriverWait(driver, 10)

    # Bước 2: Lấy tiêu đề trang
    heading = wait.until(
        EC.visibility_of_element_located(
            (By.TAG_NAME, "h1")
        )
    )

    actual_title = heading.text.strip()

    # Bước 3: Xác định học kỳ mong đợi
    expected_semester = "Học kỳ 1 năm học 2026–2027"

    # Bước 4: Đếm số lần xuất hiện
    semester_count = actual_title.count(expected_semester)

    # Chụp ảnh minh chứng
    driver.save_screenshot("TC_RG05_01.png")

    # In kết quả kiểm thử
    print("Tiêu đề thực tế:", actual_title)
    print("Học kỳ mong đợi:", expected_semester)
    print("Số lần xuất hiện:", semester_count)

    # Bước 5: Đối chiếu kết quả
    assert "Môn học đăng ký" in actual_title
    assert semester_count == 1
