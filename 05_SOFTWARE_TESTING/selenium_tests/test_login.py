from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from conftest import do_login, ADMIN_EMAIL, ADMIN_PASSWORD


def test_successful_login(driver, base_url, wait):
    """TC-AUTO-01: Verify successful login."""
    do_login(driver, base_url, ADMIN_EMAIL, ADMIN_PASSWORD)
    wait.until(EC.url_contains("dashboard"))
    assert "dashboard" in driver.current_url


def test_invalid_login(driver, base_url):
    """TC-AUTO-02: Verify invalid login credentials."""
    do_login(driver, base_url, "wrong@example.com", "wrongpass")
    assert "login" in driver.current_url
    assert "credentials" in driver.page_source.lower()


def test_logout(admin_driver, base_url, wait):
    """TC-AUTO-03: Verify logout functionality."""
    # TODO: adjust selectors to match your layout's logout control
    admin_driver.find_element(By.ID, "user-menu").click()
    admin_driver.find_element(By.ID, "logout-btn").click()
    wait.until(EC.url_contains("login"))
    assert "login" in admin_driver.current_url
