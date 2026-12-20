<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Category;
use App\Models\User;
use App\Support\WallClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    private const DEFAULT_CATEGORIES = [
        ['name' => 'عمل', 'name_en' => 'Work', 'color' => '#5B8CFF', 'icon' => 'briefcase'],
        ['name' => 'شخصي', 'name_en' => 'Personal', 'color' => '#A78BFA', 'icon' => 'heart'],
        ['name' => 'دراسة', 'name_en' => 'Study', 'color' => '#35D0A5', 'icon' => 'book'],
        ['name' => 'صحة', 'name_en' => 'Health', 'color' => '#F5B544', 'icon' => 'activity'],
    ];

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = User::create([
            'name' => $request->string('name'),
            'email' => $request->string('email'),
            'password' => $request->string('password'),
            'timezone' => WallClock::safeTimezone($request->input('timezone', WallClock::DEFAULT_TIMEZONE)),
            'locale' => $request->input('locale', 'ar'),
            'role' => 'user',
            'status' => 'active',
            'plan' => 'free',
            'last_active_at' => now(),
        ]);

        $this->seedCategories($user);

        $token = $user->createToken($request->input('device_name', 'mobile'))->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        if (! $user->isActive()) {
            return response()->json(['message' => 'This account is suspended.'], 403);
        }

        $user->markActive();

        $token = $user->createToken($data['device_name'] ?? 'mobile')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => new UserResource($request->user())]);
    }

    public function updateMe(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'timezone' => ['sometimes', 'string', 'timezone'],
            'locale' => ['sometimes', 'in:ar,en'],
            'current_password' => ['required_with:password', 'string'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $user = $request->user();

        if (isset($data['password'])) {
            if (! Hash::check($data['current_password'] ?? '', $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Current password is incorrect.'],
                ]);
            }

            $user->password = $data['password'];
        }

        if (isset($data['name'])) {
            $user->name = $data['name'];
        }

        if (isset($data['timezone'])) {
            $user->timezone = WallClock::safeTimezone($data['timezone']);
        }

        if (isset($data['locale'])) {
            $user->locale = $data['locale'];
        }

        $user->save();

        return response()->json(['user' => new UserResource($user->fresh())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Signed out.']);
    }

    private function seedCategories(User $user): void
    {
        $locale = $user->locale === 'en' ? 'name_en' : 'name';

        foreach (self::DEFAULT_CATEGORIES as $index => $category) {
            Category::create([
                'user_id' => $user->id,
                'name' => $category[$locale],
                'color' => $category['color'],
                'icon' => $category['icon'],
                'sort_order' => $index,
            ]);
        }
    }
}
