"""Appearance and keyboard regressions. Requires the existing Python Playwright installation.

Run against the local development server or a disposable browser-audit database:
  BROWSER_BASE_URL=http://127.0.0.1:8000 \
  BROWSER_CREDENTIALS_FILE=/absolute/path/to/private-role-credentials.json \
  python3 tests/browser_accessibility.py

The credential file must be owned by the current user with mode 0600 (or stricter).
It contains a roles object mapping explicit role names to email/password fields.
Alternatively supply both ADMIN_EMAIL and ADMIN_PASSWORD for the super-admin tests.
"""

import json
import os
import re
import unittest
from pathlib import Path

from playwright.sync_api import expect, sync_playwright


def load_staff_credentials(role, fixtures=None):
    """Read explicitly supplied credentials without a privileged-account fallback."""
    source = os.environ.get("BROWSER_CREDENTIALS_FILE")
    role_data = None
    if source:
        path = Path(source)
        metadata = path.lstat()
        if path.is_symlink() or not path.is_file() or metadata.st_uid != os.getuid() or metadata.st_mode & 0o077:
            raise RuntimeError("Browser credential files must be private, owner-readable regular files.")
        try:
            role_data = json.loads(path.read_text()).get("roles", {})
        except (ValueError, AttributeError):
            raise RuntimeError("Invalid private browser credential file.") from None
    elif fixtures and fixtures.get("roles"):
        path = Path(os.environ["BROWSER_FIXTURES"])
        metadata = path.lstat()
        if path.is_symlink() or metadata.st_uid != os.getuid() or metadata.st_mode & 0o077:
            raise RuntimeError("Embedded browser credentials require a private fixture file.")
        role_data = fixtures["roles"]
    if role_data is not None:
        credentials = role_data.get(role)
    elif role == "super_administrator":
        credentials = {"email": os.environ.get("ADMIN_EMAIL"), "password": os.environ.get("ADMIN_PASSWORD")}
    else:
        credentials = None
    if not isinstance(credentials, dict) or any(not isinstance(credentials.get(key), str) or not credentials[key].strip() for key in ("email", "password")):
        raise RuntimeError("Explicit browser credentials are required for the requested role.")
    return credentials


