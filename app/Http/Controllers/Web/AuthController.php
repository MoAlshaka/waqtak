<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\User;
use App\Support\WallClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const DEFAULT_CATEGORIES = [
        ['name' => 'عمل', 'name_en' => 'Work', 'color' => '#5B8CFF', 'icon' => 'briefcase'],
        ['name' => 'شخصي', 'name_en' => 'Personal', 'color' => '#A78BFA', 'icon' => 'heart'],
        ['name' => 'دراسة', 'name_en' => 'Study', 'color' => '#35D0A5', 'icon' => 'book'],
        ['name' => 'صحة', 'name_en' => 'Health', 'color' => '#F5B544', 'icon' => 'activity'],
    ];

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        $request->session()->regenerate();

        if (! $request->user()->isActive()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => __('Your account is suspended. Contact the administrator.'),
            ]);
        }

        $request->user()->markActive();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'timezone' => ['nullable', 'string', 'timezone'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'timezone' => WallClock::safeTimezone($data['timezone'] ?? WallClock::DEFAULT_TIMEZONE),
            'locale' => app()->getLocale(),
            'role' => 'user',
            'status' => 'active',
            'plan' => 'free',
            'last_active_at' => now(),
        ]);

        foreach (self::DEFAULT_CATEGORIES as $index => $category) {
            Category::create([
                'user_id' => $user->id,
                'name' => app()->getLocale() === 'en' ? $category['name_en'] : $category['name'],
                'color' => $category['color'],
                'icon' => $category['icon'],
                'sort_order' => $index,
            ]);
        }

        Auth::login($user);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
