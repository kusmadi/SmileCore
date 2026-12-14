<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('failed_jobs', function (Blueprint $table): void {
            $table->id();
            $table->string('queue', 80)->index();
            $table->text('payload');
            $table->integer('attempts')->default(0);
            $table->text('exception');
            $table->dateTime('failed_at')->index();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('failed_jobs');
    }
};
