from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait


def test_reports_dashboard_section_renders(admin_driver, base_url):
    admin_driver.get(f"{base_url}/dashboard#reports")
    main = WebDriverWait(admin_driver, 10).until(
        lambda browser: browser.find_element(By.TAG_NAME, "main")
    )

    assert "Reports" in main.text


def test_admin_can_preview_print_and_export_a_report(admin_driver, base_url):
    admin_driver.get(f"{base_url}/dashboard#reports")
    wait = WebDriverWait(admin_driver, 10)

    view_button = wait.until(
        lambda browser: browser.find_element(
            By.CSS_SELECTOR,
            '[data-action="report-view"][data-name="Employee masterlist"]',
        )
    )
    view_button.click()
    report_modal = wait.until(
        lambda browser: browser.find_element(By.ID, "reportPreviewModal")
    )
    wait.until(lambda browser: report_modal.is_displayed())
    assert "Employee masterlist" in report_modal.text
    assert "Employee" in report_modal.find_element(By.TAG_NAME, "table").text

    admin_driver.execute_script(
        """
        window.__printRequested = false;
        window.print = () => { window.__printRequested = true; };
        """
    )
    report_modal.find_element(By.CSS_SELECTOR, ".close-modal").click()
    admin_driver.find_element(
        By.CSS_SELECTOR,
        '[data-action="print-report"][data-name="Employee masterlist"]',
    ).click()
    wait.until(
        lambda browser: browser.execute_script(
            "return window.__printRequested === true"
        )
    )
    assert report_modal.is_displayed()

    admin_driver.execute_script(
        """
        window.__downloadName = null;
        window.__downloadBlob = null;
        URL.createObjectURL = blob => {
            window.__downloadBlob = blob;
            return 'blob:test-csv';
        };
        URL.revokeObjectURL = () => {};
        HTMLAnchorElement.prototype.click = function () {
            if (this.download) window.__downloadName = this.download;
        };
        """
    )
    report_modal.find_element(By.CSS_SELECTOR, ".close-modal").click()
    admin_driver.find_element(
        By.CSS_SELECTOR,
        '[data-action="export-report"][data-name="Employee masterlist"]',
    ).click()
    wait.until(
        lambda browser: browser.execute_script(
            "return window.__downloadName === 'employee-masterlist.csv'"
        )
    )
    assert admin_driver.execute_script("return window.__downloadBlob.size") > 0

