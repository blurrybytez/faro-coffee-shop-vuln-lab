"""Acceptance criteria US-01 to US-04."""
from __future__ import annotations

import re
import unittest

from bs4 import BeautifulSoup

from helpers import (
    FaroClient,
    FaroTestCase,
    page_text,
    product_info_from_catalog,
    soup,
)


def money(text: str) -> float:
    return float(re.sub(r"[^0-9.]", "", text))


def admin_products_doc(client: FaroClient) -> BeautifulSoup:
    client.login_admin()
    return soup(client.get("/admin/products"))


def admin_product_id(client: FaroClient, slug: str) -> int:
    doc = admin_products_doc(client)
    for row in doc.select("tbody tr"):
        if f"/{slug}" in row.get_text(" ", strip=True):
            link = row.select_one("a[href*='/edit']")
            if link:
                return int(re.search(r"/products/(\d+)/edit", link["href"]).group(1))
    raise AssertionError(f"Product {slug} was not found in the back office")


class US01CatalogTests(FaroTestCase):
    def test_ac_01_01_inactive_products_are_not_listed(self) -> None:
        c = self.client
        doc = soup(c.get("/products"))
        cards = doc.select(".product-card")
        self.assertEqual(len(cards), 12)
        text = doc.get_text(" ", strip=True)
        self.assertNotIn("Reserve Coffee 2025", text)
        self.assertNotIn("Retired Mug", text)

    def test_ac_01_02_category_with_all_products_inactive_shows_empty_state(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        for slug in ("coffee-mug-set", "faro-gift-box", "wooden-spoon-set"):
            pid = admin_product_id(admin, slug)
            admin.admin_set_active(pid, False)
        c = self.new_client()
        resp = c.get("/products?category=gifts")
        doc = soup(resp)
        self.assertEqual(doc.select(".product-card"), [])
        self.assertIn("No products match those filters", page_text(resp))

    def test_ac_01_03_search_ignores_case_and_accents(self) -> None:
        c = self.client
        resp = c.get("/products?q=COFFEE")
        info = product_info_from_catalog(resp.text, "high-altitude-coffee")
        self.assertIsNotNone(info)

    def test_ac_01_04_search_and_category_are_combined(self) -> None:
        c = self.client
        resp = c.get("/products?q=mug&category=table")
        doc = soup(resp)
        cards = doc.select(".product-card")
        titles = [card.select_one(".product-card-title").get_text(strip=True) for card in cards]
        self.assertIn("Stoneware Mug", titles)
        self.assertIn("Cloud Mug", titles)
        self.assertGreaterEqual(len(cards), 2)
        for card in cards:
            self.assertEqual(card.select_one(".product-cat").get_text(strip=True), "Table")

    def test_ac_01_05_ac_01_06_empty_state_and_clear_filters(self) -> None:
        c = self.client
        resp = c.get("/products?q=zzz")
        text = page_text(resp)
        self.assertIn("No products match those filters", text)
        doc = soup(resp)
        clear = doc.find("a", string=re.compile("Clear filters"))
        self.assertIsNotNone(clear)
        resp2 = c.get(clear["href"])
        self.assertEqual(len(soup(resp2).select(".product-card")), 12)

    def test_ac_01_07_out_of_stock_product_is_visible_without_add_button(self) -> None:
        c = self.client
        resp = c.get("/products")
        info = product_info_from_catalog(resp.text, "hand-grinder")
        self.assertIsNotNone(info)
        self.assertEqual(info["stock"], "Sold out")
        self.assertFalse(info["has_add"])
        self.assertEqual(info["price"], "S/ 79.00")

    def test_ac_01_08_sort_by_price_ascending(self) -> None:
        c = self.client
        doc = soup(c.get("/products?sort=price_asc"))
        prices = [money(node.get_text(strip=True)) for node in doc.select(".product-card .price")]
        self.assertEqual(len(prices), 12)
        self.assertEqual(prices, sorted(prices))


class US02ProductTests(FaroTestCase):
    def test_ac_02_01_available_product_detail(self) -> None:
        resp = self.client.get("/products/high-altitude-coffee")
        doc = soup(resp)
        self.assertEqual(resp.status_code, 200)
        self.assertEqual(doc.select_one(".product-title").get_text(strip=True), "High-Altitude Coffee")
        text = page_text(resp)
        self.assertIn("Coffee", text)
        self.assertIn("S/ 42.90", text)
        self.assertIn("In stock", text)
        button = doc.select_one("form[action='/cart/add'] button[type=submit]")
        self.assertIsNotNone(button)
        self.assertFalse(button.has_attr("disabled"))
        self.assertNotIn("12 units", text)

    def test_ac_02_02_inactive_product_returns_404(self) -> None:
        resp = self.client.get("/products/retired-mug")
        self.assertEqual(resp.status_code, 404)
        text = page_text(resp)
        self.assertIn("We couldn't find that product", text)
        self.assertIn("Back to the catalog", text)

    def test_ac_02_03_out_of_stock_detail_has_disabled_button(self) -> None:
        resp = self.client.get("/products/hand-grinder")
        doc = soup(resp)
        self.assertEqual(resp.status_code, 200)
        self.assertIn("Sold out", page_text(resp))
        self.assertIsNotNone(doc.select_one(".product-add-disabled button[disabled]"))
        self.assertIsNone(doc.select_one(".product-add form[action='/cart/add']"))

    def test_ac_02_04_ac_02_05_related_products(self) -> None:
        c = self.client
        resp = c.get("/products/high-altitude-coffee")
        doc = soup(resp)
        related = doc.select(".related .product-card")
        self.assertEqual(len(related), 4)
        for card in related:
            self.assertEqual(card.select_one(".product-cat").get_text(strip=True), "Coffee")
            self.assertNotEqual(card.select_one(".product-card-title").get_text(strip=True), "High-Altitude Coffee")

        admin = self.new_client()
        admin.login_admin()
        for slug in ("faro-gift-box", "wooden-spoon-set"):
            admin.admin_set_active(admin_product_id(admin, slug), False)
        resp2 = c.get("/products/coffee-mug-set")
        doc2 = soup(resp2)
        self.assertEqual(resp2.status_code, 200)
        self.assertEqual(doc2.select(".related"), [])


class US03CartTests(FaroTestCase):
    def test_ac_03_01_add_product(self) -> None:
        c = self.client
        pid = c.product_id("stoneware-mug")
        resp = c.add_to_cart(pid, 2, redirect="/products/stoneware-mug")
        self.assertEqual(resp.status_code, 200)
        self.assertEqual(c.cart_count(), 2)
        doc = soup(c.get("/cart"))
        line = doc.select_one(".cart-line")
        self.assertIn("Stoneware Mug", line.get_text(" ", strip=True))
        self.assertEqual(line.select_one("select[name=cantidad] option[selected]")["value"], "2")
        self.assertIn("S/ 60.00", line.select_one(".cart-line-total").get_text(" ", strip=True))

    def test_ac_03_02_maximum_ten_units(self) -> None:
        c = self.client
        pid = c.product_id("stoneware-mug")
        c.add_to_cart(pid, 10)
        resp = c.add_to_cart(pid, 1)
        self.assertIn("Maximum 10 units per product", page_text(resp))
        doc = soup(c.get("/cart"))
        self.assertEqual(doc.select_one("select[name=cantidad] option[selected]")["value"], "10")

    def test_ac_03_03_stock_limit(self) -> None:
        admin = self.new_client()
        admin.login_admin()
        pid = admin_product_id(admin, "cloud-mug")
        admin.admin_edit_product(pid, stock="3")
        c = self.new_client()
        resp = c.add_to_cart(pid, 4)
        self.assertIn("Only 3 units available", page_text(resp))
        self.assertEqual(c.cart_count(), 0)
        self.assertIn("Your cart is empty", page_text(c.get("/cart")))

    def test_ac_03_04_cart_survives_login(self) -> None:
        c = self.client
        mug = c.product_id("stoneware-mug")
        coffee = c.product_id("high-altitude-coffee")
        c.add_to_cart(mug, 2)
        c.add_to_cart(coffee, 1)
        c.login_customer()
        doc = soup(c.get("/cart"))
        lines = {line.select_one(".cart-line-body h2").get_text(strip=True): line.select_one("select[name=cantidad] option[selected]")["value"] for line in doc.select(".cart-line")}
        self.assertEqual(lines, {"Stoneware Mug": "2", "High-Altitude Coffee": "1"})

    def _cart_with_80(self, c: FaroClient) -> dict[str, int]:
        admin = self.new_client()
        admin.login_admin()
        cloud_mug = admin_product_id(admin, "cloud-mug")
        admin.admin_edit_product(cloud_mug, price="25.00")
        ids = {
            "cloud_mug": cloud_mug,
            "stoneware_mug": c.product_id("stoneware-mug"),
        }
        c.add_to_cart(ids["cloud_mug"], 2)
        c.add_to_cart(ids["stoneware_mug"], 1)
        return ids

    def test_ac_03_05_ac_03_06_shipping_threshold_and_totals(self) -> None:
        c = self.client
        ids = self._cart_with_80(c)
        doc = soup(c.get("/cart"))
        summary = doc.select_one(".summary-list").get_text(" ", strip=True)
        self.assertIn("S/ 80.00", summary)
        self.assertIn("S/ 12.00", summary)
        self.assertIn("S/ 92.00", summary)

        self.client.update_cart(ids["stoneware_mug"], 2)
        doc2 = soup(self.client.get("/cart"))
        summary2 = doc2.select_one(".summary-list").get_text(" ", strip=True)
        self.assertIn("S/ 110.00", summary2)
        # The summary shows shipping S/ 0.00 and total S/ 110.00
        dd = [node.get_text(strip=True) for node in doc2.select(".summary-list dd")]
        self.assertEqual(dd, ["S/ 110.00", "S/ 0.00", "S/ 110.00"])

    def test_ac_03_07_remove_last_product(self) -> None:
        c = self.client
        pid = c.product_id("cloud-mug")
        c.add_to_cart(pid, 1)
        c.remove_from_cart(pid)
        resp = c.get("/cart")
        doc = soup(resp)
        text = page_text(resp)
        self.assertIn("Your cart is empty", text)
        self.assertIn("Browse the catalog", text)
        self.assertEqual(doc.select_one(".cart-count").get_text(strip=True), "0")
        self.assertEqual(doc.select(".cart-line"), [])

    def test_ac_03_08_deactivated_product_is_removed_with_notice(self) -> None:
        c = self.client
        pid = c.product_id("cloud-mug")
        c.add_to_cart(pid, 1)
        admin = self.new_client()
        admin.login_admin()
        admin.admin_set_active(pid, False)
        resp = c.get("/cart")
        text = page_text(resp)
        self.assertIn("no longer available", text)
        self.assertNotIn("Cloud Mug", text)
        self.assertEqual(soup(resp).select(".cart-line"), [])

    def test_ac_03_09_quantity_adjusts_to_stock(self) -> None:
        c = self.client
        pid = c.product_id("stoneware-mug")
        c.add_to_cart(pid, 4)
        admin = self.new_client()
        admin.login_admin()
        admin.admin_edit_product(pid, stock="2")
        resp = c.get("/cart")
        doc = soup(resp)
        self.assertIn("adjusted the quantity", page_text(resp))
        self.assertEqual(doc.select_one("select[name=cantidad] option[selected]")["value"], "2")


class US04RegistrationTests(FaroTestCase):
    def test_ac_04_01_successful_registration(self) -> None:
        c = self.client
        resp = c.register("Ana Torres", "ana.torres@faro.test", "Faro2026!")
        self.assertEqual(resp.status_code, 200)
        self.assertEqual(BeautifulSoup(resp.text, "html.parser").select_one("title").get_text(), "Faro Store — Coffee and objects for a slower home")
        self.assertIn("Ana Torres", page_text(resp))
        self.assertEqual(c.get("/admin").status_code, 403)
        self.assertEqual(c.get("/account/orders").status_code, 200)

    def test_ac_04_02_invalid_email(self) -> None:
        resp = self.client.register("Ana Torres", "ana.torres-faro.test", "Faro2026!")
        self.assertIn("valid email", page_text(resp))
        self.assertEqual(self.client.login("ana.torres-faro.test", "Faro2026!").status_code, 200)

    def test_ac_04_03_short_password(self) -> None:
        resp = self.client.register("Ana Torres", "ana.torres@faro.test", "Faro26")
        self.assertIn("between 8 and 64 characters", page_text(resp))

    def test_ac_04_04_password_mismatch(self) -> None:
        resp = self.client.register("Ana Torres", "ana.torres@faro.test", "Faro2026!", "Faro2027!")
        self.assertRegex(page_text(resp), r"(?i)passwords? (do not|don't) match")

    def test_ac_04_05_duplicate_email_case_insensitive(self) -> None:
        resp = self.client.register("Another Person", "Cliente@Faro.Test", "Faro2026!")
        text = page_text(resp)
        self.assertIn("already exists", text)
        self.assertIn("email", text.lower())

    def test_ac_04_06_public_registration_cannot_choose_role(self) -> None:
        c = self.client
        resp = c.register("Ana Torres", "ana.torres@faro.test", "Faro2026!", extra={"rol": "administrador"})
        self.assertIn("Ana Torres", page_text(resp))
        self.assertEqual(c.get("/admin").status_code, 403)
        self.assertEqual(c.get("/account/orders").status_code, 200)

    def test_ac_04_07_errors_preserve_valid_fields(self) -> None:
        c = self.client
        resp = c.register("Ana", "ana@faro.test", "Faro2026!", "Faro2027!")
        doc = soup(resp)
        text = page_text(resp)
        self.assertRegex(text, r"(?i)passwords? (do not|don't) match")
        self.assertEqual(doc.select_one("input[name=nombre]")["value"], "Ana")
        self.assertEqual(doc.select_one("input[name=correo]")["value"], "ana@faro.test")
        self.assertEqual(doc.select_one("input[name=contrasena]").get("value", ""), "")
        self.assertEqual(doc.select_one("input[name=contrasena_confirmacion]").get("value", ""), "")


if __name__ == "__main__":
    unittest.main()
