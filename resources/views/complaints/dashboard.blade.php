@extends('layouts.app')

@section('title', 'My Dashboard — CivicCare')

@section('content')
<div class="page-header">
    <div>
        <h1>My Complaints Dashboard</h1>
        <p class="muted">Track, filter, and sort your submitted grievances.</p>
    </div>
    <a href="{{ route('complaints.create') }}" class="btn btn-primary">+ New Complaint</a>
</div>

<section class="grid-3 mb-md">
    <div class="card stat-card">
        <span class="stat-label">Total Submitted</span>
        <strong class="stat-value">{{ $stats['total'] }}</strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">Active / Pending</span>
        <strong class="stat-value">{{ $stats['pending'] }}</strong>
    </div>
    <div class="card stat-card">
        <span class="stat-label">{{ __('messages.resolved_complaints') }}</span>
        <strong class="stat-value">{{ $stats['resolved'] }}</strong>
    </div>
</section>

<section class="card">
    <form method="GET" action="{{ route('dashboard') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('messages.search_placeholder') }}">

        <select name="status">
            @foreach(['All', 'Submitted', 'Under Review', 'In Progress', 'Resolved', 'Rejected'] as $st)
                <option value="{{ $st }}" {{ ($statusFilter ?? 'All') === $st ? 'selected' : '' }}>Status: {{ $st }}</option>
            @endforeach
        </select>

        <select name="sort">
            <option value="newest" {{ ($sortBy ?? 'newest') === 'newest' ? 'selected' : '' }}>{{ __('messages.sort_newest') }}</option>
            <option value="oldest" {{ ($sortBy ?? '') === 'oldest' ? 'selected' : '' }}>Sort: Oldest First</option>
            <option value="priority_high" {{ ($sortBy ?? '') === 'priority_high' ? 'selected' : '' }}>Sort: Priority (High &rarr; Low)</option>
            <option value="status" {{ ($sortBy ?? '') === 'status' ? 'selected' : '' }}>Sort: Status (Pending &rarr; Resolved)</option>
            <option value="location_asc" {{ ($sortBy ?? '') === 'location_asc' ? 'selected' : '' }}>Sort: Location (A &rarr; Z)</option>
            <option value="category_asc" {{ ($sortBy ?? '') === 'category_asc' ? 'selected' : '' }}>Sort: Category (A &rarr; Z)</option>
        </select>

        <button type="submit" class="btn btn-primary">{{ __('messages.apply_btn') }}</button>
    </form>

    @if($complaints->isEmpty())
        <p class="muted mt-md">No complaints found. Click <strong>+ New Complaint</strong> to file one.</p>
    @else
        <div class="table-wrap mt-md">
            <table>
                <thead>
                    <tr>
                        <th>Tracking ID</th>
                        <th>Title &amp; Location</th>
                        <th>Category</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($complaints as $c)
                        <tr>
                            <td><code>{{ $c->tracking_id }}</code></td>
                            <td>
                                <strong>{{ $c->title }}</strong><br>
                                <small class="muted">{{ $c->location }}</small>
                            </td>
                            <td>{{ $c->category_name }}</td>
                            <td><span class="badge badge-{{ strtolower($c->priority) }}">{{ $c->priority }}</span></td>
                            <td>
                                @if($c->status === 'Resolved')
                                    <span class="badge badge-resolved">&#10003; {{ __('messages.resolved_complaints') }}</span>
                                @else
                                    <span class="badge badge-status">{{ $c->status }}</span>
                                @endif
                            </td>
                            <td class="actions-cell">
                                <a href="{{ route('complaints.show', (string) $c->_id) }}" class="btn btn-sm btn-outline">{{ __('messages.view_btn') }}</a>
                                <a href="{{ route('complaints.receipt', (string) $c->_id) }}" class="btn btn-sm btn-pdf">PDF</a>
                                @if($c->status === 'Submitted')
                                    <a href="{{ route('complaints.edit', (string) $c->_id) }}" class="btn btn-sm btn-ghost">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
@endsection
