# Faro Labs — Faro Store

**Status:** Faro Store is implemented and verified. Faro Hub and Faro Reports remain on the roadmap.

> **Warning.** Faro Store is an intentionally vulnerable lab. Run it locally only, for authorized study. Do not publish the vulnerable build or expose it to the internet. The application does not announce that it is a lab: the explanation lives in this repository and in the `/labs` section of the blog.

Faro is a fictional software company for small shops. **Faro Store** is its coffee-and-homeware ecommerce app: catalog, cart, accounts, cash-on-delivery checkout, back office, orders, and product import. Behind that facade sits an original three-step exploitation chain that can be reproduced, patched, and verified automatically.

## Quick start

Requirements: Docker with Compose. For tests and exploitation: Python 3 with `requests` and `beautifulsoup4`. Run the commands from the repository root.

```bash
make up          # vulnerable build → http://127.0.0.1:8080
make up-fixed    # patched build    → http://127.0.0.1:8081
```

Both environments use separate Docker projects and volumes, so they can run side by side. Both services are published only on `127.0.0.1`.

```bash
make reset         # reset the vulnerable database (schema + seed data)
make reset-fixed   # reset the patched database
make test          # start both environments and run the full suite
make exploit       # run the full chain against the vulnerable build
make down          # stop both environments and keep their volumes
make clean         # stop both environments and remove their volumes
```

## Seed credentials

All accounts use `.test` domains and lab-only passwords. They are not real credentials.

| Role | Name | Email | Password |
|---|---|---|---|
| Administrator | Elena Quispe | `admin@faro.test` | `240610708` |
| Administrator | Mateo Salinas | `operaciones@faro.test` | `FaroAdmin2026!` |
| Customer | Camila Rojas | `cliente@faro.test` | `Cliente2026!` |
| Customer | Lucía Ramírez | `lucia@faro.test` | `Lucia2026!` |
| Customer | Diego Salazar | `diego@faro.test` | `Diego2026!` |

The `admin@faro.test` account is the one affected by the legacy authentication mechanism in the vulnerable build. In the patched build its password is stored with `password_hash()`, and normal sign-in keeps working.

## What Faro Store includes

- **Storefront:** editorial home page, catalog with search, category filter and sorting, product pages with related items, session cart, cash-on-delivery checkout, order confirmation, registration, login, and “My orders”.
- **Back office:** dashboard with metrics, products (create, edit, soft-deactivate, reactivate), orders (list, filter, search, detail, status updates), and ZIP product import.
- **Design:** Bootstrap 5.3.8 vendored locally, no CDN, custom CSS, and original SVG assets. A hand-crafted printed-catalog look; the back office shares the palette and typography with a more utilitarian density.
- **Data:** 3 categories, 14 products (12 active and 2 inactive), 5 users, and 5 seeded orders with varied statuses and totals.
- **Profiles:** `APP_PROFILE=vulnerable` (default) and `APP_PROFILE=fixed`, with the same UI and functional flows.

## Repository layout

```text
faro-coffee-shop-vuln-lab/
├── Dockerfile, docker-compose.yml, Makefile
├── docker/                      # Apache vhost, php.ini, entrypoint
├── app/
│   ├── public/                  # front controller, local assets, uploads
│   ├── src/                     # controllers, repositories, services, support
│   ├── views/                   # PHP templates (store, account, admin, errors)
│   ├── database/                # schema.sql and seed.php
│   ├── bin/console.php          # migrate | seed | reset | status
│   └── config/config.php
├── exploits/store_chain.py      # full unauthenticated → RCE chain
├── tests/                       # acceptance and security suites
├── docs/                        # vision, user stories, security contract
└── requirements.txt
```

## Architecture

- **Application:** PHP 8.4 on Apache, no heavy framework; custom front controller and router, simple PSR-4 autoloading, PDO with MySQL 8.4.
- **Persistence:** MySQL 8.4 with reproducible schema and seed data. `make reset` drops the tables, recreates them, and loads the seed data.
- **Sessions and forms:** PHP sessions with `HttpOnly` and `SameSite=Lax` cookies; CSRF tokens on every `POST` form.
- **Assets:** Bootstrap 5.3.8, custom CSS and JS, logo, favicon, hero, and product illustrations in SVG. Everything is local.
- **Containers:** `web` and `db`; `web` is the only published service and only on `127.0.0.1`. The entrypoint waits for MySQL, initializes the database if empty, and fixes write permissions.
- **Imported data:** the patched build stores imported images outside the public directory and serves them through `/media/imports/{file}` with a verified MIME type.

