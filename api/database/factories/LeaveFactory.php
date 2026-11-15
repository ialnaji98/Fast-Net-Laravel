<?php
namespace Database\Factories;

use App\Models\Leave;

class LeaveFactory extends BaseFactory
{
    protected $model = Leave::class;

    public function definition(): array
    {
        $type    = fake()->randomElement(['annual', 'annual', 'sick', 'emergency', 'unpaid']);
        $status  = fake()->randomElement(['pending', 'approved', 'approved', 'rejected']);
        $daysAgo = rand(5, 60);
        $from    = $this->day($daysAgo);
        $days    = rand(1, 5);
        $to      = date('Y-m-d', strtotime($from . ' +' . ($days - 1) . ' days'));
        $createdMs = $this->ms($daysAgo + 2);

        $reasons = [
            'annual'    => ['إجازة سنوية', 'سفر', 'مناسبة عائلية', 'استراحة'],
            'sick'      => ['مرض', 'إجراء عملية', 'متابعة طبية'],
            'emergency' => ['وفاة قريب', 'ظرف طارئ', 'حالة طوارئ عائلية'],
            'unpaid'    => ['ظروف شخصية', 'إنجاز معاملات'],
        ];

        return [
            'user_id'    => null,
            'type'       => $type,
            'from_day'   => $from,
            'to_day'     => $to,
            'days'       => $days,
            'reason'     => fake()->randomElement($reasons[$type] ?? ['إجازة']),
            'status'     => $status,
            'admin_note' => $status === 'approved' ? 'موافق' : ($status === 'rejected' ? 'مرفوض' : ''),
            'by_admin'   => 0,
            'created_at' => $createdMs,
            'decided_at' => in_array($status, ['approved', 'rejected']) ? $createdMs + rand(3600000, 86400000) : null,
        ];
    }

    public function pending(): static
    {
        return $this->state(['status' => 'pending', 'admin_note' => '', 'decided_at' => null]);
    }
}
