from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait


def test_reports_dashboard_section_renders(admin_driver, base_url):
    admin_driver.get(f"{base_url}/dashboard#reports")
    main = WebDriverWait(admin_driver, 10).until(
        lambda browser: browser.find_element(By.TAG_NAME, "main")
    )

    assert "Reports" in main.text

