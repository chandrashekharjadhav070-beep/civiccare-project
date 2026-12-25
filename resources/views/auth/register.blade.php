@extends('layouts.app')

@section('title', 'Register — CivicCare')

@section('content')
<section class="auth-card card">
    <h2>Create Citizen Account</h2>
    <p class="muted">Register to submit and track your complaints.</p>

    <form action="{{ route('register.post') }}" method="POST" id="registerForm" novalidate>
        @csrf
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required minlength="2" placeholder="e.g., Aarav Patil">
            <small class="field-error" id="nameError"></small>
        </div>

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="you@example.com">
            <small class="field-error" id="emailError"></small>
        </div>

        <div class="form-group">
            <label for="phone">Mobile Number</label>
            <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required pattern="[0-9]{10,15}" placeholder="10-digit mobile number">
            <small class="field-error" id="phoneError"></small>
        </div>

        <div class="form-group">
            <label for="password">Password (min 6 characters)</label>
            <input type="password" id="password" name="password" required minlength="6">
            <small class="field-error" id="passwordError"></small>
        </div>

        <div class="form-group">
            <label for="password_confirmation">Confirm Password</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6">
            <small class="field-error" id="confirmError"></small>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Create Account</button>
    </form>

    <p class="mt-sm text-center muted">Already have an account? <a href="{{ route('login') }}">Login here</a></p>
</section>
@endsection
