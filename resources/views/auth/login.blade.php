@extends('layouts.app')

@section('title', 'Login — CivicCare')

@section('content')
<section class="auth-card card">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem; margin-bottom:1.25rem; background:var(--bg); padding:0.3rem; border-radius:10px; border:1px solid var(--border);">
        <button type="button" id="tabCitizen" class="btn btn-primary btn-sm" style="width:100%;">Login as Citizen</button>
        <button type="button" id="tabAdmin" class="btn btn-ghost btn-sm" style="width:100%;">Login as Admin</button>
    </div>

    <h2 id="loginHeading">Citizen Sign In</h2>
    <p id="loginSubtitle" class="muted">Sign in to register and track your complaints.</p>

    <form action="{{ route('login.post') }}" method="POST" id="loginForm" novalidate class="mt-sm">
        @csrf
        <input type="hidden" name="login_as" id="loginAsInput" value="citizen">

        <div class="form-group">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="Enter your citizen email">
            <small class="field-error" id="loginEmailError"></small>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required minlength="6" placeholder="Enter your password">
            <small class="field-error" id="loginPasswordError"></small>
        </div>

        <div class="form-group checkbox-row">
            <input type="checkbox" id="remember" name="remember">
            <label for="remember">Keep me signed in (Remember Cookie)</label>
        </div>

        <button type="submit" id="loginSubmitBtn" class="btn btn-primary btn-block">Login as Citizen</button>
    </form>

    <p id="registerPrompt" class="mt-sm text-center muted">New citizen? <a href="{{ route('register') }}">Create an account</a></p>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabCitizen = document.getElementById('tabCitizen');
    const tabAdmin = document.getElementById('tabAdmin');
    const heading = document.getElementById('loginHeading');
    const subtitle = document.getElementById('loginSubtitle');
    const emailInput = document.getElementById('email');
    const submitBtn = document.getElementById('loginSubmitBtn');
    const loginAs = document.getElementById('loginAsInput');
    const registerPrompt = document.getElementById('registerPrompt');

    const switchRole = (role) => {
        const isAdmin = role === 'admin';
        loginAs.value = role;
        tabCitizen.className = isAdmin ? 'btn btn-ghost btn-sm' : 'btn btn-primary btn-sm';
        tabAdmin.className = isAdmin ? 'btn btn-primary btn-sm' : 'btn btn-ghost btn-sm';
        heading.textContent = isAdmin ? 'Municipal Admin / Officer Sign In' : 'Citizen Sign In';
        subtitle.textContent = isAdmin
            ? 'Authorized municipal officers and administrators only.'
            : 'Sign in to register and track your complaints.';
        emailInput.placeholder = isAdmin ? 'Enter official admin email' : 'Enter your citizen email';
        submitBtn.textContent = isAdmin ? 'Login as Admin' : 'Login as Citizen';
        registerPrompt.style.display = isAdmin ? 'none' : 'block';
    };

    tabCitizen.addEventListener('click', () => switchRole('citizen'));
    tabAdmin.addEventListener('click', () => switchRole('admin'));
});
</script>
@endsection