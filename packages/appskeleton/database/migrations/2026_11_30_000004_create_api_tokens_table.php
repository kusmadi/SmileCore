<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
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

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('api_tokens');
    }
};
