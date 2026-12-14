<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

/*
 * Upgrade path for installations created before two-factor authentication existed.
 * The `hasTable` guard makes it safe to run after a fresh install that already has the
 * table from the create migration.
 */
return new class extends Migration {
    public function up(Schema $schema): void
    {
        if ($schema->hasTable('two_factor_authentications')) {
            return;
        }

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

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('two_factor_authentications');
    }
};
