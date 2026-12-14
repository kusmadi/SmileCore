<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('guestbook_entries', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80);
            $table->string('message', 500);
            $table->timestamps();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('guestbook_entries');
    }
};
