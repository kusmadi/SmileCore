<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Smile;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use SmileCore\Database\Schema\Blueprint;
use SmileCore\Smile\Field;
use SmileCore\Smile\FieldSet;

final class FieldForeignKeyTest extends TestCase
{
    public function testForeignKeyLineUsesReferencesAndOnDelete(): void
    {
        $field = Field::fromArray('class_room_id', [
            'type' => 'foreignId',
            'nullable' => true,
            'references' => 'class_rooms.id',
            'onDelete' => 'Cascade',
        ]);

        self::assertSame('cascade', $field->onDelete);
        self::assertSame(
            "\$table->foreign('class_room_id')->references('id')->on('class_rooms')->onDelete('cascade');",
            $field->foreignKeyLine(),
        );
    }

    public function testForeignKeyLineIsOmittedWithoutReferences(): void
    {
        $field = Field::fromArray('class_room_id', ['type' => 'foreignId']);

        self::assertNull($field->onDelete);
        self::assertNull($field->foreignKeyLine());
    }

    public function testOnDeleteIsKeptInTheRoundTrip(): void
    {
        $definition = [
            'type' => 'foreignId',
            'nullable' => true,
            'references' => 'class_rooms.id',
            'onDelete' => 'set null',
        ];

        self::assertSame($definition, Field::fromArray('class_room_id', $definition)->toArray());
    }

    public function testMigrationsAddTheForeignKeyAfterTheColumns(): void
    {
        $fields = new FieldSet('students', 'Student', [
            Field::fromArray('name', ['type' => 'string', 'length' => 150]),
            Field::fromArray('class_room_id', [
                'type' => 'foreignId',
                'nullable' => true,
                'references' => 'class_rooms.id',
                'onDelete' => 'restrict',
            ]),
        ]);

        $body = $fields->migrationBody();

        self::assertStringContainsString("\$table->foreignId('class_room_id')->nullable();", $body);
        self::assertStringContainsString(
            "\$table->foreign('class_room_id')->references('id')->on('class_rooms')->onDelete('restrict');",
            $body,
        );
    }

    public function testUnknownOnDeleteActionIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Aksi onDelete tidak dikenal');

        Field::fromArray('class_room_id', [
            'type' => 'foreignId',
            'references' => 'class_rooms.id',
            'onDelete' => 'delete',
        ]);
    }

    public function testOnDeleteWithoutReferencesIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('tanpa "references"');

        Field::fromArray('class_room_id', ['type' => 'foreignId', 'onDelete' => 'cascade']);
    }

    public function testBlueprintCompilesAForeignKeyConstraint(): void
    {
        $blueprint = new Blueprint('posts');
        $blueprint->id();
        $blueprint->foreignId('user_id');
        $blueprint->foreign('user_id')->references('id')->on('users')->onDelete('cascade');

        self::assertStringContainsString(
            'foreign key (`user_id`) references `users` (`id`) on delete cascade',
            $blueprint->toSql(),
        );
    }

    public function testBlueprintRejectsAnIncompleteForeignKey(): void
    {
        $blueprint = new Blueprint('posts');
        $blueprint->id();
        $blueprint->foreign('user_id')->references('id');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('membutuhkan references() dan on()');

        $blueprint->toSql();
    }
}
