#!/usr/bin/env python3
"""Run the acceptance and security suite against both Faro Store profiles."""
from __future__ import annotations

import os
import subprocess
import sys
import time
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
TARGETS = {
    "vulnerable": os.environ.get("FARO_VULNERABLE_URL", "http://127.0.0.1:8080"),
    "fixed": os.environ.get("FARO_FIXED_URL", "http://127.0.0.1:8081"),
}


def main() -> int:
    requested = os.environ.get("FARO_MODES", "vulnerable,fixed")
    modes = [m.strip() for m in requested.split(",") if m.strip()]
    unknown = [m for m in modes if m not in TARGETS]
    if unknown:
        print(f"Unknown profile: {', '.join(unknown)}. Use vulnerable, fixed.", file=sys.stderr)
        return 2

    results: dict[str, tuple[int, float]] = {}
    for mode in modes:
        env = os.environ.copy()
        env["FARO_TARGET_MODE"] = mode
        env["FARO_TARGET_URL"] = TARGETS[mode]
        print("\n" + "=" * 72)
        print(f"Faro Store — full suite on profile: {mode.upper()} ({TARGETS[mode]})")
        print("=" * 72, flush=True)
        started = time.time()
        proc = subprocess.run(
            [sys.executable, "-m", "unittest", "discover", "-s", "tests", "-p", "test_*.py"],
            cwd=ROOT,
            env=env,
        )
        results[mode] = (proc.returncode, time.time() - started)

    print("\n" + "=" * 72)
    print("Run summary")
    print("=" * 72)
    failed = False
    for mode, (code, elapsed) in results.items():
        status = "OK" if code == 0 else "FAILED"
        print(f"  {mode:<11} {status:<6} {elapsed:5.1f} s")
        failed = failed or code != 0
    print("\nThe acceptance suite must pass on both profiles.")
    print("Security checks VS-01..VS-08 expect the attack to succeed on vulnerable and fail on fixed.")
    return 1 if failed else 0


if __name__ == "__main__":
    raise SystemExit(main())
