<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $devices = $request->user()->deviceTokens()
            ->orderByDesc('last_seen_at')
            ->get()
            ->map(fn (DeviceToken $device) => [
                'id' => $device->id,
                'platform' => $device->platform,
                'device_name' => $device->device_name,
                'last_seen_at' => $device->last_seen_at?->toIso8601String(),
            ]);

        return response()->json(['devices' => $devices]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:190'],
            'platform' => ['nullable', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $device = DeviceToken::updateOrCreate(
            ['token' => $data['token']],
            [
                'user_id' => $request->user()->id,
                'platform' => $data['platform'] ?? 'android',
                'device_name' => $data['device_name'] ?? null,
                'last_seen_at' => now(),
            ],
        );

        return response()->json([
            'device' => ['id' => $device->id, 'platform' => $device->platform],
        ], 201);
    }

    public function destroy(Request $request, DeviceToken $device): JsonResponse
    {
        abort_unless($device->user_id === $request->user()->id, 404);

        $device->delete();

        return response()->json(['message' => 'Device removed.']);
    }
}
