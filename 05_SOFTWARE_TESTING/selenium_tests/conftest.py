import os

import pytest
from selenium import webdriver
from selenium.webdriver.chrome.options import Options
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait


BASE_URL = os.getenv("HRMS_BASE_URL", "http://127.0.0.1:8000").rstrip("/")


def _credentials(role):
    if os.getenv("HRMS_E2E_ENABLED") != "1":
        pytest.skip("Set HRMS_E2E_ENABLED=1 only for an isolated test environment.")

    email = os.getenv(f"HRMS_{role}_EMAIL")
    password = os.getenv(f"HRMS_{role}_PASSWORD")
    if not email or not password:
        pytest.skip(f"Set HRMS_{role}_EMAIL and HRMS_{role}_PASSWORD.")

    return email, password


@pytest.fixture
def base_url():
    return BASE_URL


@pytest.fixture
def admin_credentials():
    return _credentials("ADMIN")


@pytest.fixture
def employee_credentials():
    return _credentials("EMPLOYEE")


@pytest.fixture
def driver():
    if os.getenv("HRMS_E2E_ENABLED") != "1":
        pytest.skip("Set HRMS_E2E_ENABLED=1 only for an isolated test environment.")

    options = Options()
    options.add_argument("--window-size=1440,1000")
    if os.getenv("HRMS_HEADLESS", "1") == "1":
        options.add_argument("--headless=new")

    browser = webdriver.Chrome(options=options)
    browser.implicitly_wait(3)
    try:
        yield browser
    finally:
        browser.quit()


@pytest.fixture
def wait(driver):
    return WebDriverWait(driver, 10)


def do_login(driver, base_url, email, password):
    driver.get(f"{base_url}/login")
    driver.find_element(By.NAME, "email").send_keys(email)
    driver.find_element(By.NAME, "password").send_keys(password)
    driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()


@pytest.fixture
def admin_driver(admin_credentials, driver, base_url, wait):
    do_login(driver, base_url, *admin_credentials)
    wait.until(EC.url_contains("/dashboard"))
    return driver


@pytest.fixture
def employee_driver(employee_credentials, driver, base_url, wait):
    do_login(driver, base_url, *employee_credentials)
    wait.until(EC.url_contains("/employee"))
    return driver
