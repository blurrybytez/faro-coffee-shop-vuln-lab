# Faro Store — Security contract for the first lab

**Version:** 0.1  
**Status:** defined; not implemented.  
**Scope:** vulnerable version and patched version of Faro Store.

This document does not describe functional business rules. It describes the **intentional deviations** of the vulnerable version, how they are fixed and how the lab is verified to work. The correct functional rules are in `01-faro-store-user-stories.md`.

---

## 1. Lab rules

1. Faro Store is an **intentionally vulnerable** environment, only for local execution and authorized study.
2. No vulnerable instance is published on the internet. The public version, if any, is always the patched one.
3. The application contains no notices, labels, vulnerability names, comments like `// VULNERABLE`, routes with `debug` or `hack`, or error messages that reveal the internal cause.
4. The data, brands, texts and images are fictional and original.
5. The chains are documented in the repo and in `/labs`; not inside the interface.
6. Every intentional defect must have a fix in the patched version and an automated test that fails before and passes after.
7. The patched version must retain all functional flows and the same user experience.

---

## 2. Faro Store main chain

**Goal:** start from an unauthenticated session and reach code execution on the web server.

| Step | Surface | Intentional defect | Result |
|---|---|---|---|
| 1 | Legacy sign-in | Unsalted MD5 passwords and loose `==` comparison | A visitor authenticates as administrator using a magic hash |
| 2 | Back office → Orders → search | Search concatenated into SQL | Reading arbitrary data from the database |
| 3 | Back office → Import ZIP | Extraction of ZIP entries without validating the canonical path or the referenced images | Writing a PHP file into the public directory and remote command execution |

The chain is considered reproducible when an exploit script, starting without a session, completes all three steps and obtains system command output in the vulnerable version.

---

## 3. Intentional defects and fixes

### 3.1 Legacy authentication with MD5 and loose comparison

**Vulnerable version**

- All users are stored with `contrasena_hash = md5(contrasena)`.
- Sign-in compares `md5(contrasena_ingresada) == contrasena_hash` using PHP's loose comparison.
- The seed administrator account has a password whose MD5 is a magic hash with the format `0e[0-9]+`.
- The login form shows no hints and does not distinguish between a nonexistent user and an incorrect password.

**Intended effect**

- A visitor can authenticate as the administrator account by sending another password whose MD5 is also a magic hash, without knowing the real password.
- The attack is possible because of the combination of unsalted MD5 and loose comparison; not because of a backdoor.

**Patched version**

- Storage with `password_hash()` and verification with `password_verify()`.
- No loose hash comparisons.
- Seed accounts are regenerated with secure hashes. The administrator password is no longer a magic hash.
- Normal sign-in still works.

**Verification**

- `VS-01`: in the vulnerable version, the script completes step 1 and obtains an administrator session without knowing the seed password.
- `VS-02`: in the patched version, the same attempt returns the generic credentials error and does not create a session.

---

### 3.2 SQL injection in back-office order search

**Vulnerable version**

- The `q` parameter of `/admin/orders` is concatenated into the SQL query that searches by order number or customer email.
- The query runs with a database user with enough privileges to read system tables and server files.
- The response shows the orders returned by the query, allowing data retrieval through `UNION` or controlled errors.

**Intended effect**

- An authenticated administrator can extract information from any table, including users and hashes, and read system files that the MySQL user can read.
- Legitimate search by order number or email still works.

**Patched version**

- Prepared queries with bound parameters for `q` and `status`.
- The application's database user no longer has file-read privileges or unnecessary permissions.
- Validation and normalization of filters.

**Verification**

- `VS-03`: in the vulnerable version, a test payload returns a canary value from another table; normal search still works.
- `VS-04`: in the patched version, the same payload returns no foreign data, produces no SQL errors and normal search still works.

---

### 3.3 Insecure ZIP import (Zip Slip) and PHP execution

**Vulnerable version**

- The import accepts a ZIP with `products.csv` and an `images/` folder.
- The code extracts all entries from the ZIP into a directory under the public directory without checking that the canonical path stays inside it, without rejecting absolute paths or `..`, and without limiting itself to the images referenced by the CSV.
- A `.php` file included in the ZIP can end up inside the public directory and be executed by the web server.
- A valid ZIP with the expected CSV still shows the normal import summary.

**Intended effect**

- An authenticated administrator can write a PHP file to a public path and execute it from the browser, achieving command execution.

**Patched version**

- Validation of each entry: only relative paths inside `images/`, no `..`, no absolute paths, no symlinks and no entries not referenced by the CSV.
- Images are saved with a generated name and a whitelisted extension (`.jpg`, `.jpeg`, `.png`, `.webp`); the original name is never kept.
- Imported files are stored outside the executable directory or served through a controller that does not interpret PHP.
- Size, count and type limits are validated before writing.
- The import remains all-or-nothing.

**Verification**

- `VS-05`: in the vulnerable version, the script completes step 3 and obtains the output of a system command.
- `VS-06`: in the patched version, a ZIP with a traversal entry is rejected, nothing is written outside the intended directory and no PHP execution takes place.
- `VS-07`: a valid ZIP is imported correctly in both versions.

---

## 4. Security verification matrix

| ID | Verification | Vulnerable version | Patched version |
|---|---|---|---|
| VS-01 | Administrator sign-in via magic hash | Pass | Fail |
| VS-02 | Normal administrator sign-in with the seed password | Pass | Pass |
| VS-03 | Extraction of a canary value via order search | Pass | Fail |
| VS-04 | Legitimate order search by number and email | Pass | Pass |
| VS-05 | PHP write and command execution via ZIP | Pass | Fail |
| VS-06 | Rejection of a ZIP entry with path traversal | Fail | Pass |
| VS-07 | Import of a valid ZIP | Pass | Pass |
| VS-08 | The full-chain script obtains command output | Pass | Fail |

Convention: “Pass” means the verification obtains the expected result for that version; “Fail” means the attack or vulnerable condition does not reproduce.

---

## 5. Evidence requirements

To publish Faro Store as a lab, at minimum the following must be kept:

1. Vulnerable version reproducible via `APP_PROFILE=vulnerable` and `make up`.
2. Patched version reproducible via `APP_PROFILE=fixed` and `make up-fixed`.
3. Reproducible exploit script that runs the full chain.
4. Automated tests for `VS-01` through `VS-08`.
5. Functional tests for the flows in `01-faro-store-user-stories.md`.
6. README with warning, commands, seed credentials and local scope.
7. Writeup with timeline, hypotheses, root cause, exploit and patch.
8. Demo video of the chain and the before/after.
9. Page in `/labs` summarizing the lab and linking the evidence.

---

## 6. Prohibitions inside the application

The following must not appear in Faro Store:

- Texts such as “lab”, “vulnerable”, “exploit”, “exploitation”, “payload”, “CTF”, “challenge” or “hack”.
- Vulnerability names in titles, buttons, routes, `data-*` attributes, CSS classes or visible comments.
- Comments in the source code pointing out the defect, for example `// insecure comparison` or `// do not validate paths`.
- Test credentials shown in the interface.
- Links to writeups, exploit repositories or lab documentation from the store or the back office.
- Data belonging to real people, real brands or third-party content.

The following should appear in the repository README, in `SECURITY.md` and in `/labs`, outside the app experience.
