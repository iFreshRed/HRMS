from selenium.webdriver.common.by import By
from selenium.webdriver.support import expected_conditions as EC
from selenium.webdriver.support.ui import WebDriverWait


def test_reports_dashboard_section_renders(admin_driver, base_url):
    admin_driver.get(f"{base_url}/dashboard#reports")
    wait = WebDriverWait(admin_driver, 10)
    main = wait.until(
        EC.presence_of_element_located((By.TAG_NAME, "main"))
    )

    assert "Reports" in main.text


def _print_was_requested(browser):
    return browser.execute_script("return window.__printRequested === true")


def _download_was_started(browser):
    return browser.execute_script(
        "return window.__downloadName === 'employee-masterlist.csv'"
    )


def test_admin_can_preview_print_and_export_a_report(admin_driver, base_url):
    admin_driver.get(f"{base_url}/dashboard#reports")
    wait = WebDriverWait(admin_driver, 10)

    view_button_locator = (
        By.CSS_SELECTOR,
        '[data-action="report-view"][data-name="Employee masterlist"]',
    )
    view_button = wait.until(
        EC.element_to_be_clickable(view_button_locator)
    )
    view_button.click()

    report_modal = wait.until(
        EC.visibility_of_element_located((By.ID, "reportPreviewModal"))
    )
    assert "Employee masterlist" in report_modal.text
    assert "Employee" in report_modal.find_element(By.TAG_NAME, "table").text

    admin_driver.execute_script(
        """
        window.__printRequested = false;
        window.print = function () {
            window.__printRequested = true;
        };
        """
    )
    report_modal.find_element(By.CSS_SELECTOR, ".close-modal").click()
    admin_driver.find_element(
        By.CSS_SELECTOR,
        '[data-action="print-report"][data-name="Employee masterlist"]',
    ).click()
    wait.until(_print_was_requested)
    assert report_modal.is_displayed()

    admin_driver.execute_script(
        """
        window.__downloadName = null;
        window.__downloadBlob = null;
        URL.createObjectURL = function (blob) {
            window.__downloadBlob = blob;
            return 'blob:test-csv';
        };
        URL.revokeObjectURL = function () {};
        HTMLAnchorElement.prototype.click = function () {
            if (this.download) {
                window.__downloadName = this.download;
            }
        };
        """
    )
    report_modal.find_element(By.CSS_SELECTOR, ".close-modal").click()
    admin_driver.find_element(
        By.CSS_SELECTOR,
        '[data-action="export-report"][data-name="Employee masterlist"]',
    ).click()
    wait.until(_download_was_started)
    assert admin_driver.execute_script("return window.__downloadBlob.size") > 0

