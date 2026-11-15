<?php
namespace Database\Factories;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends BaseFactory
{
    protected $model = User::class;

    protected static ?string $password = null;

    private static array $jobTitles = [
        'مندوب مبيعات', 'موظف دعم فني', 'مشرف شبكة', 'محاسب',
        'موظف استقبال', 'مساعد إداري', 'تقني صيانة', 'مشرف عمليات',
        'مندوب تحصيل', 'موظف خدمة عملاء', 'مهندس شبكات', 'موظف مبيعات',
    ];

    private static int $phoneSeq = 2000;

    public function definition(): array
    {
        return [
            'name'  => self::arabicName(),
            'email' => null,
            'phone' => '059' . (self::$phoneSeq++),
            'password' => static::$password ??= Hash::make('123456'),
            'role'  => 'employee',
        ];
    }

    // Employee state — adds HR/payroll fields
    public function employee(
        ?int $deptId = null,
        ?int $roleId = null,
        float $baseSalary = 0
    ): static {
        return $this->state(function () use ($deptId, $roleId, $baseSalary) {
            return [
                'role'          => 'employee',
                'email'         => null,
                'job_title'     => self::$jobTitles[array_rand(self::$jobTitles)],
                'department_id' => $deptId,
                'role_id'       => $roleId,
                'base_salary'   => $baseSalary > 0 ? $baseSalary : fake()->numberBetween(1500, 4000),
                'start_date'    => date('Y-m-d', strtotime('-' . rand(1, 1095) . ' days')),
                'active'        => fake()->randomElement([1, 1, 1, 0]),
                'perm_dist'     => 0,
            ];
        });
    }

    // Admin user state
    public function admin(): static
    {
        return $this->state([
            'role'   => 'admin',
            'active' => 1,
        ]);
    }

    // Inactive employee
    public function inactive(): static
    {
        return $this->state(['active' => 0]);
    }
}
