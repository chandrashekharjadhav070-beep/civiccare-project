<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $statusFilter = $request->query('status', 'All');
        $categoryFilter = $request->query('category', 'All');

        $query = Complaint::orderBy('created_at', 'desc');
        if ($statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }
        if ($categoryFilter !== 'All') {
            $query->where('category_name', $categoryFilter);
        }

        $complaints = $query->get();
        $all = Complaint::all();
        $categories = Category::orderBy('name')->get();

        $stats = [
            'total' => $all->count(),
            'submitted' => $all->where('status', 'Submitted')->count(),
            'in_progress' => $all->whereIn('status', ['Under Review', 'In Progress'])->count(),
            'resolved' => $all->where('status', 'Resolved')->count(),
            'users' => User::where('role', 'user')->count(),
        ];

        return view('admin.dashboard', compact('complaints', 'categories', 'stats', 'statusFilter', 'categoryFilter'));
    }

    public function updateStatus(Request $request, string $id)
    {
        $complaint = Complaint::find($id);
        if (!$complaint) {
            return back()->with('error', 'Complaint not found.');
        }

        $validated = $request->validate([
            'status' => 'required|in:Submitted,Under Review,In Progress,Resolved,Rejected',
            'category_name' => 'required|string|max:100',
            'admin_remarks' => 'required|string|min:5|max:500',
        ]);

        $oldStatus = $complaint->status;

        $complaint->update([
            'status' => $validated['status'],
            'category_name' => $validated['category_name'],
            'admin_remarks' => $validated['admin_remarks'],
        ]);

        StatusHistory::create([
            'complaint_id' => (string) $complaint->_id,
            'tracking_id' => $complaint->tracking_id,
            'old_status' => $oldStatus,
            'new_status' => $validated['status'],
            'remarks' => $validated['admin_remarks'],
            'updated_by' => Auth::user()->name . ' (Admin)',
        ]);

        return back()->with('success', "Complaint {$complaint->tracking_id} updated to {$validated['status']}.");
    }

    // Category CRUD
    public function categories()
    {
        $categories = Category::orderBy('name')->get();
        return view('admin.categories', compact('categories'));
    }

    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|min:3|max:80',
            'department' => 'required|string|min:3|max:100',
            'description' => 'required|string|min:5|max:300',
            'sla_days' => 'required|integer|min:1|max:60',
        ]);

        Category::create($validated);

        return back()->with('success', 'Category created successfully.');
    }

    public function destroyCategory(string $id)
    {
        $category = Category::find($id);
        if ($category) {
            $category->delete();
            return back()->with('success', 'Category deleted.');
        }
        return back()->with('error', 'Category not found.');
    }
}
