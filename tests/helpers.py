"""Shared utilities for the Faro Store acceptance and security tests."""
from __future__ import annotations

import base64
import io
import os
import re
import subprocess
import unittest
import zipfile
from typing import Any

import requests
from bs4 import BeautifulSoup

BASE_URL = os.environ.get("FARO_TARGET_URL", "http://127.0.0.1:8080").rstrip("/")
MODE = os.environ.get("FARO_TARGET_MODE", "vulnerable")

PNG_1PX = base64.b64decode(
    "iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII="
)
VALID_CSV_HEADER = "sku,name,category,price,stock,short_description,long_description,image"


def project_for(base_url: str = BASE_URL) -> str:
    port = re.search(r":(\d+)$", base_url)
    p = port.group(1) if port else "8080"
    return {
        "8080": "faro-store-vulnerable",
        "8081": "faro-store-fixed",
    }.get(p, "faro-store-vulnerable")


def reset_db(base_url: str = BASE_URL) -> None:
    project = project_for(base_url)
    proc = subprocess.run(
        ["docker", "compose", "-p", project, "exec", "-T", "web", "php", "bin/console.php", "reset"],
        capture_output=True,
        text=True,
        timeout=60,
    )
    if proc.returncode != 0:
        raise RuntimeError(f"Could not reset the database: {proc.stderr or proc.stdout}")


def soup(resp: requests.Response) -> BeautifulSoup:
    return BeautifulSoup(resp.text, "html.parser")


def page_text(resp: requests.Response) -> str:
    return soup(resp).get_text(" ", strip=True)


def make_zip(entries: dict[str, bytes | str]) -> bytes:
    buffer = io.BytesIO()
    with zipfile.ZipFile(buffer, "w", zipfile.ZIP_DEFLATED) as zf:
        for name, content in entries.items():
            zf.writestr(name, content.encode("utf-8") if isinstance(content, str) else content)
    return buffer.getvalue()


def valid_csv(rows: list[str], header: str = VALID_CSV_HEADER) -> str:
    return "\n".join([header, *rows]) + "\n"


def product_row(
    sku: str = "CAF-020",
    name: str = "House Coffee",
    category: str = "Coffee",
    price: str = "42.90",
    stock: str = "12",
    short_description: str = "Small-batch roasted coffee with cacao and panela notes.",
    long_description: str = "Roasted weekly for the shop.",
    image: str = "images/house-coffee.jpg",
) -> str:
    return f"{sku},{name},{category},{price},{stock},{short_description},{long_description},{image}"


def valid_import_zip(
    *,
    sku: str = "CAF-020",
    name: str = "House Coffee",
    stock: str = "12",
    include_image: bool = True,
    extra_entries: dict[str, bytes | str] | None = None,
    csv_text: str | None = None,
) -> bytes:
    entries: dict[str, bytes | str] = {
        "products.csv": csv_text
        if csv_text is not None
        else valid_csv([product_row(sku=sku, name=name, stock=stock, image="images/house-coffee.jpg" if include_image else "")])
    }
    if include_image:
        entries["images/house-coffee.jpg"] = PNG_1PX
    if extra_entries:
        entries.update(extra_entries)
    return make_zip(entries)


