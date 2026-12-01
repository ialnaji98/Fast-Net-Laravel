<?php

namespace App\Http\Controllers\Api;

use App\Filters\TaskFilter;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TaskController extends BaseApiController
{
    // GET /api/me/tasks
    public function myTasks(Request $request)
    {
        $uid = $request->user()->id;
        $rows = DB::table('tasks as t')
            ->where('t.user_id', $uid)
            ->leftJoin('bb_subscribers as bs', 'bs.id', '=', 't.bb_sub_id')
            ->leftJoin('network_devices as nd', 'nd.id', '=', 't.device_id')
            ->select(
                't.*',
                'bs.name as bb_sub_name',
                'bs.phone as bb_sub_phone',
                'bs.address as bb_sub_address',
                'bs.package as bb_sub_package',
                'bs.ip_address as bb_sub_ip',
                'bs.router_name as bb_sub_router',
                'bs.wifi_ssid as bb_sub_ssid',
                'bs.wifi_password as bb_sub_wifi_pass',
                'bs.expires_on as bb_sub_expires',
                'bs.notes as bb_sub_notes',
                'nd.name as device_name',
                'nd.type as device_type',
                'nd.brand as device_brand',
                'nd.model as device_model',
                'nd.ip_address as device_ip',
                'nd.location as device_location',
                'nd.status as device_status',
                'nd.notes as device_notes'
            )
            ->orderByDesc('t.created_at')
            ->get();
        return response()->json(['rows' => $rows]);
    }

    // POST /api/tasks/extra
    public function storeExtra(Request $request)
    {
        $request->validate(['title' => 'required|string|max:300']);
        $uid = $request->user()->id;
        $now = D::now();

        $id = DB::table('tasks')->insertGetId([
            'user_id'    => $uid,
            'title'      => $this->str($request->title),
            'details'    => $this->str($request->details ?? ''),
            'due_day'    => $this->str($request->day ?? D::today()),
            'priority'   => 'normal',
            'status'     => 'submitted',
            'extra'      => 1,
            'created_at' => $now,
        ]);

        // Notify admins about the extra task
        $task = DB::table('tasks')->where('id', $id)->first();
        $emp  = DB::table('users')->where('id', $uid)->first();
        $this->notifyAdmins('task_submitted',
            'مهمة إضافية بانتظار المراجعة',
            ($emp->name ?? '') . ': ' . $task->title,
            $id
        );

        return response()->json(['id' => $id]);
    }

    // POST /api/tasks/:id/submit
    public function submit(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('tasks')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        if (!in_array($row->status, ['open'])) {
            return response()->json(['error' => 'لا يمكن تسليم المهمة.'], 422);
        }

        DB::table('tasks')->where('id', $id)->update([
            'status'       => 'submitted',
            'submit_note'  => $this->str($request->note ?? ''),
            'submitted_at' => D::now(),
        ]);

        // Notify admins
        $emp = DB::table('users')->where('id', $uid)->first();
        $this->notifyAdmins('task_submitted',
            'تم تسليم مهمة',
            ($emp->name ?? '') . ': ' . $row->title,
            $id
        );

        return response()->json(['ok' => true]);
    }

    // POST /api/tasks/:id/unsubmit
    public function unsubmit(Request $request, int $id)
    {
        $uid = $request->user()->id;
        $row = DB::table('tasks')->where('id', $id)->where('user_id', $uid)->first();
        if (!$row) return response()->json(['error' => 'غير موجود.'], 404);
        if ($row->status !== 'submitted') {
            return response()->json(['error' => 'المهمة غير مسلّمة.'], 422);
        }

        DB::table('tasks')->where('id', $id)->update([
            'status'       => 'open',
            'submit_note'  => '',
            'submitted_at' => null,
        ]);
        return response()->json(['ok' => true]);
    }

    // GET /api/admin/tasks?status=&user=&extra=
    public function index(Request $request, TaskFilter $filter)
    {
        $this->requirePerm('tasks', 'view');
        $q = DB::table('tasks as t')
            ->join('users as u', 'u.id', '=', 't.user_id')
            ->leftJoin('bb_subscribers as bs', 'bs.id', '=', 't.bb_sub_id')
            ->leftJoin('network_devices as nd', 'nd.id', '=', 't.device_id')
            ->select(
                't.*',
                'u.name',
                'u.job_title',
                'bs.name as bb_sub_name',
                'bs.phone as bb_sub_phone',
                'nd.name as device_name',
                'nd.type as device_type'
            );

        $filter->apply($q, $request);

        return response()->json(['rows' => $q->orderByDesc('t.created_at')->get()]);
    }

    // POST /api/admin/tasks
    public function store(Request $request)
    {
        $this->requirePerm('tasks', 'add');
        $request->validate(['title' => 'required|string|max:300']);

        $userIds = [];
        if ($request->all_users) {
            $userIds = DB::table('users')->where('active', 1)->where('role', '!=', 'admin')->pluck('id')->toArray();
        } elseif ($request->user_ids) {
            $userIds = (array)$request->user_ids;
        }

        $now      = D::now();
        $title    = $this->str($request->title);
        $details  = $this->str($request->details ?? '');
        $dueDay   = $this->str($request->due_day ?? D::today());
        $priority = $this->str($request->priority ?? 'normal');
        $bbSubId  = $request->input('bb_sub_id') ? (int)$request->input('bb_sub_id') : null;
        $deviceId = $request->input('device_id')  ? (int)$request->input('device_id')  : null;
        $ids      = [];

        foreach ($userIds as $uid) {
            $taskId = DB::table('tasks')->insertGetId([
                'user_id'    => (int)$uid,
                'title'      => $title,
                'details'    => $details,
                'due_day'    => $dueDay,
                'priority'   => $priority,
                'status'     => 'open',
                'extra'      => 0,
                'bb_sub_id'  => $bbSubId,
                'device_id'  => $deviceId,
                'created_at' => $now,
            ]);
            $ids[] = $taskId;

            // Notify the employee
            $this->notify((int)$uid, 'task_assigned', 'مهمة جديدة', $title, $taskId);
        }

        return response()->json(['ids' => $ids]);
    }

    // PUT /api/admin/tasks/:id
    public function update(Request $request, int $id)
    {
        $this->requirePerm('tasks', 'edit');
        $task = DB::table('tasks')->where('id', $id)->first();
        if (!$task) return response()->json(['error' => 'غير موجود.'], 404);

        $request->validate(['title' => 'required|string|max:300']);

        $data = [
            'title'      => $this->str($request->input('title')),
            'details'    => $this->str($request->input('details', '')),
            'due_day'    => $this->str($request->input('due_day', '')),
            'priority'   => $this->str($request->input('priority', 'normal')),
            'admin_note' => $this->str($request->input('admin_note', $task->admin_note ?? '')),
        ];

        if ($request->has('user_id') && $request->input('user_id')) {
            $data['user_id'] = (int)$request->input('user_id');
        }
        if ($request->has('bb_sub_id')) {
            $data['bb_sub_id'] = $request->input('bb_sub_id') ? (int)$request->input('bb_sub_id') : null;
        }
        if ($request->has('device_id')) {
            $data['device_id'] = $request->input('device_id') ? (int)$request->input('device_id') : null;
        }

        DB::table('tasks')->where('id', $id)->update($data);
        return response()->json(['ok' => true]);
    }

    // POST /api/admin/tasks/close-all
    public function closeAll(Request $request)
    {
        $this->requirePerm('tasks', 'edit');
        $q = DB::table('tasks')->where('status', 'submitted');
        if ($request->query('user_id')) $q->where('user_id', (int)$request->query('user_id'));

        // Collect tasks before closing to notify employees
        $tasks = (clone $q)->get();
        $q->update(['status' => 'closed', 'closed_at' => D::now()]);

        foreach ($tasks as $t) {
            $this->notify($t->user_id, 'task_closed', 'تم قبول المهمة', $t->title, $t->id);
        }

        return response()->json(['ok' => true]);
    }

    // POST /api/admin/tasks/:id/close
    public function close(Request $request, int $id)
    {
        $this->requirePerm('tasks', 'edit');
        $task = DB::table('tasks')->where('id', $id)->first();
        DB::table('tasks')->where('id', $id)->update([
            'status'    => 'closed',
            'admin_note'=> $this->str($request->note ?? ''),
            'closed_at' => D::now(),
        ]);

        if ($task) {
            $this->notify($task->user_id, 'task_closed', 'تم قبول المهمة', $task->title, $id);
        }

        return response()->json(['ok' => true]);
    }

    // POST /api/admin/tasks/:id/reopen
    public function reopen(Request $request, int $id)
    {
        $this->requirePerm('tasks', 'edit');
        $task = DB::table('tasks')->where('id', $id)->first();
        DB::table('tasks')->where('id', $id)->update([
            'status'       => 'open',
            'admin_note'   => $this->str($request->note ?? ''),
            'submitted_at' => null,
            'closed_at'    => null,
        ]);

        if ($task) {
            $this->notify($task->user_id, 'task_reopened', 'تم إعادة فتح مهمة', $task->title, $id);
        }

        return response()->json(['ok' => true]);
    }

    // DELETE /api/admin/tasks/:id
    public function destroy(int $id)
    {
        $this->requirePerm('tasks', 'delete');
        DB::table('tasks')->where('id', $id)->delete();
        return response()->json(['ok' => true]);
    }

    // --- Helpers ---

    private function notify(int $userId, string $type, string $title, string $body = '', ?int $taskId = null): void
    {
        DB::table('notifications')->insert([
            'user_id'    => $userId,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'task_id'    => $taskId,
            'read_at'    => null,
            'created_at' => D::now(),
        ]);
    }

    private function notifyAdmins(string $type, string $title, string $body = '', ?int $taskId = null): void
    {
        $adminIds = DB::table('users')->where('role', 'admin')->pluck('id');
        foreach ($adminIds as $aid) {
            $this->notify($aid, $type, $title, $body, $taskId);
        }
    }
}
