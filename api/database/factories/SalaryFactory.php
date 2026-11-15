<?php
namespace Database\Factories;

use App\Models\Salary;

class SalaryFactory extends BaseFactory
{
    protected $model = Salary::class;

    public function definition(): array
    {
        // user_id, month, base set via state in seeder
        $base          = 2000;
        $overtimeHours = fake()->randomElement([0, 0, 2, 4, 6, 8]);
        $overtimePay   = $overtimeHours * 12;
        $bonus         = fake()->randomElement([0, 0, 0, 100, 200]);
        $deductions    = fake()->randomElement([0, 0, 50, 100]);
        $net           = $base + $overtimePay + $bonus - $deductions;
        $paidMs        = $this->ms(rand(1, 15));

        return [
            'user_id'        => null,
            'month'          => date('Y-m', strtotime('-1 month')),
            'base'           => $base,
            'overtime_hours' => $overtimeHours,
            'overtime_pay'   => $overtimePay,
            'bonus'          => $bonus,
            'deductions'     => $deductions,
            'net'            => $net,
            'method'         => fake()->randomElement(['cash', 'bank', 'jawwal']),
            'note'           => '',
            'paid_at'        => $paidMs,
            'received_at'    => fake()->randomElement([null, $paidMs + rand(3600000, 172800000)]),
        ];
    }
}
