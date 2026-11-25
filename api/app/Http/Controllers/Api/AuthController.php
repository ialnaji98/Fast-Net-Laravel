<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Helpers\DateHelper as D;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends BaseApiController
{
    public function login(Request $request)
    {
        $request->validate([
            'identifier' => 'required|string',
            'password'   => 'required|string',
        ]);

        $id = trim($request->identifier);
        $user = User::where('phone', $id)
            ->orWhere('email', $id)
            ->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'بيانات الدخول غير صحيحة'], 401);
        }

        if (!($user->active ?? true)) {
            return response()->json(['message' => 'الحساب غير مفعّل.'], 403);
        }

        $token = $user->createToken('spa')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $user->toPublicArray(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['ok' => true]);
    }

    public function me(Request $request)
    {
        return response()->json($request->user()->toPublicArray());
    }

    public function changePassword(Request $request)
    {
        $request->validate([
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:6',
        ]);

        $user = $request->user();
        if (!Hash::check($request->old_password, $user->password)) {
            return response()->json(['error' => 'كلمة المرور القديمة غير صحيحة.'], 422);
        }

        $user->update(['password' => Hash::make($request->new_password)]);
        return response()->json(['ok' => true]);
    }

    public function updateAvatar(Request $request)
    {
        $request->validate(['avatar' => 'required|string']);

        if (!preg_match('#^data:image/(?:jpeg|png|gif|webp);base64,(.+)$#i', $request->avatar, $m)) {
            return response()->json(['error' => 'صيغة الصورة غير مدعومة.'], 422);
        }

        $avatarUrl = $this->resizeToDataUrl($m[1]);
        if (!$avatarUrl) {
            return response()->json(['error' => 'تعذر معالجة الصورة أو حجمها كبير جداً.'], 422);
        }

        $request->user()->update(['avatar' => $avatarUrl]);
        return response()->json(['avatar' => $avatarUrl]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        if ($user->role !== 'admin') {
            return response()->json(['error' => 'ما عندك صلاحية.'], 403);
        }

        $request->validate([
            'name'      => 'sometimes|string|max:200',
            'phone'     => 'sometimes|string|max:30',
            'job_title' => 'sometimes|string|max:200',
        ]);

        $data = array_filter([
            'name'      => $request->has('name')      ? $this->str($request->name)      : null,
            'phone'     => $request->has('phone')     ? D::normPhone($request->phone)   : null,
            'job_title' => $request->has('job_title') ? $this->str($request->job_title) : null,
        ]);

        $user->update($data);
        return response()->json($user->fresh()->toPublicArray());
    }
}
