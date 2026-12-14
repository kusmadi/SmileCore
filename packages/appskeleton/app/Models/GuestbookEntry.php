<?php

declare(strict_types=1);

namespace App\Models;

use SmileCore\Database\Orm\Model;

final class GuestbookEntry extends Model
{
    protected string $table = 'guestbook_entries';

    /**
     * Hanya kolom ini yang boleh diisi lewat mass assignment.
     *
     * @var list<string>
     */
    protected array $fillable = ['name', 'message'];

    /**
     * @var array<string, string>
     */
    protected array $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];
}
