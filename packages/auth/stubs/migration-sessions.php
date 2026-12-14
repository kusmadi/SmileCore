<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        if ($schema->hasTable('auth_sessions')) {
            return;
        }

        $schema->create('auth_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('session_hash', 64)->unique();
            $table->bigInteger('user_id')->index();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('auth_sessions');
    }
};
