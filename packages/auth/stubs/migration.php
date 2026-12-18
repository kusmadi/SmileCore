<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        // Setiap tabel dibuat hanya bila belum ada. Skeleton aplikasi sudah memiliki
        // migration `api_tokens`, dan MySQL tidak mendukung DDL transaksional: bila satu
        // `create` gagal di tengah, migration tidak tercatat dan harus bisa dijalankan
        // ulang tanpa error "table already exists".
        if (!$schema->hasTable('users')) {
            $schema->create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120);
                $table->string('email', 190)->unique();
                $table->string('password', 255);
                $table->dateTime('email_verified_at')->nullable();
                $table->string('status', 20)->default('active')->index();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('password_reset_tokens')) {
            $schema->create('password_reset_tokens', function (Blueprint $table): void {
                $table->id();
                $table->string('email', 190)->index();
                $table->string('token_hash', 64)->index();
                $table->dateTime('expires_at');
                $table->dateTime('used_at')->nullable();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('api_tokens')) {
            $schema->create('api_tokens', function (Blueprint $table): void {
                $table->id();
                $table->bigInteger('user_id')->index();
                $table->string('name', 120)->default('api');
                $table->string('token_hash', 64)->unique();
                $table->text('abilities');
                $table->dateTime('last_used_at')->nullable();
                $table->dateTime('expires_at')->nullable()->index();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('remember_tokens')) {
            $schema->create('remember_tokens', function (Blueprint $table): void {
                $table->id();
                $table->string('selector', 32)->unique();
                $table->string('validator_hash', 64);
                $table->bigInteger('user_id')->index();
                $table->string('password_hash', 255);
                $table->dateTime('expires_at')->index();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('two_factor_authentications')) {
            $schema->create('two_factor_authentications', function (Blueprint $table): void {
                $table->id();
                $table->bigInteger('user_id')->index();
                $table->string('secret', 255);
                $table->dateTime('confirmed_at')->nullable();
                $table->text('recovery_codes')->nullable();
                $table->bigInteger('last_used_step')->nullable();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('auth_sessions')) {
            $schema->create('auth_sessions', function (Blueprint $table): void {
                $table->id();
                $table->string('session_hash', 64)->unique();
                $table->bigInteger('user_id')->index();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('login_attempts')) {
            $schema->create('login_attempts', function (Blueprint $table): void {
                $table->id();
                $table->string('email', 190);
                $table->string('ip', 45)->index();
                $table->boolean('success')->default(false);
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('login_histories')) {
            $schema->create('login_histories', function (Blueprint $table): void {
                $table->id();
                $table->bigInteger('user_id')->nullable()->index();
                $table->string('email', 190)->index();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->boolean('success')->default(false);
                $table->dateTime('created_at')->index();
                $table->dateTime('updated_at')->nullable();
            });
        }

        if (!$schema->hasTable('social_accounts')) {
            $schema->create('social_accounts', function (Blueprint $table): void {
                $table->id();
                $table->bigInteger('user_id')->index();
                $table->string('provider', 30);
                $table->string('provider_uid', 220)->unique();
                $table->string('provider_user_id', 190);
                $table->string('email', 190)->nullable();
                $table->string('name', 120)->nullable();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('roles')) {
            $schema->create('roles', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 80)->unique();
                $table->string('label', 120);
                $table->boolean('is_system')->default(false);
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('permissions')) {
            $schema->create('permissions', function (Blueprint $table): void {
                $table->id();
                $table->string('name', 120)->unique();
                $table->string('group', 80)->default('general')->index();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('role_permission')) {
            $schema->create('role_permission', function (Blueprint $table): void {
                $table->id();
                $table->integer('role_id')->index();
                $table->integer('permission_id')->index();
                $table->timestamps();
            });
        }

        if (!$schema->hasTable('user_role')) {
            $schema->create('user_role', function (Blueprint $table): void {
                $table->id();
                $table->integer('user_id')->index();
                $table->integer('role_id')->index();
                $table->timestamps();
            });
        }

        // Throttle menghitung email + ip + success di dalam jendela waktu; pemangkasan
        // menyaring created_at saja. Dua indeks ini yang melayani kedua query itu.
        $schema->createIndex('login_attempts', ['email', 'ip', 'success', 'created_at']);
        $schema->createIndex('login_attempts', 'created_at');
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('user_role');
        $schema->dropIfExists('role_permission');
        $schema->dropIfExists('permissions');
        $schema->dropIfExists('social_accounts');
        $schema->dropIfExists('roles');
        // `api_tokens` mungkin dibuat migration API aplikasi, bukan oleh migration ini,
        // jadi tabel itu tidak dihapus di sini.
        $schema->dropIfExists('login_histories');
        $schema->dropIfExists('auth_sessions');
        $schema->dropIfExists('two_factor_authentications');
        $schema->dropIfExists('remember_tokens');
        $schema->dropIfExists('login_attempts');
        $schema->dropIfExists('password_reset_tokens');
        $schema->dropIfExists('users');
    }
};
