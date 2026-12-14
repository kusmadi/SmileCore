<?php

declare(strict_types=1);

namespace SmileCore\Auth;

use Closure;

/**
 * Authorization decisions (blueprint §9.3): named closures (policies) first, then RBAC
 * permissions. Every decision happens on the server; UI visibility is never the control.
 */
final class Gate
{
    /**
     * @var array<string, Closure(User, mixed): bool>
     */
    private array $abilities = [];

    public function __construct(private readonly Rbac $rbac)
    {
    }

    /**
     * @param Closure(User, mixed): bool $callback
     */
    public function define(string $ability, Closure $callback): void
    {
        $this->abilities[$ability] = $callback;
    }

    public function allows(?User $user, string $ability, mixed $resource = null): bool
    {
        if (!$user instanceof User || !$user->isActive()) {
            return false;
        }

        $userId = (int) $user->getKey();

        if ($this->rbac->isSystem($userId)) {
            return true;
        }

        if (isset($this->abilities[$ability])) {
            return (bool) ($this->abilities[$ability])($user, $resource);
        }

        return $this->rbac->hasPermission($userId, $ability);
    }

    public function denies(?User $user, string $ability, mixed $resource = null): bool
    {
        return !$this->allows($user, $ability, $resource);
    }
}
