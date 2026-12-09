<?php

namespace App\Services;

use CodeIgniter\Session\Session;

/**
 * Keeps each authenticated PARKIRKU role in its own CI4 session context.
 *
 * The legacy aliases remain synchronized because existing views and flows
 * still use auth_role/user_data, while authorization always chooses a role
 * from the current route.
 */
class RoleContextService
{
    public const ROLES = ['manager', 'faculty_admin', 'civitas', 'mitra'];

    private Session $session;

    public function __construct(?Session $session = null)
    {
        $this->session = $session ?? service('session');
    }

    public function synchronize(): array
    {
        $contexts = $this->session->get('auth_contexts');
        if (! is_array($contexts)) {
            $contexts = [];
        }

        $activeRole = $this->session->get('_active_auth_role');
        $userData = $this->session->get('user_data');
        if ($this->isRole($activeRole) && is_array($userData)) {
            $contexts[$activeRole] = $userData;
        }

        $legacyRole = $this->session->get('auth_role');
        if ($this->isRole($legacyRole)
            && ! isset($contexts[$legacyRole])
            && is_array($userData)) {
            $contexts[$legacyRole] = $userData;
        }

        $this->session->set('auth_contexts', $contexts);

        return $contexts;
    }

    public function activate(string $role): bool
    {
        $contexts = $this->synchronize();
        if (! $this->isRole($role) || ! isset($contexts[$role]) || ! is_array($contexts[$role])) {
            $this->session->remove(['auth_role', 'user_data', '_active_auth_role']);

            return false;
        }

        $this->session->set([
            'auth_role'         => $role,
            'user_data'         => $contexts[$role],
            '_active_auth_role' => $role,
        ]);

        return true;
    }

    public function save(string $role, array $userData): void
    {
        if (! $this->isRole($role)) {
            throw new \InvalidArgumentException('Unknown PARKIRKU authentication role.');
        }

        $contexts = $this->synchronize();
        if ($contexts === []) {
            $this->session->regenerate(true);
        }
        $contexts[$role] = $userData;
        $this->session->set('auth_contexts', $contexts);
        $this->activate($role);
    }

    public function updateActive(string $role, array $userData): void
    {
        $contexts = $this->synchronize();
        if (! isset($contexts[$role])) {
            return;
        }

        $contexts[$role] = array_merge($contexts[$role], $userData);
        $this->session->set('auth_contexts', $contexts);
        if ($this->session->get('_active_auth_role') === $role) {
            $this->activate($role);
        }
    }

    public function clear(string $role): void
    {
        $contexts = $this->synchronize();
        unset($contexts[$role]);
        $this->session->set('auth_contexts', $contexts);

        if ($this->session->get('_active_auth_role') === $role) {
            $this->session->remove(['auth_role', 'user_data', '_active_auth_role']);
        }
    }

    public function activeRole(): ?string
    {
        $role = $this->session->get('_active_auth_role') ?? $this->session->get('auth_role');

        return $this->isRole($role) ? $role : null;
    }

    public function currentUser(): array
    {
        $user = $this->session->get('user_data');

        return is_array($user) ? $user : [];
    }

    public function isRole(mixed $role): bool
    {
        return is_string($role) && in_array($role, self::ROLES, true);
    }
}
