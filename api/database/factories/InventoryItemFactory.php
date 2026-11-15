<?php
namespace Database\Factories;

use App\Models\InventoryItem;

class InventoryItemFactory extends BaseFactory
{
    protected $model = InventoryItem::class;

    private static array $items = [
        ['name' => 'راوتر TP-Link AC1200', 'cat' => 'أجهزة',    'unit' => 'جهاز', 'price' => 120, 'qty' => 8],
        ['name' => 'راوتر Huawei 4G',      'cat' => 'أجهزة',    'unit' => 'جهاز', 'price' => 180, 'qty' => 5],
        ['name' => 'سويتش 8 منافذ',         'cat' => 'أجهزة',    'unit' => 'جهاز', 'price' => 85,  'qty' => 4],
        ['name' => 'سويتش 16 منافذ',        'cat' => 'أجهزة',    'unit' => 'جهاز', 'price' => 150, 'qty' => 2],
        ['name' => 'كابل شبكة Cat6',        'cat' => 'أسلاك',    'unit' => 'متر',  'price' => 2.5, 'qty' => 500],
        ['name' => 'كابل فايبر أوبتيك',     'cat' => 'أسلاك',    'unit' => 'متر',  'price' => 8,   'qty' => 200],
        ['name' => 'مشبك RJ45',             'cat' => 'مستلزمات', 'unit' => 'علبة', 'price' => 15,  'qty' => 20],
        ['name' => 'علبة توزيع 8 منافذ',    'cat' => 'مستلزمات', 'unit' => 'قطعة', 'price' => 25,  'qty' => 10],
        ['name' => 'مثبت جداري للراوتر',    'cat' => 'مستلزمات', 'unit' => 'قطعة', 'price' => 10,  'qty' => 15],
        ['name' => 'محول طاقة 12v',         'cat' => 'قطع غيار', 'unit' => 'قطعة', 'price' => 30,  'qty' => 6],
        ['name' => 'هوائي خارجي 5GHz',      'cat' => 'أجهزة',    'unit' => 'جهاز', 'price' => 220, 'qty' => 3],
        ['name' => 'UPS احتياطي 650VA',     'cat' => 'أجهزة',    'unit' => 'جهاز', 'price' => 350, 'qty' => 2],
    ];
    private static int $idx = 0;

    public function definition(): array
    {
        $item = self::$items[self::$idx % count(self::$items)];
        self::$idx++;

        return [
            'name'         => $item['name'],
            'category'     => $item['cat'],
            'unit'         => $item['unit'],
            'qty_in_stock' => $item['qty'],
            'price'        => $item['price'],
            'notes'        => '',
            'active'       => 1,
            'created_at'   => $this->ms(rand(30, 180)),
        ];
    }
}
