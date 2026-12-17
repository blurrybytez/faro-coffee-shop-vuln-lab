# Faro — Vision, scope and product definition

**Version:** 0.1 — initial definition  
**Date:** 2026-12-16  
**Status:** closed for Faro Store; Hub and Reports at scope level only.

---

## 1. Summary

**Faro** is a fictional software company for small businesses. Its flagship product is a platform made up of three applications that share a brand, visual language and domain:

| Application | Local domain | What it looks like | Role in the product | Associated security chain |
|---|---|---|---|---|
| **Faro Store** | `store.faro.test` | Ecommerce for coffee and home objects | Public store + merchant back office | Type juggling → authentication bypass → SQLi → insecure ZIP import → RCE |
| **Faro Hub** | `hub.faro.test` | Merchant administration panel | Preferences, users, integrations, URL preview and diagnostics | Prototype pollution → role escalation → SSRF → command injection → RCE |
| **Faro Reports** | `reports.faro.test` | Reporting and template app | Sales reports and importable templates | Insecure deserialization → gadget chain → RCE |

The first application to be defined in detail and built is **Faro Store**. Hub and Reports remain on the roadmap and are not implemented yet.

---

## 2. Project principles

1. **Realism first.** Faro should feel like a small but real product: brand, copy, data, empty states, errors, validations and flows that work. There must be no labels like "Lab 01", "vulnerable", "SQLi" or "hacking demo" inside the interface.
2. **The explanation lives outside the app.** The repository README, the `docs/` folder and the `/labs` section of the blog explain what Faro is, what each version is intended for and how to reproduce it. The realistic facade is not meant to hide that this is a practice environment.
3. **Originality.** Code, brand, texts, data, images and names are our own. No names, screenshots, files, flags, solutions or assets from courses, exams or real brands are reused.
4. **Local only.** The applications run in containers listening on `127.0.0.1`, under `.test` domains. No vulnerable instance is published. If there is a public demo in the future, it will be the patched version only.
5. **Traceability.** Every business rule has at least one acceptance criterion that verifies it. Every intentional defect is described in the security contract, not mixed in with the functional rules.
6. **Usefulness before volume.** A small, coherent and well-finished application is preferable to three half-built applications.

---

## 3. Presentation principles

### 3.1 What a person sees when using Faro Store

- A store with a name, logo, tagline, catalog, prices in soles (S/), categories, original images and fictional legal pages.
- A back office with navigation, tables, filters, forms and messages typical of a merchant.
- Errors written the way a real product would write them, with no hints about internal causes or vulnerability names.
- No page, button, URL, HTML comment or alt text says "lab", "security test", "exploit", "payload" or similar.

### 3.2 What a person sees when reading the repository or `/labs`

- That Faro is a fictional product created as an original web exploitation lab.
- Which chain can be walked through in each version, which patch fixes it and how to verify before/after.
- Explicit warning: **intentionally vulnerable environment, for local and educational use only**.

### 3.3 Minimum signs of a fictional environment

- All domains use `.test`.
- Customer, order and product data is made up.
- There are no real payments, email sending, external integrations or real credentials.
- Images and logos are original or our own property.
- The README and the repository footer state that Faro is a fictional company.

---

## 4. Faro Store scope (first deliverable)

### 4.1 In scope

- Home showcase with hero, categories and featured products.
- Catalog with search, category filter and sorting.
- Product page with availability and related products.
- Session shopping cart.
- Customer registration, sign-in and sign-out.
- Checkout with cash on delivery and order creation.
- Customer order history and detail.
- Product back office: listing, creation, editing, deactivation and reactivation.
- Order back office: listing, status filter, search by order number or email, detail and status change.
- Product import from ZIP with `products.csv` and images.
- Fictional, coherent seed data.
- Original visual identity for Faro Store.
- Automated functional tests for the flows above.
- Vulnerable version and patched version, meeting the security contract.

### 4.2 Out of scope for this first version

