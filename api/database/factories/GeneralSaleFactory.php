<?php
namespace Database\Factories;

use App\Models\GeneralSale;

class GeneralSaleFactory extends BaseFactory
{
    protected $model = GeneralSale::class;

    private static array $titles = [
        'بيع كروت نت مفرد', 'خدمة ضبط أجهزة', 'بيع راوتر مستعمل',
        'تركيب شبكة داخلية', 'استشارة تقنية', 'بيع كابلات',
        'خدمة صيانة طارئة', 'بيع مستلزمات شبكة', 'إعداد نظام أمان',
        'تدريب استخدام الشبكة', 'تجديد عقد صيانة', 'بيع هوائي خارجي',
    ];

    public function definition(): array
    {
        $daysAgo = rand(1, 90);
        return [
            'title'      => self::$titles[array_rand(self::$titles)],
            'amount'     => fake()->randomFloat(2, 30, 500),
            'day'        => $this->day($daysAgo),
            'note'       => '',
            'created_at' => $this->ms($daysAgo),
        ];
    }
}
