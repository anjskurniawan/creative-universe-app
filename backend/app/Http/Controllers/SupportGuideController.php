<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SupportGuideController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $term = mb_strtolower(trim($data['search'] ?? ''));
        $guides = collect(config('support.guides'))->filter(
            fn (array $guide) => $term === '' || str_contains(mb_strtolower(implode(' ', $guide)), $term),
        )->values();

        return response()->json(['guides' => $guides])->header('Cache-Control', 'private, no-store');
    }

    public function status(): JsonResponse
    {
        $maintenance = app()->isDownForMaintenance();

        return response()->json([
            'status' => $maintenance ? 'maintenance' : 'available',
            'help' => 'Hubungi tim IT melalui kanal internal jika portal tidak dapat digunakan.',
        ])->header('Cache-Control', 'no-store');
    }
}
