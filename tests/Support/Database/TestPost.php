<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Database;

use SmileCore\Database\Orm\Model;
use SmileCore\Database\Orm\Relations\BelongsTo;

final class TestPost extends Model
{
    protected string $table = 'test_posts';

    protected bool $timestamps = false;

    /**
     * @var list<string>
     */
    protected array $fillable = ['user_id', 'title'];

    /**
     * @var array<string, string>
     */
    protected array $casts = ['user_id' => 'int'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(TestUser::class, 'user_id');
    }
}
