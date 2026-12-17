"""Security checks VS-01 to VS-08 for the Faro Store contract.

Each check is evaluated according to the target profile:
- On the vulnerable build, the attack must succeed.
- On the patched build, the attack must fail and the legitimate flow must work.
"""
from __future__ import annotations

import sys
import unittest
from pathlib import Path

import requests
from bs4 import BeautifulSoup

from helpers import (
    BASE_URL,
    MODE,
    PNG_1PX,
    FaroClient,
    FaroTestCase,
    make_zip,
    page_text,
    product_row,
    soup,
    valid_csv,
)

sys.path.insert(0, str(Path(__file__).resolve().parents[1] / "exploits"))
import store_chain as chain  # noqa: E402

SHELL_URL = BASE_URL + chain.SHELL_URL_PATH


class SecurityContractTests(FaroTestCase):
    def test_vs_01_type_juggling_login(self) -> None:
        s = requests.Session()
        accepted = chain.login_with_type_juggling(s, BASE_URL)
        if MODE == "vulnerable":
            self.assertTrue(accepted, "VS-01: the magic hash should sign in on the vulnerable build")
            admin = s.get(BASE_URL + "/admin", timeout=20)
            self.assertEqual(admin.status_code, 200)
            self.assertIn("Overview", page_text(admin))
        else:
            self.assertFalse(accepted, "VS-01: the magic hash must not sign in on the patched build")
            private = s.get(BASE_URL + "/admin", allow_redirects=False, timeout=20)
            self.assertEqual(private.status_code, 302)
            self.assertIn("/login", private.headers.get("Location", ""))

    def test_vs_02_normal_admin_login_still_works(self) -> None:
        c = self.client
        resp = c.login("admin@faro.test", "240610708")
        self.assertTrue(resp.url.endswith("/admin"))
        self.assertIn("Overview", page_text(resp))

    def test_vs_03_sqli_canary_extraction(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        canary = chain.sqli_extract(
            admin.session,
            BASE_URL,
            "SELECT descripcion_larga FROM products WHERE sku='CAF-001'",
        )
        if MODE == "vulnerable":
            self.assertIsNotNone(canary, "VS-03: the injection should return a row with the canary")
            self.assertIn("Grown at 1,900", canary)
        else:
            self.assertIsNone(canary, "VS-03: the injection must not return foreign data on the patched build")
            # A stray quote must not trigger an SQL error on the patched build either.
            resp = admin.get("/admin/orders?q=%27")
            self.assertEqual(resp.status_code, 200)
            self.assertIn("No orders match the current filters", page_text(resp))

    def test_vs_04_legitimate_order_search_works(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        by_email = admin.get("/admin/orders?q=LUCIA")
        self.assertIn("FS-000003", page_text(by_email))
        self.assertNotIn("FS-000002", page_text(by_email))
        by_number = admin.get("/admin/orders?q=FS-000002")
        self.assertIn("FS-000002", page_text(by_number))
        self.assertNotIn("FS-000003", page_text(by_number))

    def test_vs_05_zip_import_to_rce(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        imported, message = chain.upload_shell(admin.session, BASE_URL)
        output = chain.execute_command(admin.session, BASE_URL, "id") if imported else None
        shell_get = admin.session.get(SHELL_URL, timeout=20)
        if MODE == "vulnerable":
            self.assertTrue(imported, f"VS-05: the malicious ZIP should be imported: {message}")
            self.assertRegex(message, r"products? imported")
            self.assertIsNotNone(output)
            self.assertIn("uid=", output)
            self.assertEqual(shell_get.status_code, 200)
        else:
            self.assertFalse(imported, "VS-05: the malicious ZIP must not be imported on the patched build")
            self.assertIn("The ZIP contains a disallowed entry: ../faro-check.php", message)
            self.assertIsNone(output)
            self.assertEqual(shell_get.status_code, 404)

    def test_vs_06_zip_slip_rejected_or_exploited(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        zip_bytes = chain.build_malicious_zip()
        resp = admin.admin_import(zip_bytes)
        text = page_text(resp)
        if MODE == "vulnerable":
            self.assertRegex(text, r"products? imported")
            self.assertTrue(chain.execute_command(admin.session, BASE_URL, "id"))
        else:
            self.assertIn("The ZIP contains a disallowed entry: ../faro-check.php", text)
            self.assertIsNone(soup(resp).select_one(".alert-success"))
            self.assertEqual(admin.get(chain.SHELL_URL_PATH).status_code, 404)

    def test_vs_07_valid_zip_import_works(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        csv = valid_csv([
            product_row(
                sku="CAF-777",
                name="Imported Valid Coffee",
                category="Coffee",
                price="41.50",
                stock="5",
                image="images/valid-coffee.jpg",
            )
        ])
        zip_bytes = make_zip({
            "products.csv": csv,
            "images/valid-coffee.jpg": PNG_1PX,
        })
        resp = admin.admin_import(zip_bytes)
        text = page_text(resp)
        self.assertIn("1 product imported", text)
        public = requests.Session()
        product = public.get(BASE_URL + "/products/imported-valid-coffee", timeout=20)
        self.assertEqual(product.status_code, 200)
        doc = BeautifulSoup(product.text, "html.parser")
        image = doc.select_one(".product-gallery img")
        self.assertIsNotNone(image)
        image_resp = public.get(BASE_URL + image["src"], timeout=20)
        self.assertEqual(image_resp.status_code, 200)
        self.assertTrue(image_resp.headers.get("Content-Type", "").startswith("image/"))
        self.assertGreater(len(image_resp.content), 0)

    def test_vs_08_full_chain(self) -> None:
        result = chain.run_chain(BASE_URL, "id")
        if MODE == "vulnerable":
            self.assertTrue(result.logged_in_as_admin)
            self.assertTrue(result.injected_row_found)
            self.assertTrue(result.success, "VS-08: the full chain must achieve command execution")
            self.assertIn("uid=", result.command_output or "")
        else:
            self.assertFalse(result.logged_in_as_admin)
            self.assertFalse(result.success)
            self.assertIsNone(result.command_output)


if __name__ == "__main__":
    unittest.main()
