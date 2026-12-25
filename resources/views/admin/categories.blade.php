@extends('layouts.app')

@section('title', 'Manage Categories — CivicCare')

@section('content')
<div class="page-header">
    <h1>Complaint Categories (CRUD)</h1>
    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline">&larr; Back to Dashboard</a>
</div>

<div class="grid-2">
    <section class="card">
        <h3>Add New Category</h3>
        <form action="{{ route('admin.categories.store') }}" method="POST">
            @csrf
            <div class="form-group">
                <label for="name">Category Name</label>
                <input type="text" id="name" name="name" required placeholder="e.g., Parks & Recreation">
            </div>
            <div class="form-group">
                <label for="department">Responsible Department</label>
                <input type="text" id="department" name="department" required placeholder="e.g., Horticulture Dept">
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="2" required></textarea>
            </div>
            <div class="form-group">
                <label for="sla_days">Target Resolution (SLA Days)</label>
                <input type="number" id="sla_days" name="sla_days" value="3" min="1" max="60" required>
            </div>
            <button type="submit" class="btn btn-primary">Add Category</button>
        </form>
    </section>

    <section class="card">
        <h3>Existing Categories</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Category</th>
                        <th>Department</th>
                        <th>SLA</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($categories as $cat)
                        <tr>
                            <td><strong>{{ $cat->name }}</strong></td>
                            <td>{{ $cat->department }}</td>
                            <td>{{ $cat->sla_days }}d</td>
                            <td>
                                <form action="{{ route('admin.categories.destroy', (string) $cat->_id) }}" method="POST" onsubmit="return confirm('Delete category?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
