<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Member;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class LibraryUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create roles if they don't exist
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $staffRole = Role::firstOrCreate(['name' => 'staff']);
        $studentRole = Role::firstOrCreate(['name' => 'student']);

        // Create a member for the student user
        $studentMember = Member::create([
            'nim' => '2024001',
            'name' => 'John Student',
            'major' => 'Computer Science',
            'no_hp' => '081234567890',
            'email' => 'student@library.com',
            'address' => '123 Student Street, Campus Area'
        ]);

        // Create Admin User
        $admin = User::create([
            'username' => 'admin',
            'full_name' => 'Admin User',
            'name' => 'Admin',
            'email' => 'admin@library.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'id_role' => $adminRole->id,
            'nim' => null,
            'status' => 'active'
        ]);
        $admin->assignRole('admin');

        // Create Staff User
        $staff = User::create([
            'username' => 'staff',
            'full_name' => 'Staff User',
            'name' => 'Staff',
            'email' => 'staff@library.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'id_role' => $staffRole->id,
            'nim' => null,
            'status' => 'active'
        ]);
        $staff->assignRole('staff');

        // Create Student User (linked to member)
        $student = User::create([
            'username' => 'student',
            'full_name' => 'John Student',
            'name' => 'John',
            'email' => 'student@library.com',
            'email_verified_at' => now(),
            'password' => Hash::make('password'),
            'id_role' => $studentRole->id,
            'nim' => $studentMember->nim,
            'status' => 'active'
        ]);
        $student->assignRole('student');

        $this->command->info('✓ Created 3 users:');
        $this->command->info('  - Admin (username: admin, password: password)');
        $this->command->info('  - Staff (username: staff, password: password)');
        $this->command->info('  - Student (username: student, password: password, NIM: 2024001)');
    }
}
