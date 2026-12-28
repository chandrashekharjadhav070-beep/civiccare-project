@extends('layouts.app')

@section('title', __('messages.login') . ' — ' . __('messages.brand'))

@section('content')
<section class="auth-card card">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem; margin-bottom:1.25rem; background:var(--bg); padding:0.3rem; border-radius:10px; border:1px solid var(--border);">
        <button type="button" id="tabLoginCitizen" class="btn btn-primary btn-sm" style="width:100%;">{{ __('messages.login_citizen_tab') }}</button>
        <button type="button" id="tabLoginAdmin" class="btn btn-ghost btn-sm" style="width:100%;">{{ __('messages.login_admin_tab') }}</button>
    </div>

    <h2 id="loginHeading">{{ __('messages.login_citizen_heading') }}</h2>
    <p id="loginSubtitle" class="muted">{{ __('messages.login_citizen_sub') }}</p>

    <form action="{{ route('login.post') }}" method="POST" id="loginForm" novalidate class="mt-sm">
        @csrf
        <input type="hidden" name="login_as" id="loginAsInput" value="{{ old('login_as', 'citizen') }}">

        <div class="form-group">
            <label for="email">{{ __('messages.email') }}</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="you@example.com">
            <small class="field-error" id="loginEmailError"></small>
        </div>

        <div class="form-group">
            <label for="password">{{ __('messages.password') }}</label>
            <input type="password" id="password" name="password" required minlength="6">
            <small class="field-error" id="loginPasswordError"></small>
        </div>

        <div class="form-group checkbox-row">
            <input type="checkbox" id="remember" name="remember">
            <label for="remember">{{ __('messages.remember_me') }}</label>
        </div>

        <button type="submit" class="btn btn-primary btn-block">{{ __('messages.login_btn') }}</button>
    </form>

    <p class="text-center mt-md muted">
        {{ __('messages.new_user') }} <a href="{{ route('register') }}">{{ __('messages.create_account') }}</a>
    </p>
</section>

<script>
(function () {
    const tabCitizen = document.getElementById('tabLoginCitizen');
    const tabAdmin = document.getElementById('tabLoginAdmin');
    const input = document.getElementById('loginAsInput');
    const heading = document.getElementById('loginHeading');
    const sub = document.getElementById('loginSubtitle');

    function setMode(mode) {
        input.value = mode;
        if (mode === 'admin') {
            tabAdmin.className = 'btn btn-primary btn-sm';
            tabCitizen.className = 'btn btn-ghost btn-sm';
            heading.textContent = @json(__('messages.login_admin_heading'));
            sub.textContent = @json(__('messages.login_admin_sub'));
        } else {
            tabCitizen.className = 'btn btn-primary btn-sm';
            tabAdmin.className = 'btn btn-ghost btn-sm';
            heading.textContent = @json(__('messages.login_citizen_heading'));
            sub.textContent = @json(__('messages.login_citizen_sub'));
        }
    }
    tabCitizen?.addEventListener('click', () => setMode('citizen'));
    tabAdmin?.addEventListener('click', () => setMode('admin'));
    setMode(input.value || 'citizen');
})();
</script>
@endsection