class AccessibleBrowserTest(unittest.TestCase):
    @classmethod
    def setUpClass(cls):
        cls.base = os.environ.get("BROWSER_BASE_URL", "http://127.0.0.1:8000").rstrip("/")
        cls.fixtures = json.loads(Path(os.environ["BROWSER_FIXTURES"]).read_text()) if os.environ.get("BROWSER_FIXTURES") else None
        cls.playwright = sync_playwright().start()
        cls.browser = cls.playwright.chromium.launch(executable_path=os.environ.get("CHROMIUM_PATH", "/usr/bin/chromium"), headless=True)

    @classmethod
    def tearDownClass(cls):
        cls.browser.close()
        cls.playwright.stop()

    def setUp(self):
        self.context = self.browser.new_context(viewport={"width": 1440, "height": 1000}, color_scheme="light", reduced_motion="reduce")
        self.page = self.context.new_page()
        self.errors = []
        self.page.on("pageerror", lambda error: self.errors.append(str(error)))

    def tearDown(self):
        self.assertEqual([], self.errors)
        self.context.close()

    def visit(self, path="/"):
        response = self.page.goto(self.base + path, wait_until="networkidle")
        self.assertEqual(200, response.status)

    def choose_option(self, label, page=None):
        target_page = page or self.page
        trigger = target_page.locator("[data-appearance-trigger]:visible").first
        menu = target_page.locator("[data-appearance-menu]:visible")
        if menu.count() == 0:
            trigger.click()
        target_page.locator("[data-appearance-menu]:visible").get_by_role("button", name=label, exact=True).click()
        if target_page.locator("[data-appearance-menu]:visible").count() > 0:
            target_page.keyboard.press("Escape")

    def assert_theme(self, theme):
        expect(self.page.locator("html")).to_have_class(re.compile(r"\bdark\b") if theme == "dark" else re.compile(r"^(?!.*\bdark\b).*$"))

    def staff_sign_in(self, role="super_administrator"):
        credentials = load_staff_credentials(role, self.fixtures)
        self.visit("/admin/login")
        self.page.get_by_label("Email address").fill(credentials["email"])
        self.page.locator("input[type=password]").fill(credentials["password"])
        self.page.get_by_role("button", name="Sign in", exact=True).click()
        self.page.wait_for_url(self.base + "/admin")
        self.page.wait_for_load_state("networkidle")

    def test_explicit_theme_persists_through_reload_and_public_admin_navigation(self):
        self.visit()
        navigation = self.page.get_by_role('navigation', name='Main navigation', exact=True)
        navigation.locator('summary').filter(has_text='Registration').click()
        expect(navigation.get_by_role('link', name='My certificates', exact=True)).to_be_visible()
        self.page.keyboard.press('Escape')
        self.choose_option("Dark")
        self.assert_theme("dark")
        self.page.reload(wait_until="networkidle")
        self.assert_theme("dark")
        self.visit("/trainings")
        self.assert_theme("dark")
        self.visit("/admin/login")
        self.assert_theme("dark")
        self.choose_option("Light")
        self.visit()
        self.assert_theme("light")

    def test_system_theme_tracks_os_but_explicit_choice_wins(self):
        self.visit()
        self.choose_option("System")
        self.page.emulate_media(color_scheme="dark")
        self.assert_theme("dark")
        self.page.emulate_media(color_scheme="light")
        self.assert_theme("light")
        self.choose_option("Dark")
        self.page.emulate_media(color_scheme="light")
        self.assert_theme("dark")

    def test_all_font_sizes_persist_between_public_and_filament(self):
        for label, size in [("Normal", "16px"), ("Large", "17.5px"), ("Extra large", "19px")]:
            self.visit()
            self.choose_option(label)
            expect(self.page.locator("html")).to_have_css("font-size", size)
            self.visit("/admin/login")
            expect(self.page.locator("html")).to_have_css("font-size", size)
            self.page.reload(wait_until="networkidle")
            expect(self.page.locator("html")).to_have_css("font-size", size)

    def test_native_filament_theme_events_and_other_tabs_stay_synchronized(self):
        self.visit()
        other = self.context.new_page()
        other.goto(self.base + "/admin/login", wait_until="networkidle")
        self.choose_option("Dark")
        expect(other.locator("html")).to_have_class(re.compile(r"\bdark\b"))
        other.evaluate("window.dispatchEvent(new CustomEvent('theme-changed', {detail:'light'}))")
        self.assert_theme("light")
        self.choose_option("Extra large")
        expect(other.locator("html")).to_have_css("font-size", "19px")
        other.close()

    def test_denied_storage_and_invalid_saved_values_leave_controls_usable(self):
        self.context.add_init_script("Object.defineProperty(window, 'localStorage', {get(){throw new DOMException('Storage denied', 'SecurityError')}, configurable:true})")
        self.visit()
        self.choose_option("Dark")
        self.assert_theme("dark")
        self.visit("/admin/login")
        self.choose_option("Extra large")
        expect(self.page.locator("html")).to_have_css("font-size", "19px")
        self.choose_option("Dark")
        self.assert_theme("dark")
        self.page.evaluate("localStorage.setItem('training:font-size','invalid');localStorage.setItem('filament:theme:mode','invalid')")
        self.page.reload(wait_until="networkidle")
        expect(self.page.locator("html")).to_have_css("font-size", "16px")

    def test_mobile_menu_escape_skip_link_and_extra_large_text_reflow(self):
        self.page.set_viewport_size({"width": 390, "height": 844})
        self.visit()
        self.page.keyboard.press("Tab")
        expect(self.page.get_by_role("link", name="Skip to content")).to_be_focused()
        self.page.keyboard.press("Enter")
        expect(self.page.locator("#main-content")).to_be_focused()
        menu = self.page.get_by_role("button", name="Menu", exact=True)
        menu.click()
        navigation = self.page.get_by_role('navigation', name='Main navigation', exact=True)
        expect(navigation).to_be_visible()
        self.page.keyboard.press("Escape")
        expect(menu).to_be_focused()
        expect(navigation).to_be_hidden()
        self.choose_option("Extra large")
        self.assertLessEqual(self.page.evaluate("document.documentElement.scrollWidth"), 391)
        menu.click()
        navigation.locator('summary').filter(has_text='Programmes').click()
        navigation.get_by_role("link", name="Browse training courses", exact=True).click()
        expect(self.page.get_by_role("heading", name="Training courses", exact=True)).to_be_visible()

    def test_livewire_filters_preserve_theme_font_and_keyboard_focus(self):
        self.visit("/trainings")
        self.choose_option("Dark")
        self.choose_option("Large")
        search = self.page.get_by_label("Course name or topic", exact=True)
        search.fill("No matching synthetic browser course")
        expect(self.page.get_by_role("heading", name="No programmes match your search.")).to_be_visible()
        expect(search).to_be_focused()
        self.assert_theme("dark")
        expect(self.page.locator("html")).to_have_css("font-size", "17.5px")
        self.page.get_by_role("button", name="Clear filters", exact=True).click()
        expect(search).to_have_value("")

    def test_authorized_admin_navigation_is_unique_and_theme_survives_navigation(self):
        self.staff_sign_in()
        self.choose_option("Dark")
        sidebar = self.page.locator(".fi-sidebar")
        links = sidebar.locator("a[href]").evaluate_all("els=>els.filter(e=>e.getClientRects().length).map(e=>e.href)")
        self.assertEqual(len(links), len(set(links)))
        sidebar.get_by_role("link", name="Training Programmes", exact=True).click()
        self.page.wait_for_url(self.base + "/admin/trainings")
        self.assert_theme("dark")
        expect(self.page.locator(".fi-ta-filters-above-content-ctn")).to_be_visible()
        self.choose_option("Extra large")
        self.page.set_viewport_size({"width": 390, "height": 844})
        self.assertLessEqual(self.page.evaluate("document.documentElement.scrollWidth"), 391)
        region = self.page.locator('.fi-ta-content-ctn[data-reading-scroll]').first
        region.focus()
        self.page.keyboard.press('ArrowRight')
        self.page.wait_for_function("document.querySelector('.fi-ta-content-ctn[data-reading-scroll]').scrollLeft > 0")

    def test_finance_navigation_keeps_unauthorized_training_actions_hidden(self):
        self.staff_sign_in("finance_staff")
        sidebar = self.page.locator(".fi-sidebar")
        expect(sidebar.get_by_role("link", name="Payments", exact=True)).to_be_visible()
        expect(sidebar.get_by_role("link", name="Training Programmes", exact=True)).to_have_count(0)
        expect(self.page.get_by_role("link", name="Add new training", exact=True)).to_have_count(0)


if __name__ == "__main__":
    unittest.main(verbosity=2)
