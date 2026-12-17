# Faro Store — Verification results

**Date:** 2026-12-16  
**Environment:** local Docker Compose; `faro-store-vulnerable` profile (`127.0.0.1:8080`) and `faro-store-fixed` profile (`127.0.0.1:8081`).

## 1. Full suite

Command:

```bash
make test   # runs python3 tests/run_tests.py against both profiles
```

Result:

| Profile | Methods run | Result | Time |
|---|---:|---|---:|
| `vulnerable` | 88 | OK | 83.5 s |
| `fixed` | 88 | OK | 178.2 s |

Each profile runs:

- **80 acceptance methods** covering the 88 criteria `AC-01-01` to `AC-12-09`.
- **8 security methods** covering `VS-01` to `VS-08`.

The acceptance suite must pass on both profiles. The security checks expect the attack to succeed in `vulnerable` and fail in `fixed`.

## 2. Security checks

| ID | Verification | Vulnerable | Patched |
|---|---|---|---|
| VS-01 | Administrator sign-in via magic hash | Pass | Fail |
| VS-02 | Normal administrator sign-in with the seed password | Pass | Pass |
| VS-03 | Extraction of a canary via order search | Pass | Fail |
| VS-04 | Legitimate order search by number and email | Pass | Pass |
| VS-05 | RCE through importing a malicious ZIP | Pass | Fail |
| VS-06 | Rejection of a ZIP entry with path traversal | Fail | Pass |
| VS-07 | Import of a valid ZIP and upload of its image | Pass | Pass |
| VS-08 | Full chain unauthenticated → administrator → SQLi → RCE | Pass | Fail |

## 3. Exploitation chain

```bash
make reset
python3 exploits/store_chain.py --base-url http://127.0.0.1:8080 --cmd id
```

Result in the vulnerable version: exit code `0`. The script obtained an administrator session, extracted the administrator hash via SQLi, imported the malicious ZIP and returned the output of `id` with `uid=33(www-data)`.

Result in the patched version (`--base-url http://127.0.0.1:8081`): exit code `1`. The script stops at the first step because the magic hash does not sign in.

## 4. Blog

- `npm run build` in `blurrybytez.github.io`: OK.
- Generated routes: `/labs` and `/writeups/labs/faro-store`.
- Visual review with headless Chromium of `/`, `/products`, `/products/stoneware-mug`, `/login`, `/admin` (dashboard) and `/labs`: no load errors or missing resources.
- Internal links from the `/labs` landing to the writeup: verified.

## 5. Pending outside this verification

- Demo video.
- Publishing the repository on GitHub (the landing points to `github.com/blurrybytez/faro-labs`).
- Faro Hub and Faro Reports.
- OSS audit and coordinated disclosure.
