<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\ValidationException;
use App\Models\Student;
use SmileCore\Database\Pagination\Paginator;
use SmileCore\Http\Exception\NotFoundHttpException;

/**
 * Logika CRUD Student: pencarian, filter, sort, pagination, dan validasi.
 */
final class StudentService
{
    /**
     * Aturan validasi hasil generate. Format: required|string|integer|numeric|boolean|date|in:a,b|array|max:n|unique
     *
     * @var array<string, string>
     */
    private const RULES = [
        'nis' => 'required|string|max:20|unique',
        'name' => 'required|string|max:120',
        'gender' => 'in:L,P',
        'class_room' => 'required|string|max:20',
        'birth_date' => 'date',
        'phone' => 'string|max:30',
        'address' => 'string',
        'status' => 'in:active,inactive,graduated',
    ];

    /**
     * Kolom nullable: nilai kosong disimpan sebagai NULL. Kolom dengan default dibiarkan
     * kosong agar default database yang dipakai.
     *
     * @var list<string>
     */
    private const NULLABLE = ['birth_date', 'phone', 'address'];

    /**
     * @param array<string, mixed> $filters query string dari request
     *
     * @return Paginator<Student>
     */
    public function paginate(array $filters, int $page = 1, int $perPage = 15): Paginator
    {
        $query = Student::query();

        $search = trim((string) ($filters['q'] ?? ''));

        if ($search !== '') {
            $query->where('nis', 'like', '%' . $search . '%');
        }

        $filterGender = (string) ($filters['gender'] ?? '');

        if (in_array($filterGender, ['L', 'P'], true)) {
            $query->where('gender', $filterGender);
        }

        $filterStatus = (string) ($filters['status'] ?? '');

        if (in_array($filterStatus, ['active', 'inactive', 'graduated'], true)) {
            $query->where('status', $filterStatus);
        }

        $sort = (string) ($filters['sort'] ?? 'id');
        $direction = strtolower((string) ($filters['dir'] ?? 'desc'));

        if (!in_array($sort, ['id', 'nis', 'name', 'gender', 'class_room', 'birth_date', 'phone', 'address', 'status'], true)) {
            $sort = 'id';
        }

        if (!in_array($direction, ['asc', 'desc'], true)) {
            $direction = 'desc';
        }

        return $query->orderBy($sort, $direction)->paginate($perPage, max(1, $page));
    }

    public function find(int $id): Student
    {
        $model = Student::find($id);

        if ($model === null) {
            throw new NotFoundHttpException('Student tidak ditemukan.');
        }

        return $model;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): Student
    {
        return Student::create($this->validate($data));
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(Student $model, array $data): Student
    {
        $model->update($this->validate($data, (int) $model->getKey()));

        return $model;
    }

    public function delete(Student $model): void
    {
        $model->delete();
    }

    /**
     * Memvalidasi input sesuai RULES dan mengembalikan hanya kolom yang dikenal.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = [];
        $clean = [];

        foreach (self::RULES as $field => $ruleSet) {
            $value = $data[$field] ?? null;
            $rules = explode('|', $ruleSet);
            $required = in_array('required', $rules, true);

            if (is_string($value)) {
                $value = trim($value);
            }

            if ($value === null || $value === '') {
                if ($required) {
                    $errors[$field] = sprintf('%s wajib diisi.', $field);
                } elseif (in_array($field, self::NULLABLE, true)) {
                    $clean[$field] = null;
                }

                continue;
            }

            foreach ($rules as $rule) {
                if ($rule === 'required') {
                    continue;
                }

                if ($rule === 'string' && !is_string($value)) {
                    $errors[$field] = sprintf('%s harus berupa teks.', $field);

                    continue 2;
                }

                if ($rule === 'array' && !is_array($value)) {
                    $errors[$field] = sprintf('%s harus berupa array.', $field);

                    continue 2;
                }

                if ($rule === 'integer') {
                    if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                        $errors[$field] = sprintf('%s harus berupa angka bulat.', $field);

                        continue 2;
                    }

                    $value = (int) $value;
                }

                if ($rule === 'numeric') {
                    if (!is_numeric($value)) {
                        $errors[$field] = sprintf('%s harus berupa angka.', $field);

                        continue 2;
                    }

                    $value = (string) $value;
                }

                if ($rule === 'boolean') {
                    if (!in_array($value, [true, false, 1, 0, '1', '0'], true)) {
                        $errors[$field] = sprintf('%s harus ya atau tidak.', $field);

                        continue 2;
                    }

                    $value = filter_var($value, FILTER_VALIDATE_BOOL);
                }

                if ($rule === 'date') {
                    $timestamp = strtotime((string) $value);

                    if ($timestamp === false) {
                        $errors[$field] = sprintf('%s harus berupa tanggal.', $field);

                        continue 2;
                    }

                    $value = gmdate('Y-m-d H:i:s', $timestamp);
                }

                if (str_starts_with($rule, 'in:')) {
                    $allowed = explode(',', substr($rule, 3));

                    if (!in_array($value, $allowed, true)) {
                        $errors[$field] = sprintf('%s tidak termasuk pilihan yang sah.', $field);

                        continue 2;
                    }
                }

                if (str_starts_with($rule, 'max:')) {
                    $max = (int) substr($rule, 4);

                    if (is_string($value) ? mb_strlen($value) > $max : (float) $value > $max) {
                        $errors[$field] = sprintf('%s melebihi batas.', $field);

                        continue 2;
                    }
                }

                if ($rule === 'unique') {
                    $query = Student::query()->where($field, $value);

                    if ($ignoreId !== null) {
                        $query->where('id', '!=', $ignoreId);
                    }

                    if ($query->exists()) {
                        $errors[$field] = sprintf('%s sudah dipakai.', $field);

                        continue 2;
                    }
                }
            }

            $clean[$field] = $value;
        }

        if ($errors !== []) {
            throw new ValidationException($errors);
        }

        return $clean;
    }
}
