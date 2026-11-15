<?php
namespace Database\Factories;

use App\Models\Expense;

class ExpenseFactory extends BaseFactory
{
    protected $model = Expense::class;

    private static array $cats = [
        ['cat' => 'إيجار',       'title' => 'إيجار المكتب',        'min' => 700,  'max' => 900,  'method' => 'cash'],
        ['cat' => 'كهرباء',      'title' => 'فاتورة الكهرباء',     'min' => 100,  'max' => 300,  'method' => 'jawwal'],
        ['cat' => 'إنترنت',      'title' => 'اشتراك الإنترنت',     'min' => 200,  'max' => 400,  'method' => 'bank'],
        ['cat' => 'مستلزمات',    'title' => 'مستلزمات مكتبية',     'min' => 30,   'max' => 150,  'method' => 'cash'],
        ['cat' => 'مواصلات',     'title' => 'بنزين ومواصلات',      'min' => 50,   'max' => 200,  'method' => 'cash'],
        ['cat' => 'صيانة',       'title' => 'صيانة أجهزة',         'min' => 100,  'max' => 500,  'method' => 'cash'],
        ['cat' => 'تسويق',       'title' => 'إعلانات ومطبوعات',    'min' => 50,   'max' => 300,  'method' => 'jawwal'],
        ['cat' => 'أخرى',        'title' => 'مصاريف متنوعة',       'min' => 20,   'max' => 100,  'method' => 'cash'],
    ];

    public function definition(): array
    {
        $cat     = self::$cats[array_rand(self::$cats)];
        $daysAgo = rand(1, 90);

        return [
            'day'        => $this->day($daysAgo),
            'category'   => $cat['cat'],
            'amount'     => fake()->numberBetween($cat['min'], $cat['max']),
            'method'     => $cat['method'],
            'paid_to'    => '',
            'note'       => $cat['title'],
            'user_id'    => null,
            'created_at' => $this->ms($daysAgo),
        ];
    }
}
