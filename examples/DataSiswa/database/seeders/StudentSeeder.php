<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Student;
use SmileCore\Database\Seeder\Seeder;

final class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $students = [
            [
                'nis' => '2026001',
                'name' => 'Budi Santoso',
                'gender' => 'L',
                'class_room' => 'X IPA 1',
                'birth_date' => '2010-05-01',
                'phone' => '0812-0000-0001',
                'address' => 'Jl. Melati No. 10, Bandung',
                'status' => 'active',
            ],
            [
                'nis' => '2026002',
                'name' => 'Sari Dewi',
                'gender' => 'P',
                'class_room' => 'X IPA 1',
                'birth_date' => '2010-08-17',
                'phone' => '0812-0000-0002',
                'address' => 'Jl. Kenanga No. 4, Bandung',
                'status' => 'active',
            ],
            [
                'nis' => '2026003',
                'name' => 'Rizky Pratama',
                'gender' => 'L',
                'class_room' => 'XI IPS 2',
                'birth_date' => '2009-02-12',
                'phone' => '0812-0000-0003',
                'address' => 'Jl. Anggrek No. 8, Cimahi',
                'status' => 'active',
            ],
            [
                'nis' => '2026004',
                'name' => 'Nur Aisyah',
                'gender' => 'P',
                'class_room' => 'XI IPS 2',
                'birth_date' => '2009-11-23',
                'phone' => '0812-0000-0004',
                'address' => 'Jl. Dahlia No. 21, Bandung',
                'status' => 'active',
            ],
            [
                'nis' => '2025001',
                'name' => 'Fajar Nugroho',
                'gender' => 'L',
                'class_room' => 'XII IPA 1',
                'birth_date' => '2008-03-30',
                'phone' => '0812-0000-0005',
                'address' => 'Jl. Mawar No. 2, Bandung',
                'status' => 'graduated',
            ],
        ];

        foreach ($students as $student) {
            if (Student::query()->where('nis', $student['nis'])->first() === null) {
                Student::create($student);
            }
        }
    }
}
