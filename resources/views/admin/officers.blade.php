@extends('layouts.app')

@section('title', 'Municipal Officers & Admins — CivicCare')

@section('content')
<div class="page-header">
    <div>
        <h1>Municipal Corporation Admins &amp; Officers</h1>
        <p class="muted">Manage department officers by jurisdiction (Place, City, District, State).</p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">&larr; Back to Dashboard</a>
</div>

<div class="grid-2">
    <section class="card">
        <h3>Add New Municipal Admin / Officer</h3>
        <form action="{{ route('admin.officers.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="name">Officer Full Name</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g., Rajesh Deshmukh">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="email">Official Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required placeholder="officer@municipal.gov">
                </div>

                <div class="form-group">
                    <label for="phone">Contact Phone</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required placeholder="10-digit number">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="place">Place / Zone / Ward</label>
                    <input type="text" id="place" name="place" value="{{ old('place') }}" required placeholder="e.g., Ward 4">
                </div>

                <div class="form-group">
                    <label for="city">City / Town</label>
                    <input type="text" id="city" name="city" value="{{ old('city') }}" required placeholder="e.g., Ashta">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="district">District</label>
                    <input type="text" id="district" name="district" value="{{ old('district') }}" required placeholder="e.g., Sangli">
                </div>

                <div class="form-group">
                    <label for="state">State</label>
                    <input type="text" id="state" name="state" value="{{ old('state', 'Maharashtra') }}" required placeholder="e.g., Maharashtra">
                </div>
            </div>

            <div class="form-group">
                <label for="department">Assigned Department</label>
                <select id="department" name="department" required>
                    <option value="All">All Departments (Super Admin / Commissioner)</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" {{ old('department') === $cat->name ? 'selected' : '' }}>
                            {{ $cat->name }} ({{ $cat->department }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="password">Initial Password (min 6 chars)</label>
                <input type="password" id="password" name="password" required minlength="6">
            </div>

            <button type="submit" class="btn btn-primary">Create Admin Account</button>
        </form>
    </section>

    <section class="card">
        <h3>Active Municipal Admins ({{ $officers->count() }})</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Officer</th>
                        <th>Department &amp; Jurisdiction</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($officers as $officer)
                        <tr>
                            <td>
                                <strong>{{ $officer->name }}</strong><br>
                                <small class="muted">{{ $officer->email }}</small>
                            </td>
                            <td>
                                <span class="badge badge-status">
                                    {{ ($officer->department ?? 'All') === 'All' ? 'All Departments (Super Admin)' : $officer->department }}
                                </span><br>
                                <small class="muted">{{ $officer->formattedLocation() ?: 'Headquarters' }}</small>
                            </td>
                            <td>
                                @if((string) $officer->_id !== (string) auth()->user()->_id)
                                    <form action="{{ route('admin.officers.destroy', (string) $officer->_id) }}" method="POST" onsubmit="return confirm('Remove this municipal admin?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                                    </form>
                                @else
                                    <small class="muted">You</small>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