- Real payment gateways, cards, installments or reconciliation.
- Email sending, password recovery, email verification.
- Coupons, promotions, wishlists, reviews, questions and answers.
- Electronic invoicing, PDFs, returns and refunds.
- Shipping calculation by zone, carriers or real tracking.
- Multi-language, multi-currency or multi-store.
- Integrations with marketplaces, ERP, CRM or social networks.
- Native mobile app.
- Advanced analytics panel.
- Faro Hub and Faro Reports.

### 4.3 Domain assumptions

- The store sells only in Peru and prices are shown in soles (S/).
- Checkout uses **cash on delivery**; no card data is captured.
- Shipping is free from S/ 100 in subtotal; below that it costs S/ 12.
- Customers register themselves. Administrators are seed accounts created by the system; there is no public administrator registration.
- Orders are not deleted; they are cancelled.
- Products are not physically deleted; they are deactivated.

---

## 5. Roles and permissions

| Capability | Visitor | Customer | Administrator |
|---|---:|---:|---:|
| View home, catalog, product page and related products | Yes | Yes | Yes |
| Search, filter and sort products | Yes | Yes | Yes |
| Manage the session cart | Yes | Yes | N/A |
| Register as a customer | Yes | No | No |
| Sign in | Yes | Yes | Yes |
| Sign out | No | Yes | Yes |
| Confirm a purchase | No | Yes | No |
| View their own orders and their details | No | Yes | No |
| Access `/admin/*` | No | No | Yes |
| Create, edit, deactivate and reactivate products | No | No | Yes |
| View all orders, filter and search | No | No | Yes |
| Change an order's status | No | No | Yes |
| Import products from ZIP | No | No | Yes |

Access rules:

- A visitor who tries to open a private route is sent to login with a notice.
- An authenticated user with insufficient role receives `403` and a friendly page, with no restricted-area data.
- An administrator does not use the customer area `/account/*`; if they open it, they receive `403`.
- Public registration always assigns the `cliente` role, even if the request includes another role.

---

## 6. Data model

### 6.1 Entities

| Entity | Main fields | Notes |
|---|---|---|
| **Category** | `id`, `nombre`, `slug`, `descripcion` | Seed: Coffee, Table, Gifts |
| **Product** | `id`, `sku`, `nombre`, `slug`, `categoria_id`, `precio`, `stock`, `descripcion_corta`, `descripcion_larga`, `imagen`, `activo`, `destacado`, `creado_en` | SKU is unique and is not edited after creation. `activo` controls publication. |
| **User** | `id`, `nombre`, `correo`, `contrasena_hash`, `rol`, `creado_en` | Roles: `cliente`, `administrador`. Unique, case-insensitive email. |
| **Cart** | Browser session | Not a business table. Stores `producto_id` and `cantidad`. |
| **Order** | `id`, `numero`, `cliente_id`, `estado`, `metodo_pago`, `nombre_entrega`, `telefono`, `direccion`, `ciudad`, `referencia`, `subtotal`, `envio`, `total`, `creado_en`, `actualizado_en` | `numero` in the format `FS-000001`. `metodo_pago` is always `contra_entrega` in this version. |
| **Order item** | `id`, `pedido_id`, `producto_id`, `sku`, `nombre_producto`, `precio_unitario`, `cantidad`, `subtotal` | Historical copy: does not change if the product is edited or deactivated. |
| **Import** | `id`, `administrador_id`, `archivo`, `filas`, `productos_creados`, `estado`, `errores`, `creado_en` | Support for showing the result of an import. Exposing a full history is not required in the first version. |

### 6.2 Order statuses

```
pendiente (Pending) ──► preparando (Preparing) ──► enviado (Shipped) ──► entregado (Delivered)
    │                       │
    └───────────────────────┴──► cancelado (Cancelled)
```

- Stored values: `pendiente`, `preparando`, `enviado`, `entregado`, `cancelado`; displayed as Pending, Preparing, Shipped, Delivered and Cancelled.
- `entregado` (Delivered) and `cancelado` (Cancelled) are final states.
- Cancelling from `pendiente` (Pending) or `preparando` (Preparing) restores the stock of each item once.
- `enviado` (Shipped) cannot be cancelled in this version.

