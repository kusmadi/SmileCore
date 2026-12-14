<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Database;

use SmileCore\Database\Orm\Model;
use SmileCore\Database\Orm\Relations\HasMany;
use SmileCore\Database\Orm\Relations\HasOne;

final class TestUser extends Model
{
    protected string $table = 'test_users';

    /**
     * @var list<string>
     */
    protected array $fillable = ['name', 'email', 'active', 'meta'];

    /**
     * @var array<string, string>
     */
    protected array $casts = [
        'active' => 'bool',
        'meta' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function posts(): HasMany
    {
        return $this->hasMany(TestPost::class, 'user_id');
    }

    public function profile(): HasOne
    {
        return $this->hasOne(TestProfile::class);
    }
}
