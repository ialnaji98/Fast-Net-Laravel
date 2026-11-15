<?php
namespace Database\Factories;

use App\Models\Role;

class RoleFactory extends BaseFactory
{
    protected $model = Role::class;

    private static array $defs = [
        ['name' => 'مدير مبيعات',    'perms' => ['dashboard', 'cards', 'distributors', 'subscribers', 'trade']],
        ['name' => 'موظف دعم فني',   'perms' => ['attendance', 'tasks', 'inventory']],
        ['name' => 'محاسب',          'perms' => ['dashboard', 'expenses', 'salaries', 'trade', 'money']],
        ['name' => 'موظف استقبال',   'perms' => ['subscribers', 'cards', 'attendance']],
        ['name' => 'مشرف عمليات',    'perms' => ['dashboard', 'attendance', 'tasks', 'employees']],
    ];
    private static int $idx = 0;

    private static array $colors = ['#22c55e', '#3b82f6', '#f59e0b', '#ec4899', '#06b6d4'];

    public function definition(): array
    {
        $def = self::$defs[self::$idx % count(self::$defs)];
        self::$idx++;

        return [
            'name'        => $def['name'],
            'color'       => self::$colors[array_rand(self::$colors)],
            'permissions' => json_encode($def['perms']),
            'is_system'   => 0,
            'sort_order'  => self::$idx,
            'created_at'  => $this->ms(90),
        ];
    }
}
