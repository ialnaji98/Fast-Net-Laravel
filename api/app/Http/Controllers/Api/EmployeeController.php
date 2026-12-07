<?php

namespace App\Http\Controllers\Api;

use App\Filters\EmployeeFilter;
use App\Models\User;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends BaseApiController
{
    // GET /api/admin/employees
    public function index(Request $request, EmployeeFilter $filter)
    {
        $this->requirePerm('employees', 'view');
        $today = D::today();

        $q = DB::table('users as u')
            ->leftJoin('departments as d', 'd.id', '=', 'u.department_id')
            ->leftJoin('users as m', 'm.id', '=', 'u.manager_id')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->select('u.*', 'd.name as dept_name', 'd.color as dept_color',
                     'm.name as manager_name', 'r.name as role_name')
            ->orderBy('u.name');

        $filter->apply($q, $request);

        $employees = $q->get();

        // Includes an overnight shift that started yesterday and is still open.
        $presentIds = DB::table('attendance')
            ->where(function ($q) use ($today) {
                $q->where('day', $today)
                  ->orWhere(fn($q2) => $q2->where('day', D::addDays($today, -1))->whereNull('check_out'));
            })
            ->pluck('user_id')
            ->toArray();

        $openTaskCounts = DB::table('task_assignments as ta')
            ->join('tasks as t', 't.id', '=', 'ta.task_id')
            ->whereIn('t.status', ['open','submitted'])
            ->select('ta.user_id', DB::raw('count(*) as cnt'))
            ->groupBy('ta.user_id')
            ->pluck('cnt', 'user_id');

        return response()->json([
            'rows' => $employees->map(function ($e) use ($presentIds, $openTaskCounts) {
                $arr = (array)$e;
                unset($arr['password'], $arr['remember_token']);
                $arr['present']    = in_array($e->id, $presentIds);
                $arr['open_tasks'] = $openTaskCounts[$e->id] ?? 0;
                return $arr;
            }),
        ]);
    }

    // GET /api/admin/employees/:id
    public function show(int $id)
    {
        $this->requirePerm('employees', 'view');

        $user = DB::table('users as u')
            ->leftJoin('departments as d', 'd.id', '=', 'u.department_id')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->leftJoin('users as m', 'm.id', '=', 'u.manager_id')
            ->select('u.*', 'd.name as dept_name', 'd.color as dept_color',
                     'r.name as role_name', 'm.name as manager_name')
            ->where('u.id', $id)
            ->first();

        if (!$user) return response()->json(['error' => 'غير موجود.'], 404);

        $attendance = DB::table('attendance')
            ->where('user_id', $id)
            ->orderByDesc('day')
            ->limit(30)
            ->get();

        $tasks = DB::table('tasks as t')
            ->join('task_assignments as ta', 'ta.task_id', '=', 't.id')
            ->where('ta.user_id', $id)
            ->orderByDesc('t.created_at')
            ->select('t.*')
            ->get();

        $salaries = DB::table('salaries')
            ->where('user_id', $id)
            ->orderByDesc('paid_at')
            ->limit(12)
            ->get();

        $leaves = DB::table('leaves')
            ->where('user_id', $id)
            ->orderByDesc('created_at')
            ->limit(20)
            ->get();

        $thisMonth = date('Y-m');
        $kpis = [
            'open_tasks'       => DB::table('tasks as t')
                ->join('task_assignments as ta', 'ta.task_id', '=', 't.id')
                ->where('ta.user_id', $id)
                ->whereIn('t.status', ['open', 'submitted'])
                ->count(),
            'attendance_month' => DB::table('attendance')
                ->where('user_id', $id)
                ->where('day', 'like', $thisMonth . '%')
                ->count(),
            'approved_leaves'  => DB::table('leaves')
                ->where('user_id', $id)
                ->where('status', 'approved')
                ->count(),
            // Monthly key is YYYY-MM, weekly key is a YYYY-MM-DD week start: both match.
            'salary_net'       => (float)DB::table('salaries')
                ->where('user_id', $id)
                ->where('month', 'like', $thisMonth . '%')
                ->sum('net'),
        ];

        $arr = (array)$user;
        unset($arr['password'], $arr['remember_token']);

        return response()->json([
            'user'       => $arr,
            'kpis'       => $kpis,
            'attendance' => $attendance,
            'tasks'      => $tasks,
            'salaries'   => $salaries,
            'leaves'     => $leaves,
        ]);
    }

    // POST /api/admin/employees
    public function store(Request $request)
    {
        $this->requirePerm('employees', 'add');
        $request->validate([
            'name'     => 'required|string|max:200',
            'phone'    => 'required|string|max:30',
            'password' => 'required|string|min:6',
        ]);

        $phone = D::normPhone($request->phone);
        if (DB::table('users')->where('phone', $phone)->exists()) {
            return response()->json(['error' => 'رقم الهاتف مستخدم.'], 422);
        }

        $id  = DB::table('users')->insertGetId([
            'name'          => $this->str($request->name),
            'phone'         => $phone,
            'password'      => Hash::make($request->password),
            'role'          => 'employee',
            'job_title'     => $this->str($request->job_title ?? ''),
            'active'        => true,
            'id_number'     => $this->str($request->id_number ?? ''),
            'address'       => $this->str($request->address ?? ''),
            'payout_type'   => $this->str($request->payout_type ?? 'cash'),
            'bank_name'     => $this->str($request->bank_name ?? ''),
            'bank_account'  => $this->str($request->bank_account ?? ''),
            'bank_iban'     => $this->str($request->bank_iban ?? ''),
            'wallet_number' => $this->str($request->wallet_number ?? ''),
            'base_salary'   => $this->num($request->base_salary ?? 0),
            'pay_period'    => $request->pay_period === 'monthly' ? 'monthly' : 'weekly',
            'start_date'    => $this->str($request->start_date ?? D::today()),
            'notes'         => $this->str($request->notes ?? ''),
            'department_id' => $request->department_id ? (int)$request->department_id : null,
            'manager_id'    => $request->manager_id    ? (int)$request->manager_id    : null,
            'role_id'       => $request->role_id       ? (int)$request->role_id       : null,
            'created_at'    => now()->toDateTimeString(),
            'updated_at'    => now()->toDateTimeString(),
        ]);

        return response()->json(['id' => $id]);
    }

    // PUT /api/admin/employees/:id
    public function update(Request $request, int $id)
    {
        $this->requirePerm('employees', 'edit');
        $user = DB::table('users')->where('id', $id)->first();
        if (!$user) return response()->json(['error' => 'غير موجود.'], 404);

        $data = [];
        $fields = ['name','job_title','id_number','address','payout_type','bank_name',
                   'bank_account','bank_iban','wallet_number','start_date','notes'];

        foreach ($fields as $f) {
            if ($request->has($f)) $data[$f] = $this->str($request->$f ?? '');
        }

        if ($request->has('phone')) {
            $phone = D::normPhone($request->phone);
            if (DB::table('users')->where('phone', $phone)->where('id', '!=', $id)->exists()) {
                return response()->json(['error' => 'رقم الهاتف مستخدم.'], 422);
            }
            $data['phone'] = $phone;
        }

        if ($request->has('email')) {
            $email = trim((string)($request->email ?? ''));
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return response()->json(['error' => 'البريد الإلكتروني غير صحيح.'], 422);
            }
            if ($email !== '' && DB::table('users')->where('email', $email)->where('id', '!=', $id)->exists()) {
                return response()->json(['error' => 'البريد الإلكتروني مستخدم.'], 422);
            }
            $data['email'] = $email !== '' ? $email : null;
        }

        if ($request->has('base_salary')) $data['base_salary'] = $this->num($request->base_salary);
        if ($request->has('pay_period'))  $data['pay_period']  = $request->pay_period === 'monthly' ? 'monthly' : 'weekly';
        if ($request->has('department_id')) $data['department_id'] = $request->department_id ? (int)$request->department_id : null;
        if ($request->has('manager_id'))    $data['manager_id']    = $request->manager_id    ? (int)$request->manager_id    : null;
        if ($request->has('role_id'))       $data['role_id']       = $request->role_id       ? (int)$request->role_id       : null;

        if ($request->password) {
            if (strlen($request->password) < 6) {
                return response()->json(['error' => 'كلمة المرور قصيرة.'], 422);
            }
            $data['password'] = Hash::make($request->password);
        }

        DB::table('users')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/employees/:id/avatar
    public function updateAvatar(Request $request, int $id)
    {
        $this->requirePerm('employees', 'edit');
        if (!DB::table('users')->where('id', $id)->exists()) {
            return response()->json(['error' => 'غير موجود.'], 404);
        }

        $request->validate(['avatar' => 'required|string']);

        if (!preg_match('#^data:image/(?:jpeg|png|gif|webp);base64,(.+)$#i', $request->avatar, $m)) {
            return response()->json(['error' => 'صيغة الصورة غير مدعومة.'], 422);
        }

        $avatarUrl = $this->resizeToDataUrl($m[1]);
        if (!$avatarUrl) {
            return response()->json(['error' => 'تعذر معالجة الصورة أو حجمها كبير جداً.'], 422);
        }

        DB::table('users')->where('id', $id)->update(['avatar' => $avatarUrl]);
        return response()->json(['avatar' => $avatarUrl]);
    }

    // POST /api/admin/employees/:id/active
    public function setActive(Request $request, int $id)
    {
        $this->requirePerm('employees', 'edit');
        $active = (bool)($request->active ?? true);
        DB::table('users')->where('id', $id)->update(['active' => $active ? 1 : 0]);
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/departments
    public function departments()
    {
        $this->requirePerm('employees', 'view');
        $rows = DB::table('departments')->orderBy('name')->get();
        return response()->json(['rows' => $rows]);
    }

    // GET /api/admin/employees/:id/shifts
    public function getShifts(int $id)
    {
        $this->requirePerm('employees', 'view');
        $shifts = DB::table('employee_shifts')
            ->where('user_id', $id)
            ->orderBy('day')
            ->get(['day', 'start_time', 'end_time']);
        return response()->json(['shifts' => $shifts]);
    }

    // POST /api/admin/employees/:id/shifts
    public function saveShifts(Request $request, int $id)
    {
        $this->requirePerm('employees', 'edit');
        if (!DB::table('users')->where('id', $id)->exists()) {
            return response()->json(['error' => 'غير موجود.'], 404);
        }
        $request->validate([
            'shifts'              => 'present|array',
            'shifts.*.day'        => 'required|integer|min:0|max:6',
            'shifts.*.start_time' => ['required','string','regex:/^\d{2}:\d{2}$/'],
            'shifts.*.end_time'   => ['required','string','regex:/^\d{2}:\d{2}$/'],
        ]);
        DB::transaction(function () use ($request, $id) {
            DB::table('employee_shifts')->where('user_id', $id)->delete();
            $rows = [];
            foreach ($request->shifts as $s) {
                $rows[] = [
                    'user_id'    => $id,
                    'day'        => (int)$s['day'],
                    'start_time' => $s['start_time'],
                    'end_time'   => $s['end_time'],
                ];
            }
            if ($rows) DB::table('employee_shifts')->insert($rows);
        });
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/departments
    public function storeDept(Request $request)
    {
        $this->requirePerm('employees', 'add');
        $request->validate(['name' => 'required|string|max:200']);
        $id = DB::table('departments')->insertGetId([
            'name'       => $this->str($request->name),
            'color'      => $this->str($request->color ?? '#6366f1'),
            'created_at' => D::now(),
        ]);
        return response()->json(['id' => $id]);
    }

    // PUT /api/admin/departments/:id
    public function updateDept(Request $request, int $id)
    {
        $this->requirePerm('employees', 'edit');
        $data = [];
        if ($request->has('name'))  $data['name']  = $this->str($request->name);
        if ($request->has('color')) $data['color'] = $this->str($request->color);
        DB::table('departments')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/departments/:id
    public function destroyDept(int $id)
    {
        $this->requirePerm('employees', 'delete');
        if (DB::table('users')->where('department_id', $id)->exists()) {
            return response()->json(['error' => 'القسم يحتوي على موظفين.'], 422);
        }
        DB::table('departments')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }
}
