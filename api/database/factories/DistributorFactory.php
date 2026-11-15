<?php
namespace Database\Factories;

use App\Models\Distributor;

class DistributorFactory extends BaseFactory
{
    protected $model = Distributor::class;

    private static array $bizNames = [
        'أبو محمد للتوزيع', 'شركة النور للاتصالات', 'مؤسسة الأمل',
        'مركز الحكمة', 'شركة البيان', 'مؤسسة الرشيد للتجارة',
        'مركز الوفاء', 'شركة الإخلاص', 'مؤسسة السلام',
        'مركز الكرم', 'شركة الفجر', 'مؤسسة الصفاء',
    ];

    public function definition(): array
    {
        return [
            'name'            => self::$bizNames[array_rand(self::$bizNames)] . ' ' . fake()->numerify('#'),
            'phone'           => self::arabicPhone(),
            'notes'           => '',
            'opening_balance' => fake()->randomElement([0, 0, 0, 100, 200, 500]),
            'sheet_price'     => fake()->randomFloat(2, 100, 120),
            'active'          => 1,
            'created_at'      => $this->ms(90),
        ];
    }
}
