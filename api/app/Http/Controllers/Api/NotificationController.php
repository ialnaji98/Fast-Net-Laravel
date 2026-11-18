<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NotificationController extends BaseApiController
{
    // GET /me/notifications
    public function index(Request $request)
    {
        $uid = $request->user()->id;
        $items = DB::table('notifications')
            ->where('user_id', $uid)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();
        $unread = $items->whereNull('read_at')->count();
        return response()->json(['items' => $items, 'unread' => $unread]);
    }

    // GET /me/notifications/count
    public function count(Request $request)
    {
        $uid   = $request->user()->id;
        $count = DB::table('notifications')->where('user_id', $uid)->whereNull('read_at')->count();
        return response()->json(['unread' => $count]);
    }

    // POST /me/notifications/read-all
    public function readAll(Request $request)
    {
        $uid = $request->user()->id;
        DB::table('notifications')->where('user_id', $uid)->whereNull('read_at')
            ->update(['read_at' => D::now()]);
        return response()->json(['ok' => true]);
    }

    // POST /me/notifications/{id}/read
    public function readOne(Request $request, int $id)
    {
        $uid = $request->user()->id;
        DB::table('notifications')->where('id', $id)->where('user_id', $uid)
            ->update(['read_at' => D::now()]);
        return response()->json(['ok' => true]);
    }
}
