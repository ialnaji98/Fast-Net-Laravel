<?php

namespace App\Http\Controllers\Api;

use App\Helpers\DateHelper as D;
use App\Helpers\SettingsHelper;
use Illuminate\Support\Facades\DB;

class StateController extends BaseApiController
{
    public function index()
    {
        $setupNeeded = !DB::table('users')->where('role', 'admin')->exists();
        $user = auth('sanctum')->user();

        return response()->json([
            'setup_needed' => $setupNeeded,
            'user'         => $user ? $user->toPublicArray() : null,
            'settings'     => SettingsHelper::get(),
            'today'        => D::today(),
        ]);
    }
}
