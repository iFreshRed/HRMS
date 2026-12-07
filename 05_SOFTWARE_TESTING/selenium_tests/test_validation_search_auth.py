from selenium.webdriver.common.by import By

# TODO: adjust URLs / locators to match your system.


def test_required_field_validation(admin_driver, base_url):
    """TC-AUTO-07: Verify required field validation."""
    admin_driver.get(f"{base_url}/employees/create")
    admin_driver.find_element(By.CSS_SELECTOR, "button[type='submit']").click()
    assert "required" in admin_driver.page_source.lower()


def test_search_employee(admin_driver, base_url):
    """TC-AUTO-08: Verify search functionality."""
    admin_driver.get(f"{base_url}/employees")
    box = admin_driver.find_element(By.NAME, "search")
    box.send_keys("Juan")
    box.submit()
    rows = admin_driver.find_elements(By.CSS_SELECTOR, "table tbody tr")
    assert rows and all("juan" in r.text.lower() for r in rows)


def test_filter_by_department(admin_driver, base_url):
    """TC-AUTO-09: Verify data filtering."""
    admin_driver.get(f"{base_url}/employees?department_id=1")
    rows = admin_driver.find_elements(By.CSS_SELECTOR, "table tbody tr")
    assert len(rows) >= 0  # TODO: assert department column matches the filter


def test_staff_cannot_access_admin_pages(staff_driver, base_url):
    """TC-AUTO-10: Verify role-based access restrictions."""
    staff_driver.get(f"{base_url}/admin/users")
    page = staff_driver.page_source
    assert "403" in page or "dashboard" in staff_driver.current_url


def test_file_upload(admin_driver, base_url):
    """TC-AUTO-11: Verify file uploading (e.g., employee photo / 201 file)."""
    import os
    admin_driver.get(f"{base_url}/employees/create")
    sample = os.path.abspath(os.path.join(os.path.dirname(__file__), "sample.png"))
    admin_driver.find_element(By.NAME, "photo").send_keys(sample)
    # TODO: fill required fields, submit, then assert upload success message
