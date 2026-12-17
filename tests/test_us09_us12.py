"""Acceptance criteria US-09 to US-12."""
from __future__ import annotations

import re
import unittest

from helpers import (
    FaroClient,
    FaroTestCase,
    PNG_1PX,
    make_zip,
    page_text,
    product_row,
    soup,
    valid_csv,
    valid_import_zip,
)

VALID_HEADER = "sku,name,category,price,stock,short_description,long_description,image"


def admin_product_id(client: FaroClient, slug: str) -> int:
    doc = soup(client.get("/admin/products"))
    for row in doc.select("tbody tr"):
        if f"/{slug}" in row.get_text(" ", strip=True):
            link = row.select_one("a[href*='/edit']")
            if link:
                return int(re.search(r"/products/(\d+)/edit", link["href"]).group(1))
    raise AssertionError(f"Product {slug} was not found in the back office")


def admin_row(client: FaroClient, text: str) -> str:
    doc = soup(client.get("/admin/products"))
    for row in doc.select("tbody tr"):
        if text in row.get_text(" ", strip=True):
            return row.get_text(" ", strip=True)
    raise AssertionError(f"Row {text} was not found")


def admin_order_rows(client: FaroClient, query: str = "") -> list:
    doc = soup(client.get("/admin/orders" + (("?" + query) if query else "")))
    return doc.select("table.admin-table tbody tr")


class US09EditProductTests(FaroTestCase):
    def _admin(self) -> FaroClient:
        a = self.new_client()
        a.login_admin()
        return a

    def test_ac_09_01_price_change_does_not_alter_existing_order(self) -> None:
        a = self._admin()
        pid = admin_product_id(a, "stoneware-mug")
        a.admin_edit_product(pid, price="35.00")
        public = self.new_client().get("/products/stoneware-mug")
        self.assertIn("S/ 35.00", page_text(public))
        c = self.new_client()
        c.login_customer()
        detail = c.get("/account/orders/FS-000001")
        text = page_text(detail)
        self.assertIn("Stoneware Mug", text)
        self.assertIn("S/ 30.00", text)
        self.assertNotIn("S/ 35.00", text)
        self.assertIn("S/ 84.90", text)

    def test_ac_09_02_cart_uses_current_price(self) -> None:
        c = self.new_client()
        pid = c.product_id("stoneware-mug")
        c.add_to_cart(pid, 1)
        a = self._admin()
        a.admin_edit_product(pid, price="35.00")
        doc = soup(c.get("/cart"))
        line = doc.select_one(".cart-line")
        self.assertIn("S/ 35.00", line.select_one(".cart-line-price").get_text(" ", strip=True))
        self.assertIn("S/ 35.00", line.select_one(".cart-line-total").get_text(" ", strip=True))
        summary = doc.select_one(".summary-list").get_text(" ", strip=True)
        self.assertIn("S/ 35.00", summary)
        self.assertIn("S/ 12.00", summary)
        self.assertIn("S/ 47.00", summary)

    def test_ac_09_03_negative_price_is_rejected(self) -> None:
        a = self._admin()
        pid = admin_product_id(a, "stoneware-mug")
        resp = a.admin_edit_product(pid, price="-5")
        self.assertIn("greater than 0", page_text(resp))
        public = self.new_client().get("/products/stoneware-mug")
        self.assertIn("S/ 30.00", page_text(public))
        self.assertNotIn("S/ -5", page_text(public))

    def test_ac_09_04_sku_is_read_only(self) -> None:
        a = self._admin()
        pid = admin_product_id(a, "stoneware-mug")
        doc = soup(a.get(f"/admin/products/{pid}/edit"))
        sku = doc.select_one("#sku")
        self.assertIsNotNone(sku)
        self.assertEqual(sku.get("value"), "MES-001")
        self.assertTrue(sku.has_attr("readonly"))
        self.assertIsNone(sku.get("name"))
        self.assertIsNone(doc.select_one("input[name=sku]"))

    def test_ac_09_05_ac_09_06_deactivate_is_logical_and_has_no_delete(self) -> None:
        a = self._admin()
        pid = admin_product_id(a, "stoneware-mug")
        edit = a.get(f"/admin/products/{pid}/edit")
        edit_text = page_text(edit).lower()
        self.assertNotIn("delete", edit_text)
        self.assertNotIn("remove", edit_text)

        a.admin_set_active(pid, False)
        catalog = page_text(self.new_client().get("/products"))
        self.assertNotIn("Stoneware Mug", catalog)
        self.assertEqual(self.new_client().get("/products/stoneware-mug").status_code, 404)
        row = admin_row(a, "Stoneware Mug")
        self.assertIn("Inactive", row)
        self.assertIn("stoneware-mug", row)

        c = self.new_client()
        c.login_customer()
        order_text = page_text(c.get("/account/orders/FS-000001"))
        self.assertIn("Stoneware Mug", order_text)
        self.assertIn("S/ 30.00", order_text)

    def test_ac_09_07_ac_09_08_reactivate_with_and_without_stock(self) -> None:
        a = self._admin()
        cloud_mug = admin_product_id(a, "cloud-mug")
        a.admin_set_active(cloud_mug, False)
        self.assertEqual(self.new_client().get("/products/cloud-mug").status_code, 404)
        a.admin_set_active(cloud_mug, True)
        text = page_text(self.new_client().get("/products/cloud-mug"))
        self.assertIn("In stock", text)
        self.assertIn("Active", admin_row(a, "Cloud Mug"))

        grinder = admin_product_id(a, "hand-grinder")
        a.admin_set_active(grinder, False)
        a.admin_set_active(grinder, True)
        detail = self.new_client().get("/products/hand-grinder")
        self.assertEqual(detail.status_code, 200)
        self.assertIn("Sold out", page_text(detail))
        self.assertIn("Active", admin_row(a, "Hand Grinder"))


