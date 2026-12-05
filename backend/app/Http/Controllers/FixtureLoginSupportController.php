<?php

namespace App\Http\Controllers;

use App\Services\FixturePortalPrincipal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class FixtureLoginSupportController
{
    public function __construct(private FixturePortalPrincipal $principal) {}

    public function store(Request $request): JsonResponse
    {
        // Do not flash unverified contact details back into a browser session.
        abort_unless($request->expectsJson(), 406);
        $rules = [
            'key' => ['required', 'uuid'],
            'summary' => ['required', 'string', 'max:200'],
            'email' => ['required', 'string', 'email:rfc', 'max:254'],
            'whatsapp' => ['required', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
        ];
        if (array_diff_key($request->all(), $rules) !== []) {
            throw ValidationException::withMessages(['report' => 'Unsupported report fields.']);
        }
        $input = $request->validate($rules);
        $input['key'] = strtolower($input['key']);

        return DB::transaction(function () use ($input): JsonResponse {
            $created = DB::table('fixture_support_login_tickets')->insertOrIgnore($input + [
                'reference' => (string) Str::uuid(), 'created_at' => now(),
            ]);
            $ticket = DB::table('fixture_support_login_tickets')->where('key', $input['key'])->first();
            abort_if($ticket === null, 409);
            foreach ($input as $field => $value) {
                abort_unless($value === $ticket->$field, 409);
            }

            return $this->json([
                'reference' => $ticket->reference,
                'message' => 'Laporan diterima. Petugas akan menghubungi melalui kontak yang kamu isi.',
            ], $created ? 201 : 200);
        }, 3);
    }

    public function queue(Request $request): JsonResponse
    {
        $this->authorizeAdmin($request);

        return $this->json(DB::table('fixture_support_login_tickets')->latest('id')->limit(25)->get(['reference', 'created_at']));
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $this->authorizeAdmin($request);
        $ticket = DB::table('fixture_support_login_tickets')->where('reference', $reference)
            ->first(['reference', 'summary', 'email', 'whatsapp', 'created_at']);
        abort_if($ticket === null, 404);

        return $this->json($ticket);
    }

    private function authorizeAdmin(Request $request): void
    {
        [, $role] = $this->principal->resolve($request);
        abort_unless($role === 'admin', 403);
    }

    private function json(mixed $data, int $status = 200): JsonResponse
    {
        return response()->json($data, $status)->header('Cache-Control', 'private, no-store');
    }
}
