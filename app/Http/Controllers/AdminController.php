<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\StatusHistory;
use App\Models\AdminNotification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $admin = Auth::user();
        $isSuper = $admin->isSuperAdmin();
        $statusFilter = $request->query('status', 'All');
        $categoryFilter = $isSuper ? $request->query('category', 'All') : $admin->department;
        $locationQuery = trim((string) $request->query('location', ''));
        $sortBy = $request->query('sort', 'newest');

        $query = Complaint::query();
        if ($statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }
        if ($categoryFilter !== 'All') {
            $query->where('category_name', $categoryFilter);
        }

        $complaints = $query->get();

        if ($locationQuery !== '') {
            $needle = strtolower($locationQuery);
            $complaints = $complaints->filter(function ($c) use ($needle) {
                return str_contains(strtolower((string) $c->location), $needle)
                    || str_contains(strtolower((string) $c->title), $needle)
                    || str_contains(strtolower((string) $c->tracking_id), $needle);
            });
        }

        $complaints = $this->applySort($complaints, $sortBy);

        $all = $isSuper
            ? Complaint::all()
            : Complaint::where('category_name', $admin->department)->get();

        $categories = Category::orderBy('name')->get();

        $stats = [
            'total' => $all->count(),
            'submitted' => $all->where('status', 'Submitted')->count(),
            'in_progress' => $all->whereIn('status', ['Under Review', 'In Progress'])->count(),
            'resolved' => $all->where('status', 'Resolved')->count(),
            'users' => User::where('role', 'user')->count(),
        ];

        $allNotifs = AdminNotification::orderBy('created_at', 'desc')->take(30)->get();
        $adminEmail = strtolower((string) ($admin->email ?? ''));
        $notifications = $allNotifs->filter(function ($n) use ($isSuper, $admin, $adminEmail) {
            $recips = is_array($n->recipients) ? array_map('strtolower', $n->recipients) : [];
            if (!empty($recips) && in_array($adminEmail, $recips, true)) {
                return true;
            }
            return $isSuper && empty($admin->city) && empty($admin->place);
        })->take(8)->values();
        $unreadCount = $notifications->where('is_read', false)->count();

        return view('admin.dashboard', compact(
            'complaints',
            'categories',
            'stats',
            'statusFilter',
            'categoryFilter',
            'locationQuery',
            'sortBy',
            'notifications',
            'unreadCount'
        ));
    }

    private function applySort($complaints, string $sortBy)
    {
        $priorityOrder = ['High' => 1, 'Medium' => 2, 'Low' => 3];
        $statusOrder = ['Submitted' => 1, 'Under Review' => 2, 'In Progress' => 3, 'Resolved' => 4, 'Rejected' => 5];

        return match ($sortBy) {
            'oldest' => $complaints->sortBy(fn ($c) => $c->created_at?->timestamp ?? 0)->values(),
            'priority_high' => $complaints->sortBy(fn ($c) => $priorityOrder[$c->priority] ?? 9)->values(),
            'status' => $complaints->sortBy(fn ($c) => $statusOrder[$c->status] ?? 9)->values(),
            'location_asc' => $complaints->sortBy(fn ($c) => strtolower((string) $c->location))->values(),
            'category_asc' => $complaints->sortBy(fn ($c) => strtolower((string) $c->category_name))->values(),
            default => $complaints->sortByDesc(fn ($c) => $c->created_at?->timestamp ?? 0)->values(),
        };
    }

    public function updateStatus(Request $request, string $id, NotificationService $notifier)
    {
        $admin = Auth::user();
        $complaint = Complaint::find($id);
        if (!$complaint) {
            return back()->with('error', 'Complaint not found.');
        }

        if (!$admin->isSuperAdmin() && $complaint->category_name !== $admin->department) {
            return back()->with('error', 'You can only update complaints assigned to your department.');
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

        $roleLabel = $admin->isSuperAdmin() ? 'Super Admin' : $admin->department . ' Officer';
        $loc = $admin->city ? ", {$admin->city}" : '';

        StatusHistory::create([
            'complaint_id' => (string) $complaint->_id,
            'tracking_id' => $complaint->tracking_id,
            'old_status' => $oldStatus,
            'new_status' => $validated['status'],
            'remarks' => $validated['admin_remarks'],
            'updated_by' => $admin->name . " ({$roleLabel}{$loc})",
        ]);

        $updatedByLabel = $admin->name . " ({$roleLabel}{$loc})";
        $notified = $notifier->notifyCitizenOnStatusChange(
            $complaint,
            (string) $oldStatus,
            (string) $validated['status'],
            (string) $validated['admin_remarks'],
            $updatedByLabel
        );

        $msg = "Complaint {$complaint->tracking_id} updated to {$validated['status']}." . ($notified ? " Citizen notified via email." : "");
        return back()->with('success', $msg);
    }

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

    public function officers()
    {
        if (!Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.dashboard')->with('error', 'Only the Super Admin can manage municipal officers.');
        }

        $officers = User::where('role', 'admin')->orderBy('created_at', 'desc')->get();
        $categories = Category::orderBy('name')->get();

        return view('admin.officers', compact('officers', 'categories'));
    }

    public function storeOfficer(Request $request)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

        $validated = $request->validate([
            'name' => 'required|string|min:2|max:80',
            'email' => 'required|email|max:120',
            'phone' => 'required|string|min:10|max:15',
            'place' => 'required|string|min:2|max:100',
            'city' => 'required|string|min:2|max:80',
            'district' => 'required|string|min:2|max:80',
            'state' => 'required|string|min:2|max:80',
            'department' => 'required|string|max:100',
            'password' => 'required|string|min:6',
        ]);

        $email = strtolower(trim($validated['email']));
        if (User::where('email', $email)->exists()) {
            return back()->withInput()->withErrors(['email' => 'This email is already registered.']);
        }

        User::create([
            'name' => $validated['name'],
            'email' => $email,
            'phone' => $validated['phone'],
            'place' => $validated['place'],
            'city' => $validated['city'],
            'district' => $validated['district'],
            'state' => $validated['state'],
            'password' => Hash::make($validated['password']),
            'role' => 'admin',
            'department' => $validated['department'],
        ]);

        return back()->with('success', "Municipal Admin {$validated['name']} ({$validated['department']} — {$validated['city']}) created.");
    }

    public function destroyOfficer(string $id)
    {
        if (!Auth::user()->isSuperAdmin()) {
            abort(403, 'Unauthorized.');
        }

        if ((string) Auth::user()->_id === $id) {
            return back()->with('error', 'You cannot delete your own active Super Admin account.');
        }

        $officer = User::where('role', 'admin')->find($id);
        if ($officer) {
            $officer->delete();
            return back()->with('success', 'Municipal Admin account removed.');
        }

        return back()->with('error', 'Admin account not found.');
    }

    public function markNotificationsRead()
    {
        $admin = Auth::user();
        $query = AdminNotification::where('is_read', false);
        if (!$admin->isSuperAdmin()) {
            $query->where('category_name', $admin->department);
        }
        $query->update(['is_read' => true]);
        return back()->with('success', 'All notifications marked as read.');
    }
}
