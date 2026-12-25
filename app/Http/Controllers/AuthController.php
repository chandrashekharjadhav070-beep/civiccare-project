<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showRegister()
    {
        return view('auth.register');
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:2|max:80',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|min:10|max:15',
            'password' => 'required|string|min:6|confirmed',
        ]);

        if (User::where('email', strtolower($validated['email']))->exists()) {
            return back()->withInput()->withErrors(['email' => 'This email is already registered.']);
        }

        $user = User::create([
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'role' => 'user',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        // Store a helpful cookie for user preference / last login name (Session + Cookie requirement)
        Cookie::queue('grievance_user_name', $user->name, 60 * 24 * 7);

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
        ]);

        $remember = $request->boolean('remember');
        $user = User::where('email', strtolower($credentials['email']))->first();

        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            return back()->withInput(['email' => $credentials['email']])
                ->withErrors(['email' => 'Invalid email or password.']);
        }

        Auth::login($user, $remember);
        $request->session()->regenerate();

        Cookie::queue('grievance_user_name', $user->name, 60 * 24 * 7);

        if ($user->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('success', 'Welcome back, Admin ' . $user->name . '!');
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
}