class US10AdminOrdersTests(FaroTestCase):
    def _admin(self) -> FaroClient:
        a = self.new_client()
        a.login_admin()
        return a

    def test_ac_10_01_full_list_newest_first(self) -> None:
        rows = admin_order_rows(self._admin())
        numbers = [row.select_one("td strong").get_text(strip=True) for row in rows]
        self.assertEqual(numbers, ["FS-000004", "FS-000003", "FS-000002", "FS-000005", "FS-000001"])
        first = rows[0].get_text(" ", strip=True)
        for expected in ("Camila Rojas", "cliente@faro.test", "S/ 109.90", "Preparing"):
            self.assertIn(expected, first)
        self.assertTrue(re.search(r"\d{2}/\d{2}/\d{4}", first))

    def test_ac_10_02_filter_by_status(self) -> None:
        a = self._admin()
        resp = a.get("/admin/orders?status=enviado")
        rows = soup(resp).select("table.admin-table tbody tr")
        self.assertEqual(len(rows), 1)
        self.assertIn("FS-000002", rows[0].get_text(" ", strip=True))
        self.assertEqual(rows[0].select_one(".badge").get_text(strip=True), "Shipped")
        self.assertIn("1 order matching the current filters", page_text(resp))

    def test_ac_10_03_invalid_status_filter(self) -> None:
        resp = self._admin().get("/admin/orders?status=bogus")
        text = page_text(resp)
        self.assertIn("Invalid status", text)
        self.assertEqual(soup(resp).select("table.admin-table tbody tr"), [])
        self.assertNotIn("FS-000001", text)

    def test_ac_10_04_search_by_partial_email_case_insensitive(self) -> None:
        resp = self._admin().get("/admin/orders?q=LUCIA")
        rows = soup(resp).select("table.admin-table tbody tr")
        self.assertEqual(len(rows), 1)
        self.assertIn("FS-000003", rows[0].get_text(" ", strip=True))
        self.assertNotIn("FS-000002", page_text(resp))

    def test_ac_10_05_search_and_status_combined(self) -> None:
        resp = self._admin().get("/admin/orders?q=FS-0000&status=cancelado")
        rows = soup(resp).select("table.admin-table tbody tr")
        self.assertEqual(len(rows), 1)
        self.assertIn("FS-000005", rows[0].get_text(" ", strip=True))
        self.assertEqual(rows[0].select_one(".badge").get_text(strip=True), "Cancelled")

    def test_ac_10_06_empty_state(self) -> None:
        resp = self._admin().get("/admin/orders?q=zzz")
        text = page_text(resp)
        self.assertIn("No orders match the current filters", text)
        self.assertIn("Clear filters", text)
        self.assertEqual(soup(resp).select("table.admin-table tbody tr"), [])

    def test_ac_10_07_admin_order_detail(self) -> None:
        resp = self._admin().get("/admin/orders/FS-000003")
        doc = soup(resp)
        text = page_text(resp)
        self.assertEqual(resp.status_code, 200)
        for expected in ("Lucía Ramírez", "lucia@faro.test", "Jr. Unión 456", "Coffee Mug Set", "Signature Cold Brew",
                         "S/ 89.00", "S/ 28.50", "S/ 117.50", "Pending"):
            self.assertIn(expected, text)
        self.assertIsNotNone(doc.select_one("form[action='/admin/orders/FS-000003/status']"))
        self.assertIsNotNone(doc.select_one("select[name=estado]"))