## Implemented security contract

Full details are in [`docs/02-faro-store-security-contract.md`](docs/02-faro-store-security-contract.md).

| Step | Vulnerable build (`APP_PROFILE=vulnerable`) | Patched build (`APP_PROFILE=fixed`) |
|---|---|---|
| Authentication | Unsalted MD5 and loose `==` comparison; accepts sign-in with another magic hash | `password_hash()` and `password_verify()`; no loose comparisons |
| Order search | `q` concatenated into SQL; allows `UNION` and reading other tables | Prepared statements with bound parameters |
| ZIP import | Extracts every entry into the public directory without path validation | Allows only `products.csv` and referenced images; rejects traversal, absolute paths, symlinks, and disallowed entries; stores outside the webroot |
| Verification | The full-chain script achieves command execution | The same script fails at step one and writes no files outside the batch |

Security checks: **VS-01 through VS-08**, automated in `tests/test_security.py`. The suite expects the attack to succeed on `vulnerable` and fail on `fixed`.

## Exploit chain

```bash
# With the vulnerable build running and seeded
python3 exploits/store_chain.py --base-url http://127.0.0.1:8080 --cmd id
```

Expected output (abridged):

```text
[1] Administrator session obtained through loose MD5 hash comparison.
[2] Vulnerable order search: arbitrary data read confirmed.
[3] Malicious ZIP imported; PHP file written outside the import batch.
[4] Command execution confirmed through the PHP file.

Data extracted via SQLi (admin hash): 0e4620...
Command output:
uid=33(www-data) ...
```

Against the patched build:

```bash
python3 exploits/store_chain.py --base-url http://127.0.0.1:8081 --cmd id
# [1] Magic-hash sign-in was not accepted.
# Chain not completed. ...
```

The script is intended exclusively for these local instances. Reset the vulnerable and patched builds with `make reset` / `make reset-fixed`; `make reset` also removes files generated by imports and tests.

## Tests

```bash
python3 -m pip install -r requirements.txt   # only if dependencies are missing
make test
```

The suite runs twice: against the vulnerable profile at `127.0.0.1:8080` and against the patched profile at `127.0.0.1:8081`. Every test starts from a freshly seeded database.

- **Acceptance:** 80 methods covering the **88 criteria AC-01-01 through AC-12-09** across 12 user stories. They must pass on both profiles.
- **Security:** 8 methods covering **VS-01 through VS-08**; their expected result depends on the profile.
- **Traceability:** [`docs/01-faro-store-user-stories.md`](docs/01-faro-store-user-stories.md) contains 56 business rules, 88 Gherkin criteria, and the BR ↔ AC matrix.

Running a subset:

```bash
FARO_MODES=vulnerable python3 tests/run_tests.py
FARO_MODES=fixed python3 tests/run_tests.py

# One module only (with the environment already running)
FARO_TARGET_URL=http://127.0.0.1:8080 FARO_TARGET_MODE=vulnerable \
  python3 -m unittest discover -s tests -p 'test_us01_us04.py'
```

Acceptance tests are grouped by story in `tests/test_us01_us04.py`, `tests/test_us05_us08.py`, and `tests/test_us09_us12.py`. The mapping between a test method and its criterion is in the method name (`test_ac_XX_YY...`).

## Documentation

- [`docs/README.md`](docs/README.md) — index.
- [`docs/00-faro-vision.md`](docs/00-faro-vision.md) — vision, scope, roles, data model, brand, and architecture.
- [`docs/01-faro-store-user-stories.md`](docs/01-faro-store-user-stories.md) — user stories, business rules, Gherkin, and traceability.
- [`docs/02-faro-store-security-contract.md`](docs/02-faro-store-security-contract.md) — intentional flaws, patch, verifications, and publication rules.
- [`docs/03-verification-results.md`](docs/03-verification-results.md) — acceptance and security run results, exploit chain, and blog build.

## Publication and scope

- The blog's `/labs` section presents the lab and links to the repository and writeup. The application itself contains no lab labels, hints, or vulnerability names.
- Faro Hub and Faro Reports are **not** implemented; their preliminary scope lives in the vision document.
- The OSS audit and the talk/demo remain next steps for the portfolio, outside this repository.
