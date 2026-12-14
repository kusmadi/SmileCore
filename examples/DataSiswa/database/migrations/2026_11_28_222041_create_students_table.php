<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Database\Schema\Schema;

return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->create('students', function (Blueprint $table): void {
            $table->id();
            $table->string('nis', 20)->unique();
            $table->string('name', 120)->index();
            $table->enum('gender', ['L', 'P'])->default('L');
            $table->string('class_room', 20)->index();
            $table->date('birth_date')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->enum('status', ['active', 'inactive', 'graduated'])->default('active');
            $table->timestamps();
        });
    }

    public function down(Schema $schema): void
    {
        $schema->dropIfExists('students');
    }
};
