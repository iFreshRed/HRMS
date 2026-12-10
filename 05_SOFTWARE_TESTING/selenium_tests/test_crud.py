from uuid import uuid4

from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select, WebDriverWait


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


def test_admin_can_create_update_search_filter_and_delete_employee(
    admin_driver, base_url
):
    wait = WebDriverWait(admin_driver, 10)
    token = uuid4().hex[:8]
    email = f"e2e-{token}@example.test"
    employee_number = f"E2E-{token.upper()}"

    admin_driver.get(f"{base_url}/admin/employees/create")
    admin_driver.find_element(By.ID, "firstName").send_keys(f"Automation {token}")
    admin_driver.find_element(By.ID, "lastName").send_keys("Account")
    admin_driver.find_element(By.ID, "email").send_keys(email)
    admin_driver.find_element(By.ID, "employeeNo").send_keys(employee_number)
    Select(admin_driver.find_element(By.ID, "department")).select_by_index(1)
    admin_driver.find_element(By.ID, "password").send_keys("test-password")
    admin_driver.find_element(By.ID, "password_confirmation").send_keys(
        "test-password"
    )
    admin_driver.find_element(
        By.CSS_SELECTOR, "form.employee-form button[type='submit']"
    ).click()
    wait.until(lambda browser: "Employee account created" in browser.page_source)

    admin_driver.get(f"{base_url}/dashboard#employees")
    row_selector = f'tr[data-searchable*="{email}"]'
    search = wait.until(
        lambda browser: browser.find_element(
            By.CSS_SELECTOR, "[data-workspace-search]"
        )
    )
    search.send_keys(email)
    row = wait.until(
        lambda browser: next(
            (
                row
                for row in browser.find_elements(By.CSS_SELECTOR, row_selector)
                if row.is_displayed()
            ),
            False,
        )
    )

    admin_driver.find_element(
        By.CSS_SELECTOR, 'button[role="combobox"][aria-label="Filter by status"]'
    ).click()
    admin_driver.find_element(
        By.CSS_SELECTOR, '.filter-select-option[data-value="Active"]'
    ).click()
    assert row.is_displayed()

    row.find_element(By.CSS_SELECTOR, '[data-action="edit-employee"]').click()
    wait.until(lambda browser: browser.find_element(By.ID, "employeeForm"))
    first_name = admin_driver.find_element(By.ID, "firstName")
    first_name.clear()
    first_name.send_keys(f"Updated {token}")
    admin_driver.find_element(
        By.CSS_SELECTOR, "#employeeForm button[type='submit']"
    ).click()
    wait.until(
        lambda browser: f"Updated {token} Account was updated successfully"
        in browser.find_element(By.ID, "toast").text
    )

    search = wait.until(
        lambda browser: browser.find_element(
            By.CSS_SELECTOR, "[data-workspace-search]"
        )
    )
    search.send_keys(email)
    row = wait.until(
        lambda browser: next(
            (
                row
                for row in browser.find_elements(By.CSS_SELECTOR, row_selector)
                if row.is_displayed()
            ),
            False,
        )
    )
    assert f"Updated {token} Account" in row.text

    admin_driver.execute_script("window.confirm = () => true")
    row.find_element(By.CSS_SELECTOR, '[data-action="delete-employee"]').click()
    wait.until(lambda browser: not browser.find_elements(By.CSS_SELECTOR, row_selector))


def test_employee_creation_rejects_missing_required_fields(admin_driver, base_url):
    wait = WebDriverWait(admin_driver, 10)
    admin_driver.get(f"{base_url}/admin/employees/create")
    form = admin_driver.find_element(By.CSS_SELECTOR, "form.employee-form")
    admin_driver.execute_script("arguments[0].noValidate = true", form)
    form.find_element(By.CSS_SELECTOR, "button[type='submit']").click()

    wait.until(
        lambda browser: browser.find_elements(By.CSS_SELECTOR, ".field-error")
    )
    assert "first name" in admin_driver.page_source.lower()
