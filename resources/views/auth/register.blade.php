@extends('layouts.app')

@section('title', __('messages.register') . ' — ' . __('messages.brand'))

@section('content')
<section class="auth-card card" style="max-width:560px;">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem; margin-bottom:1.25rem; background:var(--bg); padding:0.3rem; border-radius:10px; border:1px solid var(--border);">
        <button type="button" id="tabRegCitizen" class="btn btn-primary btn-sm" style="width:100%;">{{ __('messages.reg_citizen_tab') }}</button>
        <button type="button" id="tabRegAdmin" class="btn btn-ghost btn-sm" style="width:100%;">{{ __('messages.reg_admin_tab') }}</button>
    </div>

    <h2 id="regHeading">{{ __('messages.reg_citizen_heading') }}</h2>
    <p id="regSubtitle" class="muted">{{ __('messages.reg_citizen_sub') }}</p>

    <form action="{{ route('register.post') }}" method="POST" id="registerForm" novalidate class="mt-sm">
        @csrf
        <input type="hidden" name="register_as" id="registerAsInput" value="{{ old('register_as', 'citizen') }}">

        <div class="form-group">
            <label for="name">{{ __('messages.full_name') }}</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required minlength="2" placeholder="e.g., Aarav Patil">
            <small class="field-error" id="nameError"></small>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="email">{{ __('messages.email') }}</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="you@example.com">
                <small class="field-error" id="emailError"></small>
            </div>
            <div class="form-group">
                <label for="phone">{{ __('messages.phone') }}</label>
                <input type="text" id="phone" name="phone" value="{{ old('phone') }}" required minlength="10" placeholder="10-digit mobile">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="place">{{ __('messages.place') }}</label>
                <input type="text" id="place" name="place" value="{{ old('place') }}" required placeholder="e.g., Ward 7 / Main Road">
            </div>
            <div class="form-group">
                <label for="city">{{ __('messages.city') }}</label>
                <input type="text" id="city" name="city" value="{{ old('city') }}" required placeholder="e.g., Ashta">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="district">{{ __('messages.district') }}</label>
                <input type="text" id="district" name="district" value="{{ old('district') }}" required placeholder="e.g., Sangli">
            </div>
            <div class="form-group">
                <label for="state">{{ __('messages.state') }}</label>
                <input type="text" id="state" name="state" value="{{ old('state', 'Maharashtra') }}" required placeholder="e.g., Maharashtra">
            </div>
        </div>

        <div id="adminExtraFields" style="display:none;">
            <div class="form-group">
                <label for="department">{{ __('messages.department') }}</label>
                <select id="department" name="department">
                    <option value="All">{{ __('messages.all_departments') }}</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" {{ old('department') === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group">
                <label for="invite_code">{{ __('messages.invite_code') }}</label>
                <input type="password" id="invite_code" name="invite_code" placeholder="Enter official invite code">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="password">{{ __('messages.password') }}</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="password_confirmation">{{ __('messages.confirm_password') }}</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6">
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">{{ __('messages.register_btn') }}</button>
    </form>

    <p class="text-center mt-md muted">
        {{ __('messages.already_have_account') }} <a href="{{ route('login') }}">{{ __('messages.login') }}</a>
    </p>
</section>

<script>
(function () {
    const tabCitizen = document.getElementById('tabRegCitizen');
    const tabAdmin = document.getElementById('tabRegAdmin');
    const input = document.getElementById('registerAsInput');
    const extra = document.getElementById('adminExtraFields');
    const heading = document.getElementById('regHeading');
    const sub = document.getElementById('regSubtitle');

    function setMode(mode) {
        input.value = mode;
        if (mode === 'admin') {
            tabAdmin.className = 'btn btn-primary btn-sm';
            tabCitizen.className = 'btn btn-ghost btn-sm';
            extra.style.display = 'block';
            heading.textContent = @json(__('messages.reg_admin_heading'));
            sub.textContent = @json(__('messages.reg_admin_sub'));
        } else {
            tabCitizen.className = 'btn btn-primary btn-sm';
            tabAdmin.className = 'btn btn-ghost btn-sm';
            extra.style.display = 'none';
            heading.textContent = @json(__('messages.reg_citizen_heading'));
            sub.textContent = @json(__('messages.reg_citizen_sub'));
        }
    }
    tabCitizen?.addEventListener('click', () => setMode('citizen'));
    tabAdmin?.addEventListener('click', () => setMode('admin'));
    setMode(input.value || 'citizen');
})();
</script>
@endsection
