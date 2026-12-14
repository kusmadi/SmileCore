<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use SmileCore\Database\Connection\Connection;

/**
 * Role/permission lookups (blueprint §9.2). Roles are additive; a role with `is_system`
 * grants every permission, which is the documented super-admin mechanism.
 */
final class Rbac
{
    /**
     * @var array<int, list<string>>
     */
    private array $roleCache = [];

    /**
     * @var array<int, list<string>>
     */
    private array $permissionCache = [];

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * @return list<string>
     */
    public function roles(int $userId): array
    {
        if (isset($this->roleCache[$userId])) {
            return $this->roleCache[$userId];
        }

        $roleIds = $this->connection->table('user_role')
            ->where('user_id', $userId)
            ->pluck('role_id');

        $names = [];

        if ($roleIds !== []) {
            $names = $this->connection->table('roles')
                ->whereIn('id', array_map('intval', $roleIds))
                ->pluck('name');
        }

        /** @var list<string> $names */
        return $this->roleCache[$userId] = $names;
    }

    public function hasRole(int $userId, string $role): bool
    {
        return in_array($role, $this->roles($userId), true);
    }

    public function isSystem(int $userId): bool
    {
        $roleIds = $this->connection->table('user_role')
            ->where('user_id', $userId)
            ->pluck('role_id');

        if ($roleIds === []) {
            return false;
        }

        return $this->connection->table('roles')
            ->whereIn('id', array_map('intval', $roleIds))
            ->where('is_system', 1)
            ->exists();
    }

    /**
     * @return list<string>
     */
    public function permissions(int $userId): array
    {
        if (isset($this->permissionCache[$userId])) {
            return $this->permissionCache[$userId];
        }

        if ($this->isSystem($userId)) {
            /** @var list<string> $all */
            $all = $this->connection->table('permissions')->pluck('name');

            return $this->permissionCache[$userId] = $all;
        }

        $roleIds = $this->connection->table('user_role')
            ->where('user_id', $userId)
            ->pluck('role_id');

        if ($roleIds === []) {
            return $this->permissionCache[$userId] = [];
        }

        $permissionIds = $this->connection->table('role_permission')
            ->whereIn('role_id', array_map('intval', $roleIds))
            ->pluck('permission_id');

        if ($permissionIds === []) {
            return $this->permissionCache[$userId] = [];
        }

        /** @var list<string> $names */
        $names = $this->connection->table('permissions')
            ->whereIn('id', array_map('intval', $permissionIds))
            ->pluck('name');

        return $this->permissionCache[$userId] = $names;
    }

    public function hasPermission(int $userId, string $permission): bool
    {
        return in_array($permission, $this->permissions($userId), true);
    }
}
