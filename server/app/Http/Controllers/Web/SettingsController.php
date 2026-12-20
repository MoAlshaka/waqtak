<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Support\WallClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(Request $request): View
    {
        return view('settings', [
            'user' => $request->user(),
            'categories' => Category::where('user_id', $request->user()->id)->orderBy('sort_order')->get(),
            'timezones' => $this->timezones(),
            'locale' => app()->getLocale(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'timezone' => ['required', 'string', 'timezone'],
            'locale' => ['required', 'in:ar,en'],
        ]);

        $request->user()->update([
            'name' => $data['name'],
            'timezone' => WallClock::safeTimezone($data['timezone']),
            'locale' => $data['locale'],
        ]);

        $request->session()->put('locale', $data['locale']);

        return back()->with('status', __('Settings saved.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        if (! Hash::check($data['current_password'], $request->user()->password)) {
            throw ValidationException::withMessages([
                'current_password' => __('Current password is incorrect.'),
            ]);
        }

        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', __('Password changed.'));
    }

    public function switchLocale(Request $request): RedirectResponse
    {
        $data = $request->validate(['locale' => ['required', 'in:ar,en']]);

        $request->session()->put('locale', $data['locale']);

        if ($request->user()) {
            $request->user()->update(['locale' => $data['locale']]);
        }

        return back();
    }

    /** @return array<string, string> */
    private function timezones(): array
    {
        $common = [
            'Africa/Cairo' => 'القاهرة (Cairo)',
            'Asia/Riyadh' => 'الرياض (Riyadh)',
            'Asia/Dubai' => 'دبي (Dubai)',
            'Asia/Amman' => 'عمّان (Amman)',
            'Asia/Beirut' => 'بيروت (Beirut)',
            'Africa/Casablanca' => 'الدار البيضاء (Casablanca)',
            'Africa/Tunis' => 'تونس (Tunis)',
            'Europe/London' => 'لندن (London)',
            'Europe/Paris' => 'باريس (Paris)',
            'Europe/Berlin' => 'برلين (Berlin)',
            'America/New_York' => 'نيويورك (New York)',
            'America/Los_Angeles' => 'لوس أنجلوس (Los Angeles)',
            'Asia/Kolkata' => 'كالكوتا (Kolkata)',
            'Asia/Tokyo' => 'طوكيو (Tokyo)',
            'UTC' => 'UTC',
        ];

        return $common;
    }
}
