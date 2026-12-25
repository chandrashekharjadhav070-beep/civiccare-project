@extends('layouts.app')

@section('title', 'My Dashboard — CivicCare')

@section('content')
<div class="page-header">
    <div>
        <h1>My Complaints Dashboard</h1>
        <p class="muted">Track your submitted grievances or register a new one.</p>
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
        <span class="stat-label">Resolved</span>
        <strong class="stat-value">{{ $stats['resolved'] }}</strong>
    </div>
</section>

<section class="card">
    <form method="GET" action="{{ route('dashboard') }}" class="filter-bar">
        <input type="text" name="q" value="{{ $search }}" placeholder="Search by Tracking ID, title, or category...">
        <select name="status">
            @foreach(['All', 'Submitted', 'Under Review', 'In Progress', 'Resolved', 'Rejected'] as $st)
                <option value="{{ $st }}" {{ ($statusFilter ?? 'All') === $st ? 'selected' : '' }}>{{ $st }}</option>
            @endforeach
        </select>
        <button type="submit" class="btn btn-outline">Filter</button>
    </form>

    @if($complaints->isEmpty())
        <p class="muted mt-md">No complaints found. Click <strong>+ New Complaint</strong> to file one.</p>
    @else
        <div class="table-wrap mt-md">
            <table>
                <thead>
                    <tr>
                        <th>Tracking ID</th>
                        <th>Title</th>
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
                            <td>{{ $c->title }}</td>
                            <td>{{ $c->category_name }}</td>
                            <td><span class="badge badge-{{ strtolower($c->priority) }}">{{ $c->priority }}</span></td>
                            <td><span class="badge badge-status">{{ $c->status }}</span></td>
                            <td class="actions-cell">
                                <a href="{{ route('complaints.show', (string) $c->_id) }}" class="btn btn-sm btn-outline">View</a>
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
