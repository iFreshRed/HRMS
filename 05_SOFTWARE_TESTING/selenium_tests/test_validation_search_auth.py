from selenium.webdriver.common.by import By


def test_employee_cannot_open_admin_roster(employee_driver, base_url):
    employee_driver.get(f"{base_url}/admin/roster")

    assert "403" in employee_driver.find_element(By.TAG_NAME, "body").text


def test_employee_can_edit_own_profile(employee_driver, base_url):
    employee_driver.get(f"{base_url}/profile")

    assert employee_driver.find_element(By.ID, "name").is_displayed()
    assert employee_driver.find_element(By.ID, "date_of_birth").is_displayed()


def test_profile_photo_control_accepts_png(employee_driver, base_url):
    employee_driver.get(f"{base_url}/profile")
    photo_input = employee_driver.find_element(By.ID, "profile_photo")

    assert photo_input.get_attribute("type") == "file"
    assert ".png" in photo_input.get_attribute("accept")


def test_public_registration_is_not_available(driver, base_url):
    driver.get(f"{base_url}/register")

    assert "404" in driver.find_element(By.TAG_NAME, "body").text
