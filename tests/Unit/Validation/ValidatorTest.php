<?php

declare(strict_types=1);

namespace SmileCore\Tests\Unit\Validation;

use PHPUnit\Framework\TestCase;
use SmileCore\Validation\FormRequest;
use SmileCore\Validation\ValidationException;
use SmileCore\Validation\Validator;

final class ValidatorTest extends TestCase
{
    public function testValidatesBasicRulesAndReturnsOnlyKnownFields(): void
    {
        $validator = Validator::make([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'age' => '17',
            'role' => 'student',
            'password' => 'RahasiaPanjang1',
            'password_confirmation' => 'RahasiaPanjang1',
            'bio' => null,
            'extra' => 'diabaikan',
        ], [
            'name' => 'required|string|min:3|max:120',
            'email' => 'required|email',
            'age' => 'required|integer|between:10,20',
            'role' => 'required|in:student,teacher',
            'password' => 'required|string|min:10|confirmed',
            'bio' => 'nullable|string|max:200',
        ]);

        self::assertTrue($validator->passes());
        self::assertSame([], $validator->errors());

        $validated = $validator->validated();

        self::assertSame('Budi Santoso', $validated['name']);
        self::assertSame('17', $validated['age']);
        self::assertNull($validated['bio']);
        self::assertArrayNotHasKey('extra', $validated);
    }

    public function testCollectsIndonesianErrorsAndSupportsCustomMessages(): void
    {
        $validator = Validator::make([
            'name' => '',
            'email' => 'bukan-email',
            'age' => '9',
            'role' => 'admin',
            'password' => 'pendek',
            'password_confirmation' => 'beda',
            'website' => 'bukan-url',
            'ip' => '999.1.1.1',
            'code' => 'abc',
            'flag' => 'mungkin',
            'tags' => 'bukan-array',
            'date' => 'bukan-tanggal',
            'json' => '{rusak',
        ], [
            'name' => 'required|string',
            'email' => 'required|email',
            'age' => 'integer|min:10|max:20',
            'role' => 'in:student,teacher',
            'password' => 'min:10|confirmed',
            'website' => 'url',
            'ip' => 'ip',
            'code' => 'regex:/^[0-9]+$/',
            'flag' => 'boolean',
            'tags' => 'array',
            'date' => 'date',
            'json' => 'json',
        ], [
            'name.required' => 'Nama wajib diisi ya.',
        ]);

        self::assertTrue($validator->fails());

        $errors = $validator->errors();

        self::assertSame(['Nama wajib diisi ya.'], $errors['name']);
        self::assertNotEmpty($errors['email']);
        self::assertNotEmpty($errors['age']);
        self::assertNotEmpty($errors['role']);
        self::assertNotEmpty($errors['password']);
        self::assertNotEmpty($errors['website']);
        self::assertNotEmpty($errors['ip']);
        self::assertNotEmpty($errors['code']);
        self::assertNotEmpty($errors['flag']);
        self::assertNotEmpty($errors['tags']);
        self::assertNotEmpty($errors['date']);
        self::assertNotEmpty($errors['json']);

        $this->expectException(ValidationException::class);

        $validator->validate();
    }

    public function testUnknownRuleIsRejected(): void
    {
        $validator = Validator::make(['name' => 'Budi'], ['name' => 'required|teleport']);

        self::assertTrue($validator->fails());
        self::assertStringContainsString('tidak dikenal', $validator->errors()['name'][0] ?? '');
    }

    public function testFormRequestValidatesAndThrowsFrameworkException(): void
    {
        $request = new class () extends FormRequest {
            public function rules(): array
            {
                return [
                    'name' => 'required|string|max:20',
                    'email' => 'required|email',
                    'role' => 'nullable|in:admin,user',
                ];
            }

            public function messages(): array
            {
                return ['email.email' => 'Email tidak valid.'];
            }
        };

        self::assertSame(
            ['name' => 'Budi', 'email' => 'budi@example.test', 'role' => null],
            $request->validate(['name' => 'Budi', 'email' => 'budi@example.test', 'role' => null]),
        );

        try {
            $request->validate(['name' => '', 'email' => 'salah']);
            self::fail('Validasi seharusnya gagal.');
        } catch (ValidationException $exception) {
            self::assertSame(['Email tidak valid.'], $exception->errors['email']);
            self::assertArrayHasKey('name', $exception->errors);
        }
    }
}
