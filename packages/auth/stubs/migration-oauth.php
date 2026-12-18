<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

/*
 * Upgrade path untuk instalasi yang dibuat sebelum tabel OAuth/social account ada.
 */
return new class extends Migration {
    public function up(Schema $schema): void
    {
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
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('social_accounts');
    }
};
