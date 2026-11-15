<?php
namespace Database\Factories;

use App\Models\CardPurchase;

class CardPurchaseFactory extends BaseFactory
{
    protected $model = CardPurchase::class;

    private static array $suppliers = [
        'المزود الرئيسي', 'شركة الكروت', 'المورد الأول',
        'مورد البطاقات', 'الشركة المركزية',
    ];

    public function definition(): array
    {
        // category_id, qty, unit_price must be set via state in seeder
        $qty       = 0;
        $unitPrice = 0;
        $daysAgo   = rand(1, 90);

        return [
            'category_id' => null,
            'day'         => $this->day($daysAgo),
            'qty'         => $qty,
            'unit_price'  => $unitPrice,
            'total'       => 0,
            'supplier'    => self::$suppliers[array_rand(self::$suppliers)],
            'note'        => '',
            'created_at'  => $this->ms($daysAgo),
        ];
    }

    // Convenience state: pass cat + qty + unit_price, auto-calculates total
    public function forCategory(int $catId, int $qty, float $unitPrice): static
    {
        return $this->state([
            'category_id' => $catId,
            'qty'         => $qty,
            'unit_price'  => $unitPrice,
            'total'       => round($qty * $unitPrice, 2),
        ]);
    }
}
