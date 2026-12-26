<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\StatusHistory;
use App\Models\User;
use App\Services\ComplaintPdfService;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class ComplaintController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = Auth::user();
        $statusFilter = $request->query('status', 'All');
        $search = trim((string) $request->query('q', ''));
        $sortBy = $request->query('sort', 'newest');

        $query = Complaint::where('user_id', (string) $user->_id);
        if ($statusFilter && $statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }

        $complaints = $query->get();

        if ($search !== '') {
            $needle = strtolower($search);
            $complaints = $complaints->filter(function ($item) use ($needle) {
                return str_contains(strtolower((string) $item->title), $needle)
                    || str_contains(strtolower((string) $item->tracking_id), $needle)
                    || str_contains(strtolower((string) $item->category_name), $needle)
                    || str_contains(strtolower((string) $item->location), $needle);
            });
        }

        $priorityOrder = ['High' => 1, 'Medium' => 2, 'Low' => 3];
        $statusOrder = ['Submitted' => 1, 'Under Review' => 2, 'In Progress' => 3, 'Resolved' => 4, 'Rejected' => 5];

        $complaints = match ($sortBy) {
            'oldest' => $complaints->sortBy(fn ($c) => $c->created_at?->timestamp ?? 0)->values(),
            'priority_high' => $complaints->sortBy(fn ($c) => $priorityOrder[$c->priority] ?? 9)->values(),
            'status' => $complaints->sortBy(fn ($c) => $statusOrder[$c->status] ?? 9)->values(),
            'location_asc' => $complaints->sortBy(fn ($c) => strtolower((string) $c->location))->values(),
            'category_asc' => $complaints->sortBy(fn ($c) => strtolower((string) $c->category_name))->values(),
            default => $complaints->sortByDesc(fn ($c) => $c->created_at?->timestamp ?? 0)->values(),
        };

        $allUserComplaints = Complaint::where('user_id', (string) $user->_id)->get();
        $stats = [
            'total' => $allUserComplaints->count(),
            'pending' => $allUserComplaints->whereIn('status', ['Submitted', 'Under Review', 'In Progress'])->count(),
            'resolved' => $allUserComplaints->where('status', 'Resolved')->count(),
        ];

        return view('complaints.dashboard', compact('complaints', 'stats', 'statusFilter', 'search', 'sortBy'));
    }

    public function create()
    {
        $categories = Category::orderBy('name')->get();
        return view('complaints.create', compact('categories'));
    }

    public function store(Request $request, NotificationService $notifier)
    {
        $validated = $request->validate([
            'title' => 'required|string|min:5|max:120',
            'description' => 'required|string|min:15|max:2000',
            'location' => 'required|string|min:3|max:150',
            'category_name' => 'required|string|max:100',
            'priority' => 'required|in:Low,Medium,High',
            'ai_suggested_category' => 'nullable|string|max:100',
            'evidence' => 'nullable|array|max:3',
            'evidence.*' => 'file|mimes:jpg,jpeg,png,webp,mp4,webm,mov|max:10240',
        ]);

        $trackingId = 'CMP-' . date('Y') . '-' . strtoupper(Str::random(5));

        $attachments = [];
        if ($request->hasFile('evidence')) {
            $uploadDir = public_path('uploads/complaints');
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }

            foreach ($request->file('evidence') as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }
                $mime = (string) $file->getMimeType();
                $isVideo = str_starts_with($mime, 'video/');
                $size = (int) $file->getSize();
                $origName = substr(preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $file->getClientOriginalName()), 0, 80);

                // Store images & videos <= 5MB directly in MongoDB so they survive Render container restarts
                if ($size <= 5 * 1024 * 1024) {
                    $b64 = base64_encode((string) file_get_contents($file->getRealPath()));
                    $attachments[] = [
                        'name' => $origName,
                        'mime' => $mime,
                        'type' => $isVideo ? 'video' : 'image',
                        'size' => $size,
                        'data_uri' => "data:{$mime};base64,{$b64}",
                        'url' => null,
                    ];
                } else {
                    $storedName = $trackingId . '_' . Str::random(6) . '_' . $origName;
                    $file->move($uploadDir, $storedName);
                    $attachments[] = [
                        'name' => $origName,
                        'mime' => $mime,
                        'type' => $isVideo ? 'video' : 'image',
                        'size' => $size,
                        'data_uri' => null,
                        'url' => '/uploads/complaints/' . $storedName,
                    ];
                }
            }
        }

        $complaint = Complaint::create([
            'tracking_id' => $trackingId,
            'user_id' => (string) Auth::user()->_id,
            'user_name' => Auth::user()->name,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'location' => $validated['location'],
            'category_name' => $validated['category_name'],
            'ai_suggested_category' => $validated['ai_suggested_category'] ?? null,
            'priority' => $validated['priority'],
            'status' => 'Submitted',
            'admin_remarks' => 'Complaint registered and awaiting review.',
            'attachments' => $attachments,
        ]);

        StatusHistory::create([
            'complaint_id' => (string) $complaint->_id,
            'tracking_id' => $trackingId,
            'old_status' => 'None',
            'new_status' => 'Submitted',
            'remarks' => 'Complaint registered by user' . (count($attachments) > 0 ? ' with ' . count($attachments) . ' media attachment(s).' : '.'),
            'updated_by' => Auth::user()->name,
        ]);

        $notifyResult = $notifier->notifyAdminsOnNewComplaint($complaint);

        Cookie::queue('last_tracking_id', $trackingId, 60 * 24 * 14);

        $msg = "Complaint registered! Your Tracking ID is {$trackingId}. You can now download your official stamped PDF receipt below.";
        if ($notifyResult['email_sent']) {
            $msg .= " Admin notified via email.";
        }

        return redirect()->route('complaints.show', (string) $complaint->_id)
            ->with('success', $msg)
            ->with('just_submitted', true);
    }

    public function show(string $id)
    {
        $complaint = Complaint::find($id);
        if (!$complaint) {
            abort(404, 'Complaint not found.');
        }

        if (!Auth::user()->isAdmin() && (string) $complaint->user_id !== (string) Auth::user()->_id) {
            abort(403, 'You are not authorized to view this complaint.');
        }

        $history = StatusHistory::where('complaint_id', (string) $complaint->_id)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('complaints.show', compact('complaint', 'history'));
    }

    public function downloadReceipt(string $id, ComplaintPdfService $pdfService)
    {
        $complaint = Complaint::find($id);
        if (!$complaint) {
            abort(404, 'Complaint not found.');
        }

        if (!Auth::user()->isAdmin() && (string) $complaint->user_id !== (string) Auth::user()->_id) {
            abort(403, 'You are not authorized to download this receipt.');
        }

        $citizen = User::find((string) $complaint->user_id);
        $pdfBytes = $pdfService->generate($complaint, $citizen);
        $filename = 'CivicCare_Receipt_' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $complaint->tracking_id) . '.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache',
        ]);
    }

    public function edit(string $id)
    {
        $complaint = Complaint::find($id);
        if (!$complaint || (string) $complaint->user_id !== (string) Auth::user()->_id) {
            abort(403, 'Unauthorized action.');
        }

        if ($complaint->status !== 'Submitted') {
            return redirect()->route('complaints.show', $id)
                ->with('error', 'Only complaints in "Submitted" status can be edited.');
        }

        $categories = Category::orderBy('name')->get();
        return view('complaints.edit', compact('complaint', 'categories'));
    }

    public function update(Request $request, string $id)
    {
        $complaint = Complaint::find($id);
        if (!$complaint || (string) $complaint->user_id !== (string) Auth::user()->_id) {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'title' => 'required|string|min:5|max:120',
            'description' => 'required|string|min:15|max:2000',
            'location' => 'required|string|min:3|max:150',
            'category_name' => 'required|string|max:100',
            'priority' => 'required|in:Low,Medium,High',
        ]);

        $complaint->update($validated);

        return redirect()->route('complaints.show', $id)
            ->with('success', 'Complaint details updated successfully.');
    }

    public function destroy(string $id)
    {
        $complaint = Complaint::find($id);
        if (!$complaint) {
            return back()->with('error', 'Complaint not found.');
        }

        if (!Auth::user()->isAdmin() && (string) $complaint->user_id !== (string) Auth::user()->_id) {
            abort(403, 'Unauthorized action.');
        }

        StatusHistory::where('complaint_id', (string) $complaint->_id)->delete();
        $complaint->delete();

        $redirectRoute = Auth::user()->isAdmin() ? 'admin.dashboard' : 'dashboard';
        return redirect()->route($redirectRoute)->with('success', 'Complaint deleted successfully.');
    }

    public function track(Request $request)
    {
        $trackingId = strtoupper(trim((string) $request->query('tracking_id', $request->cookie('last_tracking_id', ''))));
        $complaint = null;
        $history = collect();

        if ($trackingId !== '') {
            $complaint = Complaint::where('tracking_id', $trackingId)->first();
            if ($complaint) {
                $history = StatusHistory::where('complaint_id', (string) $complaint->_id)
                    ->orderBy('created_at', 'desc')
                    ->get();
            }
        }

        return view('complaints.track', compact('trackingId', 'complaint', 'history'));
    }
}
