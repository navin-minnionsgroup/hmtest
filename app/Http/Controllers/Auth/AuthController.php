<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Roles\Models\Role;
use App\Modules\SaaS\Models\Tenant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        if (! Auth::attempt($data, $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }
        if (Auth::user()->status !== 'active') {
            Auth::logout();

            return back()->withErrors(['email' => 'This account is not active.'])->onlyInput('email');
        }
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hotel_company' => ['required', 'string', 'max:120'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $tenant = Tenant::create([
            'code' => 'T'.strtoupper(Str::random(8)),
            'name' => $data['hotel_company'],
            'email' => $data['email'],
            'status' => 'trial',
            'trial_ends_at' => now()->addDays(14),
        ]);
        $tenant->setting()->create(['settings' => []]);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'status' => 'active',
        ]);
        $ownerRole = Role::withoutGlobalScopes()->where('slug', 'hotel_owner')->first();
        if ($ownerRole) {
            $user->roles()->attach($ownerRole->id, ['tenant_id' => $tenant->id]);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('wizard.create')->with('status', 'Welcome to Hotel OS. Complete your property setup to get started.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