class US11OrderStatusTests(FaroTestCase):
    def _admin(self) -> FaroClient:
        a = self.new_client()
        a.login_admin()
        return a

    def test_ac_11_01_advance_to_preparing_and_visible_to_customer(self) -> None:
        a = self._admin()
        resp = a.admin_update_status("FS-000003", "preparando")
        self.assertIn("is now Preparing", page_text(resp))
        self.assertEqual(soup(resp).select_one(".admin-page-head .badge").get_text(strip=True), "Preparing")
        c = self.new_client()
        c.login("lucia@faro.test", "Lucia2026!")
        order_page = soup(c.get("/account/orders"))
        card = order_page.select_one(".order-card")
        self.assertIn("FS-000003", card.get_text(" ", strip=True))
        self.assertEqual(card.select_one(".badge").get_text(strip=True), "Preparing")

    def test_ac_11_02_invalid_transition_pending_to_delivered(self) -> None:
        a = self._admin()
        resp = a.admin_update_status("FS-000003", "entregado")
        self.assertIn("from Pending to Delivered", page_text(resp))
        self.assertEqual(soup(resp).select_one(".admin-page-head .badge").get_text(strip=True), "Pending")

    def _order_with_two_units(self) -> tuple[FaroClient, str, int]:
        a = self._admin()
        pid = admin_product_id(a, "stoneware-mug")
        a.admin_edit_product(pid, stock="5")
        c = self.new_client()
        c.login_customer()
        c.add_to_cart(pid, 2)
        done = c.checkout()
        number = done.url.rsplit("/", 1)[-1]
        a.admin_update_status(number, "preparando")
        return a, number, pid

    def test_ac_11_03_cancel_restocks_units(self) -> None:
        a, number, pid = self._order_with_two_units()
        stock_after_order = soup(a.get(f"/admin/products/{pid}/edit")).select_one("input[name=stock]")["value"]
        self.assertEqual(stock_after_order, "3")
        resp = a.admin_update_status(number, "cancelado")
        self.assertIn("Cancelled", soup(resp).select_one(".admin-page-head .badge").get_text(strip=True))
        stock_after_cancel = soup(a.get(f"/admin/products/{pid}/edit")).select_one("input[name=stock]")["value"]
        self.assertEqual(stock_after_cancel, "5")

    def test_ac_11_04_repeated_cancel_does_not_restock_twice(self) -> None:
        a = self._admin()
        pid = admin_product_id(a, "hand-grinder")
        before = soup(a.get(f"/admin/products/{pid}/edit")).select_one("input[name=stock]")["value"]
        resp = a.admin_update_status("FS-000005", "cancelado")
        self.assertIn("from Cancelled to Cancelled", page_text(resp))
        after = soup(a.get(f"/admin/products/{pid}/edit")).select_one("input[name=stock]")["value"]
        self.assertEqual(before, "0")
        self.assertEqual(after, "0")
        self.assertEqual(soup(resp).select_one(".admin-page-head .badge").get_text(strip=True), "Cancelled")

    def test_ac_11_05_ac_11_06_delivered_is_final_and_without_controls(self) -> None:
        a = self._admin()
        resp = a.admin_update_status("FS-000001", "cancelado")
        self.assertIn("from Delivered to Cancelled", page_text(resp))
        self.assertEqual(soup(resp).select_one(".admin-page-head .badge").get_text(strip=True), "Delivered")
        self.assertIsNone(soup(resp).select_one("select[name=estado]"))
        self.assertIsNone(soup(resp).select_one("form[action$='/status']"))
        self.assertIn("can no longer be changed", page_text(resp))


