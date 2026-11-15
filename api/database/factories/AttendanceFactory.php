<?php
namespace Database\Factories;

use App\Models\Attendance;

class AttendanceFactory extends BaseFactory
{
    protected $model = Attendance::class;

    public function definition(): array
    {
        // user_id and day must be set via state in seeder
        $day        = date('Y-m-d');
        $checkInMs  = strtotime($day . ' 08:00:00') * 1000 + rand(0, 1800) * 1000;
        $checkOutMs = $checkInMs + (rand(7, 9) * 3600 + rand(0, 3600)) * 1000;

        return [
            'user_id'   => null,
            'day'       => $day,
            'check_in'  => $checkInMs,
            'check_out' => $checkOutMs,
            'note'      => '',
            'edited'    => 0,
        ];
    }
}
