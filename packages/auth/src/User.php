<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use SmileCore\Database\Orm\Model;

/**
 * Base user model (blueprint §9.2). Applications extend this class so they can add
 * relations, accessors, or policies without the package knowing about them.
 */
class User extends Model
{
    protected string $table = 'users';

    /**
     * `status` and `email_verified_at` are managed by the framework, never mass-assigned
     * from request input.
     *
     * @var list<string>
     */
    protected array $fillable = ['name', 'email', 'password'];

    /**
     * @var array<string, string>
     */
    protected array $casts = ['email_verified_at' => 'datetime'];

    public function hasRole(string $role): bool
    {
        return in_array($role, $this->roles(), true);
    }

    public function hasPermission(string $permission): bool
    {
        $rbac = new Rbac(static::resolveConnection());

        return $rbac->hasPermission((int) $this->getKey(), $permission);
    }

    /**
     * @return list<string>
     */
    public function roles(): array
    {
        $rbac = new Rbac(static::resolveConnection());

        return $rbac->roles((int) $this->getKey());
    }

    /**
     * @return list<string>
     */
    public function permissions(): array
    {
        $rbac = new Rbac(static::resolveConnection());

        return $rbac->permissions((int) $this->getKey());
    }

    public function isActive(): bool
    {
        return $this->getAttribute('status') === 'active';
    }
}
