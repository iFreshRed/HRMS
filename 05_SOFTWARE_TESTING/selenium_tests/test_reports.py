from selenium.webdriver.common.by import By


def test_report_generation(admin_driver, base_url):
    """TC-AUTO-12: Verify report generation."""
    # TODO: adjust URL to your Reports module
    admin_driver.get(f"{base_url}/reports/attendance")
    admin_driver.find_element(By.ID, "generate-report").click()
    assert "report" in admin_driver.page_source.lower()
