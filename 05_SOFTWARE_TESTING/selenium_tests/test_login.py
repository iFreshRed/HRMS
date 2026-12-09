from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC

from conftest import do_login


def test_admin_login_redirects_to_dashboard(admin_driver):
    assert "/dashboard" in admin_driver.current_url


def test_employee_login_redirects_to_employee_workspace(employee_driver):
    assert "/employee" in employee_driver.current_url
    assert employee_driver.find_element(By.ID, "employeePageTitle").text == "My profile"


def test_invalid_login_shows_validation_message(driver, base_url, wait):
    do_login(driver, base_url, "invalid@example.test", "invalid-password")
    wait.until(EC.url_contains("/login"))
    assert "credentials" in driver.page_source.lower()


def test_admin_can_log_out(admin_driver, wait):
    admin_driver.find_element(By.ID, "profileMenuToggle").click()
    logout_button = admin_driver.find_element(
        By.CSS_SELECTOR, "#profileDropdown button[type='submit']"
    )
    wait.until(EC.element_to_be_clickable(logout_button))
    logout_button.click()
    wait.until(EC.url_contains("/login"))
