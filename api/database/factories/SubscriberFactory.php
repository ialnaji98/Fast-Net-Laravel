<?php
namespace Database\Factories;

use App\Models\Subscriber;

class SubscriberFactory extends BaseFactory
{
    protected $model = Subscriber::class;

    private static array $speeds  = ['5M', '10M', '20M', '50M', '100M'];
    private static array $devices = ['TP-Link', 'Huawei', 'D-Link', 'Mikrotik', 'Ubiquiti'];
    private static array $plans   = ['شهري', 'ربع سنوي', 'نصف سنوي', 'سنوي'];
    private static int   $seq     = 1;

    public function definition(): array
    {
        $n       = self::$seq++;
        $start   = $this->day(rand(60, 365));
        $months  = rand(1, 12);
        $end     = date('Y-m-d', strtotime($start . ' +' . $months . ' months'));
        $speed   = self::$speeds[array_rand(self::$speeds)];
        $price   = match ($speed) {
            '5M'   => 100,
            '10M'  => 150,
            '20M'  => 200,
            '50M'  => 300,
            '100M' => 450,
            default => 150,
        };

        return [
            'name'          => self::arabicName(),
            'phone'         => self::arabicPhone(),
            'address'       => self::arabicAddress(),
            'speed'         => $speed,
            'device_type'   => self::$devices[array_rand(self::$devices)],
            'ip_address'    => '192.168.' . rand(1, 10) . '.' . rand(2, 254),
            'username'      => 'sub' . str_pad($n, 3, '0', STR_PAD_LEFT),
            'password'      => 'pass' . str_pad($n, 3, '0', STR_PAD_LEFT),
            'monthly_price' => $price,
            'start_date'    => $start,
            'end_date'      => $end,
            'notes'         => '',
            'active'        => fake()->randomElement([1, 1, 1, 0]),
            'created_at'    => $this->ms(rand(60, 365)),
        ];
    }
}
