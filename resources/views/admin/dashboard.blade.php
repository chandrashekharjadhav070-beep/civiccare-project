@extends('layouts.app')

@section('title', 'Admin Dashboard — CivicCare')

@section('content')
<div class="page-header">
    <div>
        <h1>{{ __('messages.admin_heading') }}</h1>
        <p class="muted">
            @if(auth()->user()->isSuperAdmin())
                Viewing all municipal departments. Filter or sort complaints by location, priority, status, or age.
            @else
                Department Scope: <strong>{{ auth()->user()->department }}</strong>
            @endif
        </p>
    </div>
    <div class="actions-cell">
        <a href="{{ route('admin.categories') }}" class="btn btn-outline">{{ __('messages.manage_categories') }}</a>
        @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('admin.officers') }}" class="btn btn-primary">{{ __('messages.manage_officers') }}</a>
        @endif
    </div>
</div>


@if(isset($notifications) && $notifications->count() > 0)
<section class="card notif-panel mb-md">
    <div class="notif-header">
        <div>
            <h3 style="margin:0;">&#128276; {{ __('messages.recent_notifications') }}
                @if(($unreadCount ?? 0) > 0)
                    <span class="badge badge-high">{{ $unreadCount }} New</span>
                @endif
            </h3>
        </div>
        @if(($unreadCount ?? 0) > 0)
            <form action="{{ route('admin.notifications.read') }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline">{{ __('messages.mark_all_read') }}</button>
            </form>
        @endif
    </div>
    <ul class="notif-list">
        @foreach($notifications as $n)
            <li class="{{ $n->is_read ? '' : 'notif-unread' }}">
                <div>
                    <strong>{{ $n->tracking_id }}</strong> — {{ $n->title }}
                    <span class="muted">({{ $n->category_name }} &bull; {{ $n->location }} &bull; by {{ $n->citizen_name }})</span>
                </div>
                <div class="notif-meta">
                    @if($n->email_sent)
                        <span class="pill">Email Sent</span>
                    @else
                        <span class="pill">In-App Alert</span>
                    @endif
                    <a href="{{ route('complaints.show', (string) $n->complaint_id) }}" class="btn btn-sm btn-outline">{{ __('messages.open_btn') }}</a>
                </div>
            </li>
        @endforeach
    </ul>
</section>
@endif

<section class="grid-4 mb-md">
    <div class="card stat-card"><span class="stat-label">{{ __('messages.total_complaints') }}</span><strong class="stat-value">{{ $stats['total'] }}</strong></div>
    <div class="card stat-card"><span class="stat-label">{{ __('messages.new_submitted') }}</span><strong class="stat-value">{{ $stats['submitted'] }}</strong></div>
    <div class="card stat-card"><span class="stat-label">{{ __('messages.in_progress') }}</span><strong class="stat-value">{{ $stats['in_progress'] }}</strong></div>
    <div class="card stat-card"><span class="stat-label">{{ __('messages.resolved') }}</span><strong class="stat-value">{{ $stats['resolved'] }}</strong></div>
</section>

<section class="card">
    <form method="GET" action="{{ route('admin.dashboard') }}" class="filter-bar">
        <input type="text" name="location" value="{{ $locationQuery ?? '' }}" placeholder="{{ __('messages.filter_location_ph') }}">

        <select name="status">
            @foreach(['All', 'Submitted', 'Under Review', 'In Progress', 'Resolved', 'Rejected'] as $st)
                <option value="{{ $st }}" {{ $statusFilter === $st ? 'selected' : '' }}>Status: {{ $st }}</option>
            @endforeach
        </select>

        @if(auth()->user()->isSuperAdmin())
            <select name="category">
                <option value="All">All Categories</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->name }}" {{ $categoryFilter === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        @endif

        <select name="sort">
            <option value="newest" {{ ($sortBy ?? 'newest') === 'newest' ? 'selected' : '' }}>{{ __('messages.sort_newest') }}</option>
            <option value="oldest" {{ ($sortBy ?? '') === 'oldest' ? 'selected' : '' }}>{{ __('messages.sort_oldest') }}</option>
            <option value="priority_high" {{ ($sortBy ?? '') === 'priority_high' ? 'selected' : '' }}>Sort: Priority (High &rarr; Low)</option>
            <option value="status" {{ ($sortBy ?? '') === 'status' ? 'selected' : '' }}>Sort: Status (Pending &rarr; Resolved)</option>
            <option value="location_asc" {{ ($sortBy ?? '') === 'location_asc' ? 'selected' : '' }}>Sort: Location (A &rarr; Z)</option>
            <option value="category_asc" {{ ($sortBy ?? '') === 'category_asc' ? 'selected' : '' }}>Sort: Category (A &rarr; Z)</option>
        </select>

        <button type="submit" class="btn btn-primary">{{ __('messages.apply_btn') }}</button>
    </form>

    <div class="table-wrap mt-md">
        <table>
            <thead>
                <tr>
                    <th>ID / Citizen</th>
                    <th>Complaint &amp; Location</th>
                    <th>Update Category, Status &amp; Remarks</th>
                </tr>
            </thead>
            <tbody>
                @forelse($complaints as $c)
                    <tr>
                        <td>
                            <code>{{ $c->tracking_id }}</code><br>
                            <small class="muted">{{ $c->user_name }}</small><br>
                            <span class="badge badge-{{ strtolower($c->priority) }}">{{ $c->priority }}</span>
                            @if($c->status === 'Resolved')
                                <span class="badge badge-resolved">&#10003; {{ __('messages.resolved') }}</span>
                            @endif
                        </td>
                        <td>
                            <strong>{{ $c->title }}</strong><br>
                            <small class="muted">{{ $c->location }}</small>
                            <p class="mt-xs">{{ \Illuminate\Support\Str::limit($c->description, 120) }}</p>
                            <a href="{{ route('complaints.show', (string) $c->_id) }}">View Timeline</a>
                        </td>
                        <td>
                            <form action="{{ route('admin.complaints.status', (string) $c->_id) }}" method="POST" class="admin-update-form">
                                @csrf
                                @method('PUT')
                                <select name="category_name">
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->name }}" {{ $c->category_name === $cat->name ? 'selected' : '' }}>{{ $cat->name }}</option>
                                    @endforeach
                                </select>
                                <select name="status">
                                    @foreach(['Submitted', 'Under Review', 'In Progress', 'Resolved', 'Rejected'] as $st)
                                        <option value="{{ $st }}" {{ $c->status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                    @endforeach
                                </select>
                                <input type="text" name="admin_remarks" value="{{ $c->admin_remarks }}" required placeholder="Resolution remarks...">
                                <button type="submit" class="btn btn-primary btn-sm">{{ __('messages.update_btn') }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="muted">No complaints match this filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
