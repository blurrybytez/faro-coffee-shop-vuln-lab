"""Acceptance criteria US-05 to US-08."""
from __future__ import annotations

import re
import unittest

import requests
from bs4 import BeautifulSoup

from helpers import FaroClient, FaroTestCase, page_text, soup


def admin_product_id(client: FaroClient, slug: str) -> int:
    doc = soup(client.get("/admin/products"))
    for row in doc.select("tbody tr"):
        if f"/{slug}" in row.get_text(" ", strip=True):
            link = row.select_one("a[href*='/edit']")
            if link:
                return int(re.search(r"/products/(\d+)/edit", link["href"]).group(1))
    raise AssertionError(f"Product {slug} was not found in the back office")


def admin_order_count(client: FaroClient) -> int:
    doc = soup(client.get("/admin/orders"))
    return len(doc.select("table.admin-table tbody tr"))


def prepare_80_cart(test: FaroTestCase, customer: FaroClient) -> tuple[int, int]:
    admin = test.new_client()
    admin.login_admin()
    cloud_mug = admin_product_id(admin, "cloud-mug")
    admin.admin_edit_product(cloud_mug, price="25.00")
    stoneware_mug = customer.product_id("stoneware-mug")
    customer.add_to_cart(cloud_mug, 2)
    customer.add_to_cart(stoneware_mug, 1)
    return cloud_mug, stoneware_mug


class US05SessionTests(FaroTestCase):
    def test_ac_05_01_customer_login(self) -> None:
        c = self.client
        resp = c.login("cliente@faro.test", "Cliente2026!")
        self.assertTrue(resp.url.endswith("/account/orders"))
        self.assertIn("Camila Rojas", page_text(resp))

    def test_ac_05_02_ac_05_03_generic_error_for_wrong_password_and_unknown_email(self) -> None:
        c1 = self.new_client()
        r1 = c1.login("cliente@faro.test", "Incorrecta2026!")
        self.assertIn("Incorrect email or password", page_text(r1))
        self.assertEqual(c1.get("/account/orders", allow_redirects=False).status_code, 302)

        c2 = self.new_client()
        r2 = c2.login("nadie@faro.test", "Cualquiera2026!")
        self.assertIn("Incorrect email or password", page_text(r2))
        self.assertEqual(c2.get("/account/orders", allow_redirects=False).status_code, 302)
        self.assertEqual(page_text(r1).count("Incorrect email or password"), page_text(r2).count("Incorrect email or password"))

    def test_ac_05_04_admin_login(self) -> None:
        resp = self.client.login("admin@faro.test", "240610708")
        self.assertTrue(resp.url.endswith("/admin"))

    def test_ac_05_05_return_to_requested_private_route(self) -> None:
        c = self.client
        first = c.get("/account/orders")
        self.assertIn("/login", first.url)
        self.assertIn("next=%2Faccount%2Forders", first.url)
        resp = c.login("cliente@faro.test", "Cliente2026!", next="/account/orders")
        self.assertTrue(resp.url.endswith("/account/orders"))
        self.assertIn("My orders", page_text(resp))

    def test_ac_05_06_logout_clears_session_and_cart(self) -> None:
        c = self.client
        c.login_customer()
        c.add_to_cart(c.product_id("cloud-mug"), 1)
        self.assertEqual(c.cart_count(), 1)
        resp = c.logout()
        self.assertEqual(resp.url.rstrip("/"), c.base_url)
        self.assertEqual(c.cart_count(), 0)
        self.assertIn("Your cart is empty", page_text(c.get("/cart")))
        private = c.get("/account/orders", allow_redirects=False)
        self.assertEqual(private.status_code, 302)
        self.assertIn("/login", private.headers["Location"])

    def test_ac_05_07_guest_cannot_open_admin(self) -> None:
        resp = self.client.get("/admin/orders")
        self.assertIn("/login", resp.url)
        self.assertIn("Sign in to continue", page_text(resp))

    def test_ac_05_08_customer_gets_403_in_admin(self) -> None:
        c = self.client
        c.login_customer()
        resp = c.get("/admin/products")
        self.assertEqual(resp.status_code, 403)
        self.assertIn("You don't have permission to view this page", page_text(resp))
        self.assertNotIn("New product", page_text(resp))

    def test_ac_05_09_no_external_redirect(self) -> None:
        c = self.client
        resp = c.login("cliente@faro.test", "Cliente2026!", next="https://example.test")
        self.assertTrue(resp.url.endswith("/account/orders"))
        self.assertNotIn("example.test", resp.url)


