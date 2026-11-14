<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->data($request)]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($request->user())]]);
        $user = $request->user();
        $user->fill($data);
        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }
        $user->save();

        return response()->json(['data' => $this->data($request)]);
    }

    public function updateAvatar(Request $request): JsonResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        $user = $request->user();
        $avatar = $request->file('avatar');
        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }
        if ($avatar instanceof UploadedFile) {
            $user->avatar_path = $avatar->store('avatars', 'public');
            $user->save();
        }

        return response()->json(['data' => $this->data($request)]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $data = $request->validate(['current_password' => ['required', 'current_password'], 'password' => ['required', Password::defaults(), 'confirmed']]);
        $request->user()->update(['password' => Hash::make($data['password'])]);

        return response()->json(['message' => 'Senha atualizada com sucesso.']);
    }

    public function destroy(Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $user = $request->user();
        Auth::logout();
        $user->forceDelete();

        return response()->json(['message' => 'Conta excluída com sucesso.']);
    }

    /** @return array<string, mixed> */
    private function data(Request $request): array
    {
        $user = $request->user();
        $activities = ActivityLog::query()->where('user_id', $user->id)->whereIn('action', ['login_success', 'logout'])->latest()->limit(6)->get();

        return ['user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'profile_photo_url' => $user->profile_photo_url, 'avatar_initials' => $user->profileAvatarInitials(), 'avatar_gender_class' => $user->profileAvatarGenderClass()], 'activities' => $activities->map(fn (ActivityLog $activity): array => ['description' => $activity->description, 'action' => $activity->action, 'created_at' => $activity->created_at?->toISOString(), 'ip_address' => $activity->ip_address, 'device_type' => $activity->deviceType(), 'browser_name' => $activity->browserName(), 'dashboard_color' => $activity->dashboardColor(), 'dashboard_icon' => $activity->dashboardIcon()])->all()];
    }
}
