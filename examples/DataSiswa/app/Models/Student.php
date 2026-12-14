<?php

declare(strict_types=1);

namespace App\Models;

use SmileCore\Database\Orm\Model;

/**
 * Model hasil `smile bake`.
 *
 * Tabel: `students`. Field dan cast mengikuti database/schema/students.php.
 */
final class Student extends Model
{
    protected string $table = 'students';

    /**
     * Kolom yang boleh diisi lewat mass assignment.
     *
     * @var list<string>
     */
    protected array $fillable = ['nis', 'name', 'gender', 'class_room', 'birth_date', 'phone', 'address', 'status'];

    /**
     * @var array<string, string>
     */
    protected array $casts = [
        'birth_date' => 'date',
    ];
}
