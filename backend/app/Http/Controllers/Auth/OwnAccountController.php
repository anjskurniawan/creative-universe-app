<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OwnAccountController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $id = $request->user()->id;
        $user = DB::table('users')->leftJoin('departments', 'departments.id', '=', 'users.department_id')
            ->where('users.id', $id)->first([
                'users.id', 'users.name', 'users.email', 'users.whatsapp_number', 'users.access_status', 'users.profile_picture_key',
                'departments.name as department',
            ]);
        $user->has_photo = $user->profile_picture_key !== null;
        unset($user->profile_picture_key);
        $user->username = DB::table('auth_identities')->where('user_id', $id)
            ->where('provider', $request->session()->get('auth_provider'))->value('username');
        $user->provider = $request->session()->get('auth_provider');
        $user->roles = DB::table('user_roles')->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.user_id', $id)->whereNull('user_roles.ended_at')->pluck('roles.name');
        $user->onboarding_status = DB::table('onboarding_states')->where('user_id', $id)->value('status');

        return response()->json($user)->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request): JsonResponse
    {
        abort_if($request->session()->get('auth_provider') === 'doran'
            && DB::table('onboarding_states')->where('user_id', $request->user()->id)->value('status') !== 'completed',
            403, 'Lengkapi onboarding terlebih dahulu.');
        $unexpected = array_diff(array_keys($request->all()), ['name', 'whatsapp_number']);
        abort_if($unexpected !== [], 403, 'Hanya nama dan WhatsApp dapat diubah melalui endpoint ini.');

        if ($request->has('whatsapp_number') && is_string($request->input('whatsapp_number'))) {
            $number = preg_replace('/[ ()-]/', '', $request->input('whatsapp_number'));
            if (str_starts_with($number, '08')) {
                $number = '+62'.substr($number, 1);
            } elseif (str_starts_with($number, '62')) {
                $number = '+'.$number;
            }
            $request->merge(['whatsapp_number' => $number]);
        }
        if ($request->has('name') && is_string($request->input('name'))) {
            $request->merge(['name' => trim($request->input('name'))]);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'whatsapp_number' => ['sometimes', 'required', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
        ]);
        abort_if($data === [], 422, 'Pilih data yang akan diubah.');

        DB::transaction(function () use ($request, $data): void {
            $account = DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($account && $account->access_status === 'active'
                && (int) $account->session_version === (int) $request->session()->get('account_session_version', 0),
                401, 'Sesi akun sudah tidak berlaku.');
            DB::table('users')->where('id', $account->id)->update($data + ['updated_at' => now()]);
        }, 3);

        return $this->show($request);
    }

    public function logoutAll(Request $request): Response
    {
        DB::transaction(function () use ($request): void {
            $account = DB::table('users')->where('id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($account && $account->access_status === 'active'
                && (int) $account->session_version === (int) $request->session()->get('account_session_version', 0),
                401, 'Sesi akun sudah tidak berlaku.');
            DB::table('users')->where('id', $account->id)->increment('session_version');
            DB::table('personal_access_tokens')->where('tokenable_type', (new User)->getMorphClass())
                ->where('tokenable_id', $account->id)->delete();
        }, 3);
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent()->header('Cache-Control', 'private, no-store');
    }
}
