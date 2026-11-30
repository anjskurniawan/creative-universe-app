<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class AccountSettingsController extends Controller
{
    public function preferences(Request $request)
    {
        $prefs = DB::table('user_preferences')->where('user_id', $request->user()->id)->first();

        return response()->json(['language_code' => $prefs?->language_code ?? 'id', 'theme' => $prefs?->theme ?? 'auto'])
            ->header('Cache-Control', 'private, no-store');
    }

    public function updatePreferences(Request $request)
    {
        $data = $request->validate([
            'theme' => ['sometimes', Rule::in(['light', 'dark', 'auto'])],
            'language_code' => ['sometimes', Rule::in(['id'])],
        ]);
        abort_if($data === [] || count($data) !== count($request->all()), 422, 'Pengaturan tidak valid.');
        DB::transaction(function () use ($request, $data) {
            $this->lockAccount($request);
            DB::table('user_preferences')->insertOrIgnore([
                'user_id' => $request->user()->id, 'language_code' => 'id', 'theme' => 'auto', 'updated_at' => now(),
            ]);
            DB::table('user_preferences')->where('user_id', $request->user()->id)->update($data + ['updated_at' => now()]);
        }, 3);

        return $this->preferences($request);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:6', 'max:72', 'confirmed'],
        ]);
        abort_if(strlen($data['password']) > 72, 422, 'Kata sandi maksimal 72 byte.');
        DB::transaction(function () use ($request, $data) {
            $user = $this->lockAccount($request);
            abort_if(DB::table('auth_identities')->where('user_id', $user->id)->where('provider', 'doran')->exists(), 403);
            $identity = DB::table('auth_identities')->where('user_id', $user->id)->where('provider', 'local')->lockForUpdate()->first();
            abort_unless($identity && Hash::check($data['current_password'], $identity->password_hash), 422, 'Kata sandi saat ini tidak sesuai.');
            DB::table('auth_identities')->where('id', $identity->id)->update(['password_hash' => Hash::make($data['password'])]);
            DB::table('users')->where('id', $user->id)->increment('session_version');
            DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())->where('tokenable_id', $user->id)->delete();
        }, 3);
        // The current session remains valid; existing sessions have the old version.
        $request->session()->put('account_session_version', (int) $request->session()->get('account_session_version', 0) + 1);
        if ($request->session()->has('device_session_token')) {
            DB::table('account_device_sessions')->where('user_id', $request->user()->id)
                ->where('token_hash', hash('sha256', $request->session()->get('device_session_token')))
                ->whereNull('revoked_at')->update(['session_version' => $request->session()->get('account_session_version')]);
        }
        $request->session()->regenerate();
        Auth::guard('web')->setUser($request->user()->fresh());

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    public function photo(Request $request)
    {
        $key = DB::table('users')->where('id', $request->user()->id)->value('profile_picture_key');
        abort_unless($key && Storage::disk('local')->exists($key), 404);

        return Storage::disk('local')->response($key, null, ['Cache-Control' => 'private, no-store']);
    }

    public function uploadPhoto(Request $request)
    {
        $data = $request->validate(['photo' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(5 * 1024)]]);
        $path = $data['photo']->store('profile-photos', 'local');
        abort_unless(is_string($path) && $path !== '', 500, 'Unggahan foto gagal.');
        try {
            $old = DB::transaction(function () use ($request, $path) {
                $user = $this->lockAccount($request);
                DB::table('users')->where('id', $user->id)->update(['profile_picture_key' => $path, 'updated_at' => now()]);

                return $user->profile_picture_key;
            }, 3);
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($path);
            throw $e;
        }
        if ($old && $old !== $path) {
            Storage::disk('local')->delete($old);
        }

        return response()->json(['has_photo' => true])->header('Cache-Control', 'private, no-store');
    }

    public function removePhoto(Request $request)
    {
        $old = DB::transaction(function () use ($request) {
            $user = $this->lockAccount($request);
            DB::table('users')->where('id', $user->id)->update(['profile_picture_key' => null, 'updated_at' => now()]);

            return $user->profile_picture_key;
        }, 3);
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }

    private function lockAccount(Request $request): object
    {
        $user = DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
        abort_unless($user && $user->access_status === 'active'
            && (int) $user->session_version === (int) $request->session()->get('account_session_version', 0), 401);

        return $user;
    }
}
