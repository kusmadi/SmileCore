<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('queue', 80)->index();
            $table->text('payload');
            $table->integer('attempts')->default(0);
            $table->integer('max_attempts')->default(3);
            $table->integer('retry_after')->default(60);
            $table->dateTime('available_at')->index();
            $table->dateTime('reserved_at')->nullable()->index();
            $table->dateTime('created_at');
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('jobs');
    }
};
