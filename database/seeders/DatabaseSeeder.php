<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Seed seluruh Data Master & Hak Akses inti secara idempoten
        $this->call([
            DepartmentSeeder::class,
            PermissionSeeder::class,
            MeetingPlatformSeeder::class,
            KpiPeriodSeeder::class,
            DocumentTypeSeeder::class,
            LetterTypeSeeder::class,
            KpiUnitSeeder::class,
            DocumentClassificationSeeder::class,
            DocumentStatusSeeder::class,
            EmployeeSeeder::class,
        ]);

        $komisarisDept = Department::where('code', 'KOMISARIS')->first()
            ?? Department::where('code', 'SPI')->first();
        $qhseDept = Department::where('code', 'QHSE')->first();

        // 2. Buat 4 Akun Default untuk Keperluan Testing
        $defaultUsers = [
            [
                'name' => 'Super Admin',
                'email' => 'superadmin@bsp.com',
                'role' => 'super_admin',
                'password' => Hash::make('password'),
                'department_id' => $komisarisDept?->id,
            ],
            [
                'name' => 'Bambang Irawan (Komite Audit)',
                'email' => 'manager@bsp.com',
                'role' => 'manager_spi',
                'password' => Hash::make('password'),
                'department_id' => $komisarisDept?->id,
            ],
            [
                'name' => 'Rahmah (TM System, Info & Compliance Auditor)',
                'email' => 'compliance.auditor@bsp.co.id',
                'role' => 'auditor',
                'password' => Hash::make('password'),
                'department_id' => $komisarisDept?->id,
            ],
            [
                'name' => 'Ahmad Fauzi (PIC QHSE)',
                'email' => 'auditee.qhse@bsp.com',
                'role' => 'auditee',
                'password' => Hash::make('password'),
                'department_id' => $qhseDept?->id,
            ],
        ];

        foreach ($defaultUsers as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                $userData
            );
            if ($user->permissions()->count() === 0) {
                $user->syncDefaultRolePermissions();
            }
        }

        // 3. Seed data demo pendukung
        $this->call([
            DemoDataSeeder::class,
        ]);
    }
}
