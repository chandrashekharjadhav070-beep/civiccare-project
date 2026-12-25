@extends('layouts.app')

@section('title', 'Login — CivicCare')

@section('content')
<section class="auth-card card">
    <h2>Sign In</h2>
    @if(request()->cookie('grievance_user_name'))
        <p class="muted">Welcome back, <strong>{{ request()->cookie('grievance_user_name') }}</strong>!</p>
    @else
        <p class="muted">Access your user or administrator dashboard.</p>
    @endif

    <form action="{{ route('login.post') }}" method="POST" id="loginForm" novalidate>
        @csrf
        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="Enter your email">
            <small class="field-error" id="loginEmailError"></small>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6">
            <small class="field-error" id="loginPasswordError"></small>
        </div>

        <div class="form-group checkbox-row">
            <input type="checkbox" id="remember" name="remember">
            <label for="remember">Keep me signed in (Remember Cookie)</label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Login</button>
    </form>

    <p class="mt-sm text-center muted">New user? <a href="{{ route('register') }}">Create an account</a></p>
</section>
@endsection