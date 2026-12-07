import time
from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC

# TODO: adjust URLs / locators to match your Employee Management module.
EMPLOYEES_URL = "/employees"


def _unique_email():
    return f"test.{int(time.time())}@example.com"


def test_add_employee(admin_driver, base_url, wait):
    """TC-AUTO-04: Verify adding a new record."""
    admin_driver.get(f"{base_url}{EMPLOYEES_URL}/create")
    admin_driver.find_element(By.NAME, "first_name").send_keys("Juan")
    admin_driver.find_element(By.NAME, "last_name").send_keys("Dela Cruz")
    admin_driver.find_element(By.NAME, "email").send_keys(_unique_email())
    admin_driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    wait.until(EC.url_contains(EMPLOYEES_URL))
    assert "Dela Cruz" in admin_driver.page_source


def test_update_employee(admin_driver, base_url, wait):
    """TC-AUTO-05: Verify updating an existing record."""
    admin_driver.get(f"{base_url}{EMPLOYEES_URL}")
    admin_driver.find_element(By.CSS_SELECTOR, ".btn-edit").click()
    field = admin_driver.find_element(By.NAME, "last_name")
    field.clear()
    field.send_keys("Updated")
    admin_driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    wait.until(EC.url_contains(EMPLOYEES_URL))
    assert "Updated" in admin_driver.page_source


def test_delete_employee(admin_driver, base_url, wait):
    """TC-AUTO-06: Verify deleting a record."""
    admin_driver.get(f"{base_url}{EMPLOYEES_URL}")
    rows_before = len(admin_driver.find_elements(By.CSS_SELECTOR, "table tbody tr"))
    admin_driver.find_element(By.CSS_SELECTOR, ".btn-delete").click()
    admin_driver.switch_to.alert.accept()  # remove if you use a modal instead
    admin_driver.get(f"{base_url}{EMPLOYEES_URL}")
    rows_after = len(admin_driver.find_elements(By.CSS_SELECTOR, "table tbody tr"))
    assert rows_after == rows_before - 1
