<?php
namespace Database\Factories;

use App\Models\Department;

class DepartmentFactory extends BaseFactory
{
    protected $model = Department::class;

    private static array $names = [
        'دعم فني', 'مبيعات', 'إدارة', 'تقنية المعلومات',
        'محاسبة وشؤون مالية', 'خدمة العملاء', 'تسويق', 'عمليات الشبكة',
    ];
    private static int $nameIdx = 0;

    private static array $colors = [
        '#3b82f6', '#22c55e', '#a855f7', '#f59e0b',
        '#ec4899', '#06b6d4', '#10b981', '#6366f1',
    ];

    public function definition(): array
    {
        $name = self::$names[self::$nameIdx % count(self::$names)];
        self::$nameIdx++;

        return [
            'name'       => $name,
            'color'      => self::$colors[array_rand(self::$colors)],
            'sort_order' => self::$nameIdx,
            'created_at' => $this->ms(90),
        ];
    }
}