class US12ImportTests(FaroTestCase):
    def _admin(self) -> FaroClient:
        a = self.new_client()
        a.login_admin()
        return a

    def _admin_product_count(self, a: FaroClient) -> int:
        return len(soup(a.get("/admin/products")).select("tbody tr"))

    def test_ac_12_01_non_zip_file_rejected(self) -> None:
        a = self._admin()
        resp = a.admin_import(b"%PDF-1.4\ntest content", filename="document.pdf")
        self.assertIn("The file must be a ZIP", page_text(resp))
        self.assertEqual(self._admin_product_count(a), 14)

    def test_ac_12_02_zip_over_5mb_rejected(self) -> None:
        a = self._admin()
        big_zip = b"PK\x03\x04" + b"0" * (5 * 1024 * 1024 + 100_000)
        resp = a.admin_import(big_zip)
        self.assertIn("The file exceeds the 5 MB limit", page_text(resp))
        self.assertEqual(self._admin_product_count(a), 14)

    def test_ac_12_03_invalid_price_row_blocks_all(self) -> None:
        a = self._admin()
        csv = valid_csv([
            product_row(sku="CAF-021", name="Valid Coffee", stock="5", image=""),
            product_row(sku="CAF-022", name="Invalid Coffee", price="0", stock="5", image=""),
        ])
        resp = a.admin_import(make_zip({"products.csv": csv}))
        text = page_text(resp)
        self.assertRegex(text, r"Row 2:.*price must be greater than 0")
        self.assertNotIn("CAF-021", page_text(a.get("/admin/products")))
        self.assertEqual(self._admin_product_count(a), 14)

    def test_ac_12_04_missing_referenced_image_blocks_all(self) -> None:
        a = self._admin()
        csv = valid_csv([product_row(sku="CAF-023", name="Coffee Without Image", image="images/missing.jpg")])
        resp = a.admin_import(make_zip({"products.csv": csv}))
        self.assertIn("Row 1: the referenced image does not exist in the ZIP", page_text(resp))
        self.assertEqual(self._admin_product_count(a), 14)

    def test_ac_12_05_existing_sku_blocks_all(self) -> None:
        a = self._admin()
        csv = valid_csv([product_row(sku="CAF-001", name="Duplicate Coffee", image="")])
        resp = a.admin_import(make_zip({"products.csv": csv}))
        self.assertRegex(page_text(resp), r"Row 1:.*SKU CAF-001 already exists")
        self.assertEqual(self._admin_product_count(a), 14)

    def test_ac_12_06_all_row_errors_are_reported(self) -> None:
        a = self._admin()
        csv = valid_csv([
            product_row(sku="CAF-024", name="Zero Coffee", price="0", stock="4", image=""),
            product_row(sku="CAF-025", name="Lost Coffee", category="Toys", stock="4", image=""),
        ])
        resp = a.admin_import(make_zip({"products.csv": csv}))
        text = page_text(resp)
        self.assertRegex(text, r"Row 1:.*price must be greater than 0")
        self.assertRegex(text, r"Row 2:.*category 'Toys' does not exist")
        self.assertEqual(self._admin_product_count(a), 14)

    def test_ac_12_07_csv_without_required_headers_rejected(self) -> None:
        a = self._admin()
        header = "sku,name,category,price,short_description,long_description,image"
        row = "CAF-026,Out-of-Stock Coffee,Coffee,42.90,Small-batch roasted coffee with cacao and panela notes.,Roasted weekly for the shop.,"
        resp = a.admin_import(make_zip({"products.csv": header + "\n" + row + "\n"}))
        self.assertIn("The CSV does not have the required columns", page_text(resp))
        self.assertEqual(self._admin_product_count(a), 14)

    def test_ac_12_08_valid_import_creates_available_products(self) -> None:
        a = self._admin()
        csv = valid_csv([
            product_row(sku="CAF-040", name="Imported Coffee One", category="Coffee", price="42.90", stock="5", image="images/coffee-one.jpg"),
            product_row(sku="REG-040", name="Imported Gift Two", category="Gifts", price="35.00", stock="0", image="images/gift-two.jpg"),
        ])
        zip_bytes = make_zip({
            "products.csv": csv,
            "images/coffee-one.jpg": PNG_1PX,
            "images/gift-two.jpg": PNG_1PX,
        })
        resp = a.admin_import(zip_bytes)
        text = page_text(resp)
        self.assertIn("2 products imported", text)
        admin_text = page_text(a.get("/admin/products"))
        for sku in ("CAF-040", "REG-040"):
            self.assertIn(sku, admin_text)
        coffee_row = admin_row(a, "Imported Coffee One")
        gift_row = admin_row(a, "Imported Gift Two")
        self.assertIn("Active", coffee_row)
        self.assertIn("Active", gift_row)
        public = self.new_client()
        coffee = public.get("/products/imported-coffee-one")
        gift = public.get("/products/imported-gift-two")
        self.assertEqual(coffee.status_code, 200)
        self.assertIn("In stock", page_text(coffee))
        self.assertEqual(gift.status_code, 200)
        self.assertIn("Sold out", page_text(gift))

    def test_ac_12_09_oversized_image_blocks_all(self) -> None:
        a = self._admin()
        csv = valid_csv([product_row(sku="CAF-050", name="Large Image Coffee", image="images/large.jpg")])
        zip_bytes = make_zip({
            "products.csv": csv,
            "images/large.jpg": b"0" * (1024 * 1024 + 200_000),
        })
        resp = a.admin_import(zip_bytes)
        self.assertIn("Row 1: the image exceeds the 1 MB limit", page_text(resp))
        self.assertEqual(self._admin_product_count(a), 14)


if __name__ == "__main__":
    unittest.main()
