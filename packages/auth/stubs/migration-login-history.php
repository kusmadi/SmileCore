<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

/*
 * Upgrade path untuk instalasi yang dibuat sebelum tabel riwayat login ada.
 * Penjaga hasTable membuat migration aman dijalankan setelah instalasi baru.
 */
return new class extends Migration {
    public function up(Schema $schema): void
    {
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
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('login_histories');
    }
};
