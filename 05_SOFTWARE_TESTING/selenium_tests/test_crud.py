from selenium.webdriver.common.by import By


def test_admin_can_open_employee_account_form(admin_driver, base_url):
    admin_driver.get(f"{base_url}/admin/employees/create")

    assert admin_driver.find_element(By.TAG_NAME, "h1").text == "Add employee"
    for field in ("firstName", "lastName", "email", "employeeNo", "department", "password"):
        assert admin_driver.find_element(By.ID, field).get_attribute("required") is not None


def test_admin_can_open_roster_management(admin_driver, base_url):
    admin_driver.get(f"{base_url}/admin/roster/manage")

    assert "Manage shifts" in admin_driver.find_element(By.TAG_NAME, "main").text
    assert admin_driver.find_element(By.ID, "user_id").is_displayed()


def test_roster_calendar_is_reachable(admin_driver, wait):
    admin_driver.find_element(By.LINK_TEXT, "Roster / Shifts").click()
    wait.until(lambda browser: browser.current_url.endswith("/admin/roster"))

    assert "Main Roster" in admin_driver.find_element(By.TAG_NAME, "main").text
