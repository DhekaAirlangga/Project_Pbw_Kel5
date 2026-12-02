# Composer Pinned-Version Advisories

When a required Composer release is within an upstream advisory range, the official bundled PHAR cannot be security-patched without changing or rebuilding the toolchain.

## What Happened

For Project_Pbw_Kel5 task t3.1, Composer 2.8.12 diagnosed 11 advisories across its own package and embedded Symfony Filesystem/Process components. The minimum upstream Composer fixes were newer than the then-mandated exact version. Manually patching PHAR contents would break official provenance and reproducibility, so the exact version was retained and the blocker documented. After the user approved upgrading Composer, task t3.1 revalidated the active Composer 2.11.3: `composer diagnose --no-interaction` exited 0 and reported both the Composer version and its bundled dependency vulnerability check as OK. The project still had no `composer.json` or lockfile, so project dependencies were not audited.

The Composer scanner was not available via `appmod-cve-assessment`, whose accepted ecosystems are Maven, NuGet, and npm. `composer diagnose`, PHAR package metadata, and official advisories provided the initial evidence; the post-upgrade Composer diagnostic verified the current toolchain.

## Takeaway

For an immutable Composer version requirement, do not alter/repack the PHAR or represent mitigations (trusted repositories, `--prefer-dist`, no `p4` executable) as remediation. Record the affected versions, upstream patched versions, exact scan status, and interim risk controls; escalate for explicit approval to move to a fixed Composer release. Once an upgrade is approved, verify the active binary and rerun `composer diagnose --no-interaction`; report that toolchain result separately from application dependency scanning.

## History

- 2026-12-02 (Project_Pbw_Kel5/t3.1): initial
- 2026-12-02 (Project_Pbw_Kel5/t3.1): confirmed Composer 2.11.3 has a clean bundled-dependency diagnostic after the approved update.
