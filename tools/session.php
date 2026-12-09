<?php

function startParkirSession(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
}

function syncParkirAuthContext(): void
{
    if (!isset($_SESSION['auth_contexts']) || !is_array($_SESSION['auth_contexts'])) {
        $_SESSION['auth_contexts'] = [];
    }

    $role = $_SESSION['_active_auth_role'] ?? null;
    if (in_array($role, ['manager', 'faculty_admin', 'civitas', 'mitra'], true)
        && is_array($_SESSION['user_data'] ?? null)) {
        $_SESSION['auth_contexts'][$role] = $_SESSION['user_data'];
    }

    $legacyRole = $_SESSION['auth_role'] ?? null;
    if (in_array($legacyRole, ['manager', 'faculty_admin', 'civitas', 'mitra'], true)
        && !isset($_SESSION['auth_contexts'][$legacyRole])
        && is_array($_SESSION['user_data'] ?? null)) {
        $_SESSION['auth_contexts'][$legacyRole] = $_SESSION['user_data'];
    }
}

function activateParkirAuthContext(string $role): bool
{
    syncParkirAuthContext();

    if (!isset($_SESSION['auth_contexts'][$role])
        || !is_array($_SESSION['auth_contexts'][$role])) {
        unset($_SESSION['auth_role'], $_SESSION['user_data'], $_SESSION['_active_auth_role']);
        return false;
    }

    $_SESSION['auth_role'] = $role;
    $_SESSION['user_data'] = $_SESSION['auth_contexts'][$role];
    $_SESSION['_active_auth_role'] = $role;

    return true;
}

function saveParkirAuthContext(string $role, array $userData): void
{
    syncParkirAuthContext();

    if ($_SESSION['auth_contexts'] === []) {
        session_regenerate_id(true);
    }

    $_SESSION['auth_contexts'][$role] = $userData;
    activateParkirAuthContext($role);
}

function clearParkirAuthContext(string $role): void
{
    syncParkirAuthContext();
    unset($_SESSION['auth_contexts'][$role]);

    if (($_SESSION['_active_auth_role'] ?? null) === $role) {
        unset($_SESSION['auth_role'], $_SESSION['user_data'], $_SESSION['_active_auth_role']);
    }
}
