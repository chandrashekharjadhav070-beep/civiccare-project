<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showRegister()
    {
        $categories = Category::orderBy('name')->get();
        return view('auth.register', compact('categories'));
    }

    public function register(Request $request)
    {
        $registerAs = $request->input('register_as', 'citizen');

        $rules = [
            'name' => 'required|string|min:2|max:80',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|min:10|max:15',
            'place' => 'required|string|min:2|max:100',
            'city' => 'required|string|min:2|max:80',
            'district' => 'required|string|min:2|max:80',
            'state' => 'required|string|min:2|max:80',
            'password' => 'required|string|min:6|confirmed',
            'register_as' => 'nullable|in:citizen,admin',
        ];

        if ($registerAs === 'admin') {
            $rules['department'] = 'required|string|max:100';
            $rules['invite_code'] = 'required|string';
        }

        $validated = $request->validate($rules);

        if (User::where('email', strtolower($validated['email']))->exists()) {
            return back()->withInput()->withErrors(['email' => 'This email is already registered.']);
        }

        $role = 'user';
        $department = null;

        if ($registerAs === 'admin') {
            $expectedCode = (string) env('ADMIN_INVITE_CODE', 'MUNICIPAL2026');
            if (!hash_equals($expectedCode, (string) $validated['invite_code'])) {
                return back()->withInput()->withErrors(['invite_code' => 'Invalid Municipal Officer Invite Code. Only authorized personnel can register as Admin.']);
            }
            $role = 'admin';
            $department = $validated['department'];
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'],
            'place' => $validated['place'],
            'city' => $validated['city'],
            'district' => $validated['district'],
            'state' => $validated['state'],
            'password' => Hash::make($validated['password']),
            'role' => $role,
            'department' => $department,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        Cookie::queue('grievance_user_name', $user->name, 60 * 24 * 7);

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('success', 'Municipal Admin account created! Welcome, ' . $user->name . '.');
        }

        return redirect()->route('dashboard')
            ->with('success', 'Registration successful! Welcome, ' . $user->name . '.');
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'login_as' => 'nullable|in:citizen,admin',
        ]);

        $loginAs = $credentials['login_as'] ?? 'citizen';
        $remember = $request->boolean('remember');
        $user = User::where('email', strtolower($credentials['email']))->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        if ($loginAs === 'admin' && !$user->isAdmin()) {
            return back()->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => 'Access denied. Citizen accounts cannot log in as Admin. Please use the Login as Citizen tab.']);
        }

        if ($loginAs === 'citizen' && $user->isAdmin()) {
            return back()->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => 'This is a Municipal Admin account. Please switch to the Login as Admin tab.']);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        Cookie::queue('grievance_user_name', $user->name, 60 * 24 * 7);

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('success', 'Welcome back, ' . $user->name . '!');
        }

        return redirect()->route('dashboard')
            ->with('success', 'Logged in successfully.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'You have been logged out safely.');
    }

    public function toggleTheme(Request $request)
    {
        $current = $request->cookie('ui_theme', 'light');
        $next = $current === 'dark' ? 'light' : 'dark';
        Cookie::queue('ui_theme', $next, 60 * 24 * 30);

        return back();
    }

    public function toggleLocale(Request $request)
    {
        $current = $request->session()->get('civiccare_locale', $request->cookie('civiccare_locale', 'en'));
        $next = $current === 'mr' ? 'en' : 'mr';
        $request->session()->put('civiccare_locale', $next);
        Cookie::queue('civiccare_locale', $next, 60 * 24 * 30);

        return back();
    }
}
