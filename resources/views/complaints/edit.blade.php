@extends('layouts.app')

@section('title', 'Edit Complaint — CivicCare')

@section('content')
<section class="card form-card">
    <h1>Edit Complaint ({{ $complaint->tracking_id }})</h1>

    <form action="{{ route('complaints.update', (string) $complaint->_id) }}" method="POST" id="complaintForm" novalidate>
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="title">Complaint Title</label>
            <input type="text" id="title" name="title" value="{{ old('title', $complaint->title) }}" required minlength="5">
        </div>

        <div class="form-group">
            <label for="description">Detailed Description</label>
            <textarea id="description" name="description" rows="4" required minlength="15">{{ old('description', $complaint->description) }}</textarea>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="category_name">Category</label>
                <select id="category_name" name="category_name" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->name }}" {{ old('category_name', $complaint->category_name) === $cat->name ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="form-group">
                <label for="priority">Priority</label>
                <select id="priority" name="priority" required>
                    @foreach(['Low', 'Medium', 'High'] as $p)
                        <option value="{{ $p }}" {{ old('priority', $complaint->priority) === $p ? 'selected' : '' }}>{{ $p }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="location">Location</label>
            <input type="text" id="location" name="location" value="{{ old('location', $complaint->location) }}" required>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Changes</button>
            <a href="{{ route('complaints.show', (string) $complaint->_id) }}" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</section>
@endsection
