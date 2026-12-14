<?php

declare(strict_types=1);

namespace App\Models;

use SmileCore\Auth\User as AuthUser;

/**
 * Model user aplikasi. Tambahkan relasi/accessor di sini; autentikasi dan RBAC memakai
 * kelas ini melalui config auth.model.
 */
final class User extends AuthUser
{
}
