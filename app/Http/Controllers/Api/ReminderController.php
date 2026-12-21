<?php

namespace App\Http\Controllers\Api;

use Carbon\CarbonImmutable;
use App\Http\Controllers\Controller;
use App\Models\Reminder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReminderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $reminders = Reminder::where('user_id', $request->user()->id)
            ->pending()
            ->where('fire_at', '>=', CarbonImmutable::now('UTC')->subMinutes(5))
            ->orderBy('fire_at')
            ->limit((int) $request->query('limit', 100))
            ->get()
            ->map(fn (Reminder $reminder) => [
                'id' => $reminder->id,
                'type' => $reminder->type,
                'title' => $reminder->title,
                'body' => $reminder->body,
                'fire_at' => $reminder->fire_at->toIso8601String(),
                'payload' => $reminder->payload,
            ]);

        return response()->json(['reminders' => $reminders]);
    }
}
