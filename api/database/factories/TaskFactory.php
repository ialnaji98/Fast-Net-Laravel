<?php
namespace Database\Factories;

use App\Models\Task;

class TaskFactory extends BaseFactory
{
    protected $model = Task::class;

    private static array $titles = [
        'متابعة موزع', 'صيانة شبكة حي', 'تركيب اشتراك جديد', 'فحص جهاز عطل',
        'تحديث برنامج الراوتر', 'إعداد حساب إنترنت', 'متابعة فاتورة متأخرة',
        'تركيب كابل فايبر', 'ضبط إعدادات الشبكة', 'استبدال جهاز تالف',
        'مراجعة عقد اشتراك', 'تجديد باقة الإنترنت', 'تدريب موظف جديد',
        'مراجعة تقرير الأعطال', 'تحصيل مستحقات شهرية', 'إعداد عرض سعر',
        'زيارة عميل جديد', 'فحص جودة الإشارة', 'إعداد توثيق الشبكة',
        'متابعة طلب تركيب', 'تسليم كروت إنترنت', 'إصلاح عطل عاجل',
    ];

    private static array $statuses = ['open', 'open', 'submitted', 'closed'];

    public function definition(): array
    {
        $createdAgo = rand(1, 60);
        $status     = self::$statuses[array_rand(self::$statuses)];
        $createdMs  = $this->ms($createdAgo);

        $submittedAt = null;
        $closedAt    = null;
        $submitNote  = '';
        $adminNote   = '';

        if ($status === 'submitted') {
            $submittedAt = $createdMs + rand(3600000, 86400000 * 3);
            $submitNote  = fake()->randomElement(['تم التنفيذ', 'تم الانتهاء', 'تم بنجاح', 'منجز']);
        } elseif ($status === 'closed') {
            $submittedAt = $createdMs + rand(3600000, 86400000 * 2);
            $closedAt    = $submittedAt + rand(3600000, 86400000);
            $submitNote  = 'تم التنفيذ';
            $adminNote   = fake()->randomElement(['ممتاز', 'جيد', 'مقبول', '']);
        }

        return [
            'user_id'      => null,
            'title'        => self::$titles[array_rand(self::$titles)],
            'details'      => null,
            'due_day'      => $this->day(rand(-5, 10)),
            'priority'     => fake()->randomElement(['low', 'normal', 'normal', 'high']),
            'extra'        => 0,
            'status'       => $status,
            'submit_note'  => $submitNote,
            'admin_note'   => $adminNote,
            'created_at'   => $createdMs,
            'submitted_at' => $submittedAt,
            'closed_at'    => $closedAt,
        ];
    }
}
