<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Complaint;
use App\Models\StatusHistory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Water Supply & Drainage', 'department' => 'Municipal Water Board', 'description' => 'Pipe leaks, low pressure, sewage blockage, or drainage overflow.', 'sla_days' => 3],
            ['name' => 'Roads & Infrastructure', 'department' => 'Public Works Department', 'description' => 'Potholes, damaged footpaths, broken dividers, or road repairs.', 'sla_days' => 7],
            ['name' => 'Electricity & Streetlights', 'department' => 'Electricity Utility Board', 'description' => 'Non-working streetlights, power outages, or loose electrical wires.', 'sla_days' => 2],
            ['name' => 'Sanitation & Waste Management', 'department' => 'Solid Waste & Sanitation', 'description' => 'Uncollected garbage, overflowing bins, or street cleaning requests.', 'sla_days' => 2],
            ['name' => 'Public Safety & Traffic', 'department' => 'Traffic & Civic Safety', 'description' => 'Faulty traffic signals, illegal parking, or public safety hazards.', 'sla_days' => 1],
            ['name' => 'Healthcare & Public Hygiene', 'department' => 'Public Health Department', 'description' => 'Mosquito breeding, clinic hygiene, or public health concerns.', 'sla_days' => 3],
            ['name' => 'General Public Utility', 'department' => 'Civic Administration', 'description' => 'Other civic grievances and community service issues.', 'sla_days' => 5],
        ];

        foreach ($categories as $cat) {
            if (!Category::where('name', $cat['name'])->exists()) {
                Category::create($cat);
            }
        }

        $adminEmail = strtolower(trim((string) env('ADMIN_EMAIL', 'admin@civiccare.local')));
        $adminPassword = (string) env('ADMIN_PASSWORD', 'admin123');
        $admin = User::where('role', 'admin')->where(function ($q) {
            $q->where('department', 'All')->orWhereNull('department');
        })->first();

        if (!$admin) {
            $admin = User::create([
                'name' => 'Municipal Commissioner (Super Admin)',
                'email' => $adminEmail,
                'phone' => '9876543210',
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'department' => 'All',
            ]);
        } else {
            $admin->update([
                'email' => $adminEmail,
                'password' => Hash::make($adminPassword),
                'department' => 'All',
            ]);
        }

        $citizen = User::where('email', 'citizen@civiccare.local')->first();
        if (!$citizen) {
            $citizen = User::create([
                'name' => 'Aarav Patil',
                'email' => 'citizen@civiccare.local',
                'phone' => '9123456789',
                'password' => Hash::make('user123'),
                'role' => 'user',
            ]);
        }

        if (Complaint::count() === 0) {
            $c1 = Complaint::create([
                'tracking_id' => 'CMP-2026-DEMO1',
                'user_id' => (string) $citizen->_id,
                'user_name' => $citizen->name,
                'title' => 'Streetlights not working near Main Bus Stand',
                'description' => 'Four consecutive streetlights along the main road near the bus stand have been off for 5 nights, making it unsafe for pedestrians.',
                'location' => 'Ward 4, Main Bus Stand Road',
                'category_name' => 'Electricity & Streetlights',
                'ai_suggested_category' => 'Electricity & Streetlights',
                'priority' => 'High',
                'status' => 'In Progress',
                'admin_remarks' => 'Assigned to electrical maintenance crew; replacement scheduled.',
            ]);

            StatusHistory::create([
                'complaint_id' => (string) $c1->_id,
                'tracking_id' => $c1->tracking_id,
                'old_status' => 'None',
                'new_status' => 'Submitted',
                'remarks' => 'Complaint registered by user.',
                'updated_by' => $citizen->name,
            ]);

            StatusHistory::create([
                'complaint_id' => (string) $c1->_id,
                'tracking_id' => $c1->tracking_id,
                'old_status' => 'Submitted',
                'new_status' => 'In Progress',
                'remarks' => 'Assigned to electrical maintenance crew; replacement scheduled.',
                'updated_by' => $admin->name . ' (Super Admin)',
            ]);
        }
    }
}
