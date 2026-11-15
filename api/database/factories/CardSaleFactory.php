<?php
namespace Database\Factories;

use App\Models\CardSale;

class CardSaleFactory extends BaseFactory
{
    protected $model = CardSale::class;

    public function definition(): array
    {
        // All key fields (user_id, category_id, qty, sheets, etc.) set via state in seeder
        $daysAgo = rand(1, 90);
        return [
            'user_id'            => null,
            'category_id'        => null,
            'distributor_id'     => null,
            'day'                => $this->day($daysAgo),
            'qty'                => 60,
            'sheets'             => 1.000,
            'sheet_price'        => 110.00,
            'face_value'         => 2.00,
            'provider_share_pct' => 40.00,
            'net'                => 110.00,
            'provider_cost'      => 48.00,
            'gross_profit'       => 62.00,
            'note'               => '',
            'created_at'         => $this->ms($daysAgo),
        ];
    }

    public function forSale(
        int $userId, int $catId, ?int $distId,
        int $qty, float $sheets, float $sheetPrice,
        float $faceValue, float $pct
    ): static {
        $net      = round($sheets * $sheetPrice, 2);
        $cost     = round($qty * $faceValue * $pct / 100, 2);
        $profit   = round($net - $cost, 2);
        $daysAgo  = rand(1, 85);

        return $this->state([
            'user_id'            => $userId,
            'category_id'        => $catId,
            'distributor_id'     => $distId,
            'qty'                => $qty,
            'sheets'             => $sheets,
            'sheet_price'        => $sheetPrice,
            'face_value'         => $faceValue,
            'provider_share_pct' => $pct,
            'net'                => $net,
            'provider_cost'      => $cost,
            'gross_profit'       => $profit,
            'day'                => $this->day($daysAgo),
            'created_at'         => $this->ms($daysAgo),
        ]);
    }
}
