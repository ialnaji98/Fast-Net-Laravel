<?php
namespace Database\Factories;

use App\Models\GeneralPurchase;

class GeneralPurchaseFactory extends BaseFactory
{
    protected $model = GeneralPurchase::class;

    private static array $titles = [
        'شراء أدوات صيانة', 'شراء مستلزمات مكتب', 'شراء أسلاك وكابلات',
        'شراء قطع غيار', 'شراء أجهزة اختبار', 'استيراد راوترات',
        'شراء حوامل وأعمدة', 'شراء مواد تعبئة وتغليف',
    ];

    public function definition(): array
    {
        $daysAgo = rand(1, 90);
        return [
            'title'      => self::$titles[array_rand(self::$titles)],
            'amount'     => fake()->randomFloat(2, 50, 1000),
            'day'        => $this->day($daysAgo),
            'note'       => '',
            'created_at' => $this->ms($daysAgo),
        ];
    }
}
