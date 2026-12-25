@extends('layouts.app')

@section('title', 'Register — CivicCare')

@section('content')
<section class="auth-card card" style="max-width:560px;">
    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem; margin-bottom:1.25rem; background:var(--bg); padding:0.3rem; border-radius:10px; border:1px solid var(--border);">
        <button type="button" id="tabRegCitizen" class="btn btn-primary btn-sm" style="width:100%;">Register as Citizen</button>
        <button type="button" id="tabRegAdmin" class="btn btn-ghost btn-sm" style="width:100%;">Register as Admin</button>
    </div>

    <h2 id="regHeading">Create Citizen Account</h2>
    <p id="regSubtitle" class="muted">Register with your location to submit and track complaints.</p>

    <form action="{{ route('register.post') }}" method="POST" id="registerForm" novalidate class="mt-sm">
        @csrf
        <input type="hidden" name="register_as" id="registerAsInput" value="{{ old('register_as', 'citizen') }}">

        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" value="{{ old('name') }}" required minlength="2" placeholder="e.g., Aarav Patil">
            <small class="field-error" id="nameError"></small>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="you@example.com">
                <small class="field-error" id="emailError"></small>
            </div>

            <div class="form-group">
                <label for="phone">Mobile Number</label>
                <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required pattern="[0-9]{10,15}" placeholder="10-digit mobile">
                <small class="field-error" id="phoneError"></small>
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="place">Place / Area / Ward</label>
                <input type="text" id="place" name="place" value="{{ old('place') }}" required minlength="2" placeholder="e.g., Ward 4, Main Road">
            </div>

            <div class="form-group">
                <label for="city">City / Town</label>
                <input type="text" id="city" name="city" value="{{ old('city') }}" required minlength="2" placeholder="e.g., Ashta / Pune">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="district">District</label>
                <input type="text" id="district" name="district" value="{{ old('district') }}" required minlength="2" placeholder="e.g., Sangli">
            </div>

            <div class="form-group">
                <label for="state">State</label>
                <input type="text" id="state" name="state" value="{{ old('state', 'Maharashtra') }}" required minlength="2" placeholder="e.g., Maharashtra">
            </div>
        </div>

        <div id="adminFields" style="display:none;">
            <div class="form-group">
                <label for="department">Municipal Department</label>
                <select id="department" name="department">
                    <option value="All">All Departments (Super Admin)</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" {{ old('department') === $cat->name ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $cat->department }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="invite_code">Municipal Officer Invite Code</label>
                <input type="password" id="invite_code" name="invite_code" placeholder="Enter official invite code">
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="password">Password (min 6 chars)</label>
                <input type="password" id="password" name="password" required minlength="6">
                <small class="field-error" id="passwordError"></small>
            </div>

            <div class="form-group">
                <label for="password_confirmation">Confirm Password</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required minlength="6">
                <small class="field-error" id="confirmError"></small>
            </div>
        </div>

        <button type="submit" id="regSubmitBtn" class="btn btn-primary btn-block">Create Citizen Account</button>
    </form>

    <p class="mt-sm text-center muted">Already have an account? <a href="{{ route('login') }}">Login here</a></p>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const tabCitizen = document.getElementById('tabRegCitizen');
    const tabAdmin = document.getElementById('tabRegAdmin');
    const heading = document.getElementById('regHeading');
    const subtitle = document.getElementById('regSubtitle');
    const regAs = document.getElementById('registerAsInput');
    const adminFields = document.getElementById('adminFields');
    const submitBtn = document.getElementById('regSubmitBtn');

    const switchRegRole = (role) => {
        const isAdmin = role === 'admin';
        regAs.value = role;
        tabCitizen.className = isAdmin ? 'btn btn-ghost btn-sm' : 'btn btn-primary btn-sm';
        tabAdmin.className = isAdmin ? 'btn btn-primary btn-sm' : 'btn btn-ghost btn-sm';
        heading.textContent = isAdmin ? 'Register Municipal Admin / Officer' : 'Create Citizen Account';
        subtitle.textContent = isAdmin
            ? 'Enter your municipal jurisdiction (place, city, district, state) and official invite code.'
            : 'Register with your location to submit and track complaints.';
        adminFields.style.display = isAdmin ? 'block' : 'none';
        submitBtn.textContent = isAdmin ? 'Create Admin Account' : 'Create Citizen Account';
    };

    tabCitizen.addEventListener('click', () => switchRegRole('citizen'));
    tabAdmin.addEventListener('click', () => switchRegRole('admin'));
    switchRegRole(regAs.value || 'citizen');
});
</script>
@endsection
