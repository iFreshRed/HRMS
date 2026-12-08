import pytest
from selenium import webdriver
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait
from selenium.webdriver.support import expected_conditions as EC

BASE_URL = "http://localhost:8000"
ADMIN_EMAIL = "admin@example.com"
ADMIN_PASSWORD = "password"
STAFF_EMAIL = "staff@example.com"
STAFF_PASSWORD = "password"


@pytest.fixture
def base_url():
    return BASE_URL


@pytest.fixture
def driver():
    browser = webdriver.Chrome()
    browser.implicitly_wait(5)
    yield browser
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
def admin_driver(driver, base_url, wait):
    do_login(driver, base_url, ADMIN_EMAIL, ADMIN_PASSWORD)
    wait.until(EC.url_contains("dashboard"))
    return driver


@pytest.fixture
def staff_driver(driver, base_url, wait):
    do_login(driver, base_url, STAFF_EMAIL, STAFF_PASSWORD)
    wait.until(EC.url_contains("dashboard"))
    return driver
