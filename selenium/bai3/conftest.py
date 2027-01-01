import os
import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC


# Địa chỉ website UniPortal
BASE_URL = "http://127.0.0.1:8000"


# Khởi tạo trình duyệt
@pytest.fixture
def driver():
    driver = webdriver.Chrome()
    driver.maximize_window()

    yield driver

    driver.quit()


# Đăng nhập tài khoản sinh viên mẫu
@pytest.fixture
def login(driver):
    driver.get(BASE_URL + "/login")

    wait = WebDriverWait(driver, 10)

        # Nhập tên đăng nhập
    wait.until(
        EC.visibility_of_element_located((By.NAME, "login"))
    ).send_keys(os.environ["UNIPORTAL_LOGIN"])

    # Nhập mật khẩu
    driver.find_element(
        By.NAME, "password"
    ).send_keys(os.environ["UNIPORTAL_PASSWORD"])

    # Nhấn nút đăng nhập
    driver.find_element(
        By.CSS_SELECTOR, '[data-testid="login-submit"]'
    ).click()

    # Chờ chuyển đến trang tổng quan
    wait.until(EC.url_contains("/dashboard"))

    return driver