<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoEmployeeAccountsSeeder extends Seeder
{
    private const EMPLOYEES = [
        ['EMP-0001', 'Mary Faith Alicaway', 'CUSTOMS', 'alicaway@gmail.com'],
        ['EMP-0002', 'Nathaniel Rolando Castellano', 'TOURISM', 'castellano@gmail.com'],
        ['EMP-0003', 'John Christian Lopez', 'CTE', 'lopez@gmail.com'],
        ['EMP-0004', 'Manuelito Pada', 'TOURISM', 'pada@gmail.com'],
        ['EMP-0005', 'Charlie Pagapong', 'CTE', 'pagapong@gmail.com'],
        ['EMP-0006', 'Keith Enjambre', 'NURSING', 'enjambre@gmail.com'],
        ['EMP-0007', 'Marjorie Gomez', 'CRIMINOLOGY', 'gomez@gmail.com'],
        ['EMP-0008', 'Geoffrey Cabotaje', 'CRIMINOLOGY', 'cabotaje@gmail.com'],
        ['EMP-0009', 'Phillip Simone Ponce', 'CTE', 'ponce@gmail.com'],
        ['EMP-0010', 'Elisha De Los Reyes', 'CCS', 'delosreyes@gmail.com'],
        ['EMP-0011', 'Jyan Patrick Sanchez', 'CCS', 'sanchez@gmail.com'],
        ['EMP-0012', 'Xavier Diaz', 'CCS', 'diaz@gmail.com'],
        ['EMP-0013', 'Shyriel Arcala', 'CCS', 'arcala@gmail.com'],
        ['EMP-0014', 'Mike Lindayao', 'CRIMINOLOGY', 'lindayao@gmail.com'],
        ['EMP-0015', 'Nifzel Jackaria', 'CCS', 'jackaria@gmail.com'],
        ['EMP-0016', 'Mharky Dayao', 'NURSING', 'dayao@gmail.com'],
        ['EMP-0017', 'Christine Joy Dayagloan', 'CUSTOMS', 'dayagloan@gmail.com'],
        ['EMP-0018', 'John Aaron Morales', 'NURSING', 'morales@gmail.com'],
        ['EMP-0019', 'Ken Cantos', 'CTE', 'cantos@gmail.com'],
        ['EMP-0020', 'Mary Joy Paete', 'TOURISM', 'paete@gmail.com'],
        ['EMP-0021', 'Eumer Sonza', 'NURSING', 'sonza@gmail.com'],
        ['EMP-0022', 'Joerex Lumectin', 'CUSTOMS', 'lumectin@gmail.com'],
        ['EMP-0023', 'Denniel Cabrera', 'TOURISM', 'cabrera@gmail.com'],
        ['EMP-0024', 'Dwight Dapit', 'CTE', 'dapit@gmail.com'],
        ['EMP-0025', 'Vincent Abdomen', 'CRIMINOLOGY', 'abdomen@gmail.com'],
        ['EMP-0026', 'Jann Vincent Aranas', 'NURSING', 'aranas@gmail.com'],
        ['EMP-0027', 'Richard Segovia', 'CUSTOMS', 'segovia@gmail.com'],
        ['EMP-0028', 'Jean Lazarito', 'TOURISM', 'lazarito@gmail.com'],
        ['EMP-0029', 'Kashmir Jaz Siton', 'NURSING', 'siton@gmail.com'],
        ['EMP-0030', 'Tricia Jane Monterona', 'CUSTOMS', 'monterona@gmail.com'],
        ['EMP-0031', 'Ashley Missy Paran', 'CCS', 'paran@gmail.com'],
        ['EMP-0032', 'Levi Lloyd Liwagon', 'CRIMINOLOGY', 'liwagon@gmail.com'],
    ];

    public function run(): void
    {
        $password = config('employee_accounts.demo_password');

        if (! is_string($password) || $password === '') {
            throw new RuntimeException('Set DEMO_EMPLOYEE_PASSWORD before running DemoEmployeeAccountsSeeder.');
        }

        DB::transaction(function () use ($password): void {
            foreach (self::EMPLOYEES as [$employeeNumber, $name, $department, $email]) {
                $existingEmployee = User::query()->where('employee_number', $employeeNumber)->first();

                if ($existingEmployee) {
                    if ($existingEmployee->role !== 'employee' || $existingEmployee->name !== $name) {
                        throw new RuntimeException("Employee number {$employeeNumber} already belongs to a different account.");
                    }

                    continue;
                }

                if (User::query()
                    ->where('email', $email)
                    ->orWhere('secondary_email', $email)
                    ->exists()) {
                    throw new RuntimeException("Email {$email} is already in use; no employee account was created for {$employeeNumber}.");
                }

                User::create([
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'role' => 'employee',
                    'employee_number' => $employeeNumber,
                    'department' => $department,
                ]);
            }
        });
    }
}
