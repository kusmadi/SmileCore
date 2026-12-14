<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('notifications', function (Blueprint $table): void {
            $table->string('id', 36)->primary();
            $table->string('type', 191)->index();
            $table->string('notifiable_type', 191)->index();
            $table->string('notifiable_id', 191)->index();
            $table->text('data');
            $table->dateTime('read_at')->nullable()->index();
            $table->dateTime('created_at')->index();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('notifications');
    }
};
