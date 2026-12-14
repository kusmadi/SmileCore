<?php

declare(strict_types=1);

use SmileCore\Database\Migration\Migration;
use SmileCore\Database\Schema\Schema;

/*
 * Upgrade path for installations created before the login_attempts indexes existed.
 * `createIndex()` is idempotent: it does nothing when the index or the table is already
 * in the requested state, so running this migration twice is safe.
 */
return new class extends Migration {
    public function up(Schema $schema): void
    {
        $schema->createIndex('login_attempts', ['email', 'ip', 'success', 'created_at']);
        $schema->createIndex('login_attempts', 'created_at');
    }
};
