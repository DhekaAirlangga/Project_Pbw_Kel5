# Composer Lockfile CVE Audits

Separate Composer executable findings from advisories in an application's locked packages, and use Composer's audit command when a shared scanner does not accept Composer.

## What Happened

For PARKIRKU task t10, `appmod-cve-assessment` accepted only Maven, NuGet, and npm ecosystems. The root lockfile contained 33 packages; `composer audit --locked --format=json` reported no advisories. Earlier repository artifacts concerned Composer 2.8.12 internals, whereas the currently approved CLI is 2.11.3, so those results were retained as historical rather than misreported as application-package findings.

## Takeaway

When Composer is outside a scanner's supported ecosystems, record the fallback limitation and use `composer audit --locked` as a current package-advisory cross-check. Keep the executable's embedded dependencies in a distinct scope from `composer.lock`.

## History

- 2026-12-02 (PARKIRKU/t10): initial
