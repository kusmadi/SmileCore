<?php

declare(strict_types=1);

namespace SmileCore\Tests\Support\Database;

use SmileCore\Database\Orm\Model;

final class TestProfile extends Model
{
    protected string $table = 'test_profiles';

    protected bool $timestamps = false;

    /**
     * @var list<string>
     */
    protected array $fillable = ['test_user_id', 'bio'];
}