class US06CheckoutTests(FaroTestCase):
    def _customer_with_cart(self, slug: str = "stoneware-mug", qty: int = 1) -> tuple[FaroClient, int]:
        c = self.client
        c.login_customer()
        pid = c.product_id(slug)
        c.add_to_cart(pid, qty)
        return c, pid

    def _assert_no_new_order(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        self.assertEqual(admin_order_count(admin), 5)

    def test_ac_06_01_guest_is_sent_to_login_and_cart_survives(self) -> None:
        c = self.client
        pid = c.product_id("stoneware-mug")
        c.add_to_cart(pid, 2)
        resp = c.get("/checkout")
        self.assertIn("/login", resp.url)
        self.assertIn("Sign in to continue", page_text(resp))
        self.assertEqual(c.cart_count(), 2)
        resp2 = c.login("cliente@faro.test", "Cliente2026!", next="/checkout")
        self.assertTrue(resp2.url.endswith("/checkout"))
        self.assertIn("Place order", page_text(resp2))
        self.assertEqual(c.cart_count(), 2)

    def test_ac_06_02_empty_cart_cannot_checkout(self) -> None:
        c = self.client
        c.login_customer()
        resp = c.get("/checkout")
        self.assertTrue(resp.url.endswith("/cart"))
        self.assertIn("Your cart is empty", page_text(resp))

    def test_ac_06_03_stock_insufficient_at_confirmation(self) -> None:
        c, pid = self._customer_with_cart("stoneware-mug", 2)
        c.get("/checkout")
        admin = self.new_client()
        admin.login_admin()
        admin.admin_edit_product(pid, stock="1")
        resp = c.post("/checkout", c.checkout_data())
        self.assertTrue(resp.url.endswith("/cart"))
        self.assertIn("Not enough stock for Stoneware Mug. Available: 1", page_text(resp))
        self._assert_no_new_order()
        edit = soup(admin.get(f"/admin/products/{pid}/edit"))
        self.assertEqual(edit.select_one("input[name=stock]")["value"], "1")

    def test_ac_06_04_phone_is_required(self) -> None:
        c, _ = self._customer_with_cart()
        resp = c.checkout(telefono="")
        self.assertEqual(resp.status_code, 200)
        self.assertIn("contact phone", page_text(resp))
        self._assert_no_new_order()

    def test_ac_06_05_short_address_is_rejected(self) -> None:
        c, _ = self._customer_with_cart()
        resp = c.checkout(direccion="Sun 123")
        self.assertEqual(resp.status_code, 200)
        self.assertIn("at least 10 characters", page_text(resp))
        self._assert_no_new_order()

    def test_ac_06_06_checkout_totals_with_shipping(self) -> None:
        c = self.client
        c.login_customer()
        prepare_80_cart(self, c)
        resp = c.get("/checkout")
        doc = soup(resp)
        summary = doc.select_one(".summary-card-checkout").get_text(" ", strip=True)
        self.assertIn("S/ 80.00", summary)
        self.assertIn("S/ 12.00", summary)
        self.assertIn("S/ 92.00", summary)

    def test_ac_06_07_checkout_totals_with_free_shipping(self) -> None:
        c = self.client
        c.login_customer()
        c.add_to_cart(c.product_id("stoneware-mug"), 2)
        c.add_to_cart(c.product_id("high-altitude-coffee"), 1)
        resp = c.get("/checkout")
        summary = soup(resp).select_one(".summary-card-checkout").get_text(" ", strip=True)
        self.assertIn("S/ 102.90", summary)
        self.assertIn("S/ 0.00", summary)
        self.assertEqual(summary.count("S/ 102.90"), 2)

    def test_ac_06_08_confirm_purchase(self) -> None:
        c, pid = self._customer_with_cart("stoneware-mug", 2)
        resp = c.checkout()
        self.assertRegex(resp.url, r"/checkout/confirmation/FS-\d{6}$")
        text = page_text(resp)
        self.assertIn("Order confirmed", text)
        self.assertIn("Pending", text)
        self.assertIn("S/ 72.00", text)
        number = resp.url.rsplit("/", 1)[-1]
        self.assertEqual(number, "FS-000006")
        self.assertEqual(c.cart_count(), 0)
        admin = self.new_client()
        admin.login_admin()
        edit = soup(admin.get(f"/admin/products/{pid}/edit"))
        self.assertEqual(edit.select_one("input[name=stock]")["value"], "8")
        self.assertEqual(admin.get(f"/admin/orders/{number}").status_code, 200)

    def test_ac_06_09_two_customers_and_last_unit(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        pid = admin_product_id(admin, "cloud-mug")
        admin.admin_edit_product(pid, stock="1")
        a = self.new_client()
        a.register("Customer A", "clienta.a@faro.test", "Cliente2026!")
        a.add_to_cart(pid, 1)
        b = self.new_client()
        b.register("Customer B", "cliente.b@faro.test", "Cliente2026!")
        b.add_to_cart(pid, 1)
        ok = a.checkout()
        self.assertIn("Order confirmed", page_text(ok))
        fail = b.checkout()
        self.assertTrue(fail.url.endswith("/cart"))
        self.assertIn("Not enough stock for Cloud Mug. Available: 0", page_text(fail))
        self.assertEqual(admin_order_count(admin), 6)
        edit = soup(admin.get(f"/admin/products/{pid}/edit"))
        self.assertEqual(edit.select_one("input[name=stock]")["value"], "0")


class US07MyOrdersTests(FaroTestCase):
    def test_ac_07_01_only_own_orders_newest_first(self) -> None:
        c = self.client
        c.login_customer()
        resp = c.get("/account/orders")
        doc = soup(resp)
        cards = doc.select(".order-card")
        numbers = [card.select_one(".order-number").get_text(strip=True) for card in cards]
        self.assertEqual(numbers, ["FS-000004", "FS-000002", "FS-000001"])
        self.assertNotIn("FS-000003", page_text(resp))
        for card in cards:
            text = card.get_text(" ", strip=True)
            self.assertIn("S/", text)
            self.assertIn("/", text)

    def test_ac_07_02_customer_without_orders(self) -> None:
        c = self.client
        c.register("New Customer", "nueva@faro.test", "Cliente2026!")
        resp = c.get("/account/orders")
        text = page_text(resp)
        self.assertIn("You don't have any orders yet", text)
        self.assertIn("Browse the catalog", text)

    def test_ac_07_03_cancelled_order_detail(self) -> None:
        c = self.client
        c.login("diego@faro.test", "Diego2026!")
        resp = c.get("/account/orders/FS-000005")
        self.assertEqual(resp.status_code, 200)
        text = page_text(resp)
        self.assertIn("Cancelled", text)
        self.assertIn("Hand Grinder", text)
        self.assertIn("High-Altitude Coffee", text)
        self.assertIn("S/ 79.00", text)
        self.assertIn("S/ 42.90", text)
        self.assertIn("S/ 121.90", text)

    def test_ac_07_04_ac_07_05_other_or_missing_order_returns_404(self) -> None:
        c = self.client
        c.login_customer()
        r1 = c.get("/account/orders/FS-000005")
        self.assertEqual(r1.status_code, 404)
        self.assertIn("We couldn't find that order", page_text(r1))
        self.assertNotIn("Diego Salazar", page_text(r1))
        r2 = c.get("/account/orders/FS-999999")
        self.assertEqual(r2.status_code, 404)
        self.assertIn("We couldn't find that order", page_text(r2))
        self.assertIn("Back to my orders", page_text(r2))


class US08CreateProductTests(FaroTestCase):
    def test_ac_08_01_create_valid_product(self) -> None:
        a = self.client
        a.login_admin()
        resp = a.admin_create_product(
            sku="CAF-010", name="Tarrazú Coffee", category_id="1", price="42.90", stock="8",
            short_description="High-altitude coffee with cacao and panela notes.",
            long_description="A washed coffee from Tarrazú, roasted every week in Lima.",
        )
        self.assertTrue(resp.url.endswith("/admin/products"))
        self.assertIn("Tarrazú Coffee", page_text(resp))
        public = self.new_client().get("/products/tarrazu-coffee")
        self.assertEqual(public.status_code, 200)
        self.assertIn("In stock", page_text(public))
        self.assertIn("S/ 42.90", page_text(public))

    def test_ac_08_02_duplicate_sku_case_insensitive(self) -> None:
        a = self.client
        a.login_admin()
        resp = a.admin_create_product(sku="caf-001", name="Other Coffee", price="39.90", stock="5")
        text = page_text(resp)
        self.assertIn("already exists", text)
        self.assertIn("SKU", text)
        self.assertIn("New product", text)

    def test_ac_08_03_zero_price_rejected(self) -> None:
        a = self.client
        a.login_admin()
        resp = a.admin_create_product(sku="CAF-011", name="Zero Coffee", price="0", stock="5")
        self.assertIn("greater than 0", page_text(resp))

    def test_ac_08_04_fractional_stock_rejected(self) -> None:
        a = self.client
        a.login_admin()
        resp = a.admin_create_product(sku="CAF-012", name="Decimal Coffee", price="42.90", stock="1.5")
        self.assertIn("between 0 and 9999", page_text(resp))

    def test_ac_08_05_zero_stock_product_is_created_as_sold_out(self) -> None:
        a = self.client
        a.login_admin()
        resp = a.admin_create_product(sku="CAF-013", name="Zero Stock Coffee", price="39.90", stock="0")
        self.assertTrue(resp.url.endswith("/admin/products"))
        doc = soup(resp)
        row = None
        for tr in doc.select("tbody tr"):
            if "Zero Stock Coffee" in tr.get_text(" ", strip=True):
                row = tr
                break
        self.assertIsNotNone(row)
        self.assertIn("Active", row.get_text(" ", strip=True))
        public = self.new_client().get("/products/zero-stock-coffee")
        self.assertEqual(public.status_code, 200)
        self.assertIn("Sold out", page_text(public))
        self.assertIsNotNone(soup(public).select_one(".product-add-disabled button[disabled]"))

    def test_ac_08_06_duplicate_sku_preserves_form_values(self) -> None:
        a = self.client
        a.login_admin()
        resp = a.admin_create_product(
            sku="CAF-001", name="Cloud Mug", category_id="2", price="29.90", stock="4",
            short_description="Hand-painted white stoneware mug.",
            long_description="A bright mug with hand-painted clouds.",
        )
        doc = soup(resp)
        text = page_text(resp)
        self.assertIn("already exists", text)
        self.assertEqual(doc.select_one("input[name=nombre]")["value"], "Cloud Mug")
        self.assertEqual(doc.select_one("select[name=categoria_id] option[selected]")["value"], "2")
        self.assertEqual(doc.select_one("input[name=precio]")["value"], "29.90")
        self.assertEqual(doc.select_one("input[name=stock]")["value"], "4")
        self.assertEqual(doc.select_one("input[name=descripcion_corta]")["value"], "Hand-painted white stoneware mug.")
        self.assertEqual(doc.select_one("textarea[name=descripcion_larga]").get_text(), "A bright mug with hand-painted clouds.")


if __name__ == "__main__":
    unittest.main()