### 6.3 Calculation rules

- Unit price: decimal with two digits, greater than 0 and less than or equal to S/ 99,999.99.
- Line subtotal: `precio_unitario × cantidad`.
- Order subtotal: sum of the line subtotals.
- Shipping: `S/ 0` if the subtotal is greater than or equal to `S/ 100`; `S/ 12` otherwise.
- Total: `subtotal + envio`.
- Amounts are rounded to two decimals (half up) when displaying and when persisting.
- Orders store a copy of the name, SKU, unit price and quantity of each item at the time of purchase.

### 6.4 Minimum seed data

- 3 categories: **Coffee**, **Table**, **Gifts**.
- At least 12 active products with original images, varied prices (some below and some above S/ 100 overall), varied stock and at least one active product with stock 0.
- At least 2 inactive products to check that they do not appear in the store.
- 2 fictional customers with orders in different statuses.
- 2 fictional administrators, one of them with the legacy authentication mechanism described in the security contract.
- At least 5 sample orders with different statuses, amounts and dates.
- Names, emails, addresses and phone numbers are made up and use `.test` domains.

---

## 7. Site and navigation

### 7.1 Public store

| Route | Page |
|---|---|
| `/` | Home: hero, categories, featured products, value proposition and footer |
| `/products` | Catalog with search, category filter, sorting and simple pagination |
| `/products/{slug}` | Product page |
| `/cart` | Cart and summary |
| `/checkout` | Delivery details and purchase confirmation (requires customer) |
| `/checkout/confirmation/{numero}` | Confirmation of the newly created order |
| `/register` | Create a customer account |
| `/login` | Sign in |
| `/account/orders` | My orders (requires customer) |
| `/account/orders/{numero}` | Detail of one of the customer's own orders (requires customer) |

### 7.2 Back office

| Route | Page |
|---|---|
| `/admin` | Overview with basic metrics: pending orders, active products, today's sales |
| `/admin/products` | Product listing, active and inactive |
| `/admin/products/new` | Create product |
| `/admin/products/{id}/edit` | Edit, deactivate and reactivate |
| `/admin/orders` | Order listing, filters and search |
| `/admin/orders/{numero}` | Order detail and status change |
| `/admin/import` | Product import from ZIP |

### 7.3 General behaviors

- The store header shows the brand, links to the catalog/categories, search, cart with counter and access to account or administration depending on the session.
- Success and error messages are visible, clear and in English.
- Public pages are responsive and usable from 360 px wide.
- Forms use visible labels, proper association with their fields and error messages next to the corresponding field.
- Colors and states meet reasonable contrast; keyboard focus is visible.
- There is no reliance on remote fonts, scripts, CSS or images.

---

## 8. Visual identity

### 8.1 Brand

- **Name:** Faro Store.
- **Tagline:** “Coffee and objects for a slower home”.
- **Logo:** original stylized lighthouse mark, delivered as our own SVG with light and dark versions, plus a favicon.
- **Tone:** warm, editorial, artisanal, with no hacking humor or technical references.
- **Language:** English; currency `S/`; dates `dd/mm/yyyy`; time zone `America/Lima`.

### 8.2 Visual direction: “printed catalog, handmade”

The store should feel like an editorial catalog from a small brand, not a corporate template:

| Token | Initial value | Use |
|---|---|---|
| `--faro-papel` | `#F5EFE3` | Main background |
| `--faro-papel-alt` | `#EBE2D2` | Alternate sections, cards |
| `--faro-tinta` | `#1E1B16` | Main text, strong borders |
| `--faro-tinta-suave` | `#5E574B` | Secondary text |
| `--faro-terracota` | `#B5532A` | Main accent, primary buttons |
| `--faro-verde` | `#1F4E4A` | Links, details, positive states |
| `--faro-mostaza` | `#D9A441` | Labels and small accents |