class FaroClient:
    """HTTP client with session, CSRF handling and form helpers."""

    # English helper keyword -> existing HTML form field name.
    EDIT_FIELDS = {
        "name": "nombre",
        "category_id": "categoria_id",
        "price": "precio",
        "stock": "stock",
        "short_description": "descripcion_corta",
        "long_description": "descripcion_larga",
        "featured": "destacado",
    }

    def __init__(self, base_url: str = BASE_URL):
        self.base_url = base_url.rstrip("/")
        self.session = requests.Session()
        self._token: str | None = None

    def url(self, path: str) -> str:
        if path.startswith("http"):
            return path
        return self.base_url + (path if path.startswith("/") else "/" + path)

    def get(self, path: str, **kwargs: Any) -> requests.Response:
        return self.session.get(self.url(path), timeout=20, **kwargs)

    def csrf(self, path: str = "/") -> str:
        if self._token is None:
            resp = self.get(path)
            node = soup(resp).select_one("input[name=_token]")
            if node is None:
                raise AssertionError(f"No CSRF token found at {path} (status {resp.status_code})")
            self._token = node["value"]
        return self._token

    def post(
        self,
        path: str,
        data: dict[str, Any] | None = None,
        files: dict[str, Any] | None = None,
        follow: bool = True,
        token: bool = True,
    ) -> requests.Response:
        payload = dict(data or {})
        if token:
            payload.setdefault("_token", self.csrf())
        return self.session.post(self.url(path), data=payload, files=files, timeout=30, allow_redirects=follow)

    def refresh_token(self) -> None:
        self._token = None

    # --- Domain actions ------------------------------------------------------
    def login(self, email: str, password: str, next: str = "", follow: bool = True) -> requests.Response:
        self.csrf("/login")
        return self.post("/login", {"correo": email, "contrasena": password, "next": next}, follow=follow)

    def login_admin(self) -> requests.Response:
        resp = self.login("admin@faro.test", "240610708")
        if "/admin" not in resp.url:
            raise AssertionError(f"Admin sign-in failed: {resp.status_code} {resp.url}")
        return resp

    def login_customer(self, email: str = "cliente@faro.test", password: str = "Cliente2026!") -> requests.Response:
        resp = self.login(email, password)
        if "/account/orders" not in resp.url:
            raise AssertionError(f"Customer sign-in failed: {resp.status_code} {resp.url}")
        return resp

    def logout(self) -> requests.Response:
        return self.post("/logout")

    def register(
        self,
        name: str,
        email: str,
        password: str,
        confirmation: str | None = None,
        extra: dict[str, Any] | None = None,
        follow: bool = True,
    ) -> requests.Response:
        self.csrf("/register")
        data = {
            "nombre": name,
            "correo": email,
            "contrasena": password,
            "contrasena_confirmacion": password if confirmation is None else confirmation,
        }
        if extra:
            data.update(extra)
        return self.post("/register", data, follow=follow)

    def product_id(self, slug: str) -> int:
        resp = self.get(f"/products/{slug}")
        node = soup(resp).select_one("form[action='/cart/add'] input[name=producto_id]")
        if node is None:
            raise AssertionError(f"Product {slug} not found (status {resp.status_code})")
        return int(node["value"])

    def add_to_cart(self, product_id: int, quantity: int = 1, redirect: str = "/products", follow: bool = True) -> requests.Response:
        return self.post(
            "/cart/add",
            {"producto_id": str(product_id), "cantidad": str(quantity), "redirect": redirect},
            follow=follow,
        )

    def update_cart(self, product_id: int, quantity: int) -> requests.Response:
        return self.post("/cart/update", {"producto_id": str(product_id), "cantidad": str(quantity)})

    def remove_from_cart(self, product_id: int) -> requests.Response:
        return self.post("/cart/remove", {"producto_id": str(product_id)})

    def checkout_data(self, **overrides: str) -> dict[str, str]:
        data = {
            "nombre_entrega": "Camila Rojas",
            "telefono": "+51 987 654 321",
            "direccion": "Av. Los Laureles 245, Apt 302",
            "ciudad": "Lima",
            "referencia": "Green gate, buzzer 302",
        }
        data.update(overrides)
        return data

    def checkout(self, follow: bool = True, **overrides: str) -> requests.Response:
        data = self.checkout_data(**overrides)
        return self.post("/checkout", data, follow=follow)

    def admin_create_product(
        self,
        *,
        sku: str,
        name: str,
        category_id: str = "1",
        price: str = "42.90",
        stock: str = "8",
        short_description: str = "Test product with a short description.",
        long_description: str = "Long description for the test product in the Faro Store catalog.",
        follow: bool = True,
        files: dict[str, Any] | None = None,
    ) -> requests.Response:
        self.csrf("/admin/products/new")
        data = {
            "sku": sku,
            "nombre": name,
            "categoria_id": category_id,
            "precio": price,
            "stock": stock,
            "descripcion_corta": short_description,
            "descripcion_larga": long_description,
        }
        return self.post("/admin/products", data, files=files, follow=follow)

    def admin_edit_product(self, product_id: int, **changes: Any) -> requests.Response:
        resp = self.get(f"/admin/products/{product_id}/edit")
        doc = soup(resp)
        data = {
            "nombre": doc.select_one("input[name=nombre]")["value"],
            "categoria_id": doc.select_one("select[name=categoria_id] option[selected]")["value"],
            "precio": doc.select_one("input[name=precio]")["value"],
            "stock": doc.select_one("input[name=stock]")["value"],
            "descripcion_corta": doc.select_one("input[name=descripcion_corta]")["value"],
            "descripcion_larga": doc.select_one("textarea[name=descripcion_larga]").get_text(),
        }
        checkbox = doc.select_one("input[name=destacado]")
        if checkbox is not None and checkbox.has_attr("checked"):
            data["destacado"] = "1"
        for key, value in changes.items():
            field = self.EDIT_FIELDS.get(key, key)
            if value is None:
                data.pop(field, None)
            else:
                data[field] = str(value)
        return self.post(f"/admin/products/{product_id}", data, follow=True)

    def admin_set_active(self, product_id: int, active: bool) -> requests.Response:
        action = "reactivate" if active else "deactivate"
        return self.post(f"/admin/products/{product_id}/{action}", follow=True)

    def admin_update_status(self, number: str, status: str) -> requests.Response:
        return self.post(f"/admin/orders/{number}/status", {"estado": status}, follow=True)

    def admin_import(self, zip_bytes: bytes, filename: str = "catalog.zip") -> requests.Response:
        self.csrf("/admin/import")
        return self.post(
            "/admin/import",
            files={"archivo": (filename, zip_bytes, "application/zip")},
            follow=True,
        )

    def import_zip(self, zip_bytes: bytes) -> requests.Response:
        return self.admin_import(zip_bytes)

    def cart_count(self) -> int:
        resp = self.get("/")
        node = soup(resp).select_one(".cart-count")
        return int(node.get_text(strip=True)) if node else 0


class FaroTestCase(unittest.TestCase):
    """Every test starts from a clean database with the seed data."""

    def setUp(self) -> None:
        reset_db(BASE_URL)
        self.client = FaroClient(BASE_URL)

    def new_client(self) -> FaroClient:
        return FaroClient(BASE_URL)


def product_info_from_catalog(html: str, slug: str) -> dict[str, Any] | None:
    """Return visible data for a catalog card."""
    doc = BeautifulSoup(html, "html.parser")
    for card in doc.select(".product-card"):
        link = card.select_one(".product-card-title a")
        if link and link.get("href", "").endswith("/" + slug):
            price = card.select_one(".price")
            stock = card.select_one(".stock-flag")
            return {
                "card": card,
                "price": price.get_text(strip=True) if price else None,
                "stock": stock.get_text(strip=True) if stock else None,
                "has_add": card.select_one("form[action='/cart/add']") is not None,
            }
    return None
