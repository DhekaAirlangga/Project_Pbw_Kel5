# CodeIgniter 4 PHP Runtime

CI4 4.7.6 needs PHP 8.2 or newer plus the `intl` and `mbstring` extensions; verify that required extensions are enabled in the active PHP configuration.

## What Happened

For Project_Pbw_Kel5 task t3, PHP 8.2.12 and Composer 2.8.12 were already active. The XAMPP PHP 8.2.12 installation had `php_intl.dll`, but `extension=intl` was commented in `php.ini`. Enabling that setting allowed Composer to install the CI4 v4.7.6 starter in a disposable directory and allowed `php spark` plus an HTTP 200 startup probe to pass.

## Takeaway

Before creating or resolving a CI4 project, check `php -m` for `intl` and `mbstring` using the same PHP binary Composer resolves. If `intl` is present but disabled, enable the matching extension in the active `php.ini`, then start a fresh CLI process and confirm the module loads. Do not silently substitute the requested PHP/Composer versions.

## History

- 2026-12-02 (Project_Pbw_Kel5/t3): initial
