<?php
namespace Database\Factories;

use App\Models\IspCard;

class IspCardFactory extends BaseFactory
{
    protected $model = IspCard::class;

    private static int $seq = 1000;

    public function definition(): array
    {
        $n = self::$seq++;
        return [
            'batch_id'       => null,
            'category_id'    => null,
            'username'       => 'usr' . $n,
            'password'       => 'pw' . str_pad($n, 4, '0', STR_PAD_LEFT),
            'alias'          => null,
            'alias_password' => null,
            'status'         => fake()->randomElement(['available', 'available', 'available', 'used']),
            'note'           => '',
            'created_at'     => $this->ms(rand(10, 90)),
        ];
    }

    public function used(): static
    {
        return $this->state(['status' => 'used']);
    }

    public function available(): static
    {
        return $this->state(['status' => 'available']);
    }
}