- **Headlines:** serif with character (local system font family or open font included in the repo, for example an editorial serif).
- **Body text:** legible sans-serif system font or local open font.
- **Details:** monospace for prices, SKU and order numbering.
- **Assets:** Bootstrap 5 installed locally as the base for grid, utilities and components; our own CSS layer redefines variables, buttons, cards, forms and navigation.
- **Avoid:** flashy gradients, glassmorphism, gaudy animations, terminal aesthetics, “hacker” iconography, dark modes as a fad and any uncustomized Bootstrap asset.
- **Handmade details:** section numbering, fine rules, stamp-like labels, underlines, small SVG ornaments and subtle transitions.

### 8.3 Back office

- Same palette and typography, but denser and more utilitarian.
- Sidebar with Products, Orders and Import sections.
- Readable tables with statuses in colored labels.
- Forms with contextual help and clear confirmations.

---

## 9. Technical architecture implemented

- **Faro Store stack:** PHP 8.4, MySQL 8.4, Apache with `mod_rewrite`, semantic HTML, vendored Bootstrap 5.3.8, our own CSS/JS and original SVG assets. No CDN dependencies or heavy frameworks.
- **Local access:** vulnerable version at `http://127.0.0.1:8080` and patched version at `http://127.0.0.1:8081`. The proxy with `.test` domains was dropped to avoid manual `/etc/hosts` steps; the domain names in the initial table are the planned naming for each application.
- **Containers:** Docker Compose with `web` and `db` services, with `web` being the only exposed one and published only on `127.0.0.1`, in separate projects and volumes per profile (`faro-store-vulnerable` and `faro-store-fixed`).
- **Code:** own front controller and router, controllers, repositories, domain services and PHP views. The organization favors whitebox reading.
- **Sessions:** standard PHP sessions with `HttpOnly` and `SameSite=Lax` cookie; CSRF tokens on all `POST` forms.
- **Database:** reproducible schema and seed data; `make reset` and `make reset-fixed` restart each environment with `php bin/console.php reset`.
- **Tests:** 80 acceptance methods covering the 88 Gherkin criteria and 8 security checks (`VS-01` to `VS-08`), runnable against both profiles with `make test`.
- **Profiles:** a single codebase with `APP_PROFILE=vulnerable` or `fixed`; the interface and functional flows are identical. The differences are limited to authentication, order search and import.
- **Evidence:** `exploits/store_chain.py` script, blog writeup and `/labs` section.

---

## 10. Quality criteria

A Faro Store delivery is considered done when:

- [x] All acceptance criteria in `01-faro-store-user-stories.md` pass in the patched version.
- [x] The main functional flows also pass in the vulnerable version.
- [x] The contract in `02-faro-store-security-contract.md` is met in both versions.
- [x] There are no labels, hints or comments that give away vulnerabilities inside the application.
- [x] There are no references to the course, exam or provider in code, data, texts, screenshots or commits.
- [x] The application makes no outbound requests to external domains.
- [x] The environment starts from scratch with one command and is functional with seed data.
- [x] The interface is responsive, basically accessible and consistent with the visual identity.
- [x] The README clearly explains what Faro is, how to start it, test credentials and a local-use warning.
- [x] The `/labs` landing links reproducible evidence and no vulnerable instance is published.

---

## 11. Roadmap

| Stage | Deliverable | Status |
|---|---|---|
| 0 | Vision, stories and security contract documentation | **Completed** |
| 1 | Visual identity, repo skeleton, Docker, seeds and `/labs` landing | **Completed** |
| 2 | Functional Faro Store + vulnerable version + patched version + tests | **Completed and verified** |
| 3 | Writeup, video and Faro Store publication | **Partial:** writeup and landing published; video pending |
| 4 | Detailed specification and implementation of Faro Hub | Pending |
| 5 | Detailed specification and implementation of Faro Reports | Pending |
| 6 | OSS audit, coordinated disclosure and portfolio wrap-up | Pending |

---

## 12. Explicit non-goals

- No exact replica of any commercial platform is sought.
- No third-party brands, logos, photos or content are used.
- No vulnerabilities outside those described in the security contract are implemented.
- No filler features are built that add no realism or cannot be tested.
- No certification is pursued or simulated.
- Nothing is published on a CV or LinkedIn within this project.
